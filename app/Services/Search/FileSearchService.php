<?php

namespace App\Services\Search;

use App\Contracts\Ai\EmbeddingProvider;
use App\DTOs\SearchParameters;
use App\Models\FileContentIndex;
use App\Models\SearchQuery;
use App\Models\User;
use App\Support\Vector;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Hybrid file search: one query embedding, owner-scoped candidate retrieval,
 * then application-side cosine similarity blended with a small lexical score.
 * The query embedding is the only content sent to the provider.
 */
class FileSearchService
{
    public function __construct(private readonly EmbeddingProvider $embeddings) {}

    /**
     * @return array{results: list<array<string, mixed>>, top_score: float|null}
     */
    public function search(User $user, SearchParameters $params): array
    {
        $queryVector = $this->embedQuery($params->query);
        $queryTerms = $this->tokenize($params->query);

        $semanticWeight = (float) config('smartbackup.ai.search.semantic_weight');
        $lexicalWeight = (float) config('smartbackup.ai.search.lexical_weight');
        $threshold = $params->minimumMatchPercentage
            ?? ((float) config('smartbackup.ai.search.minimum_score') * 100);

        $results = [];

        foreach ($this->candidates($user, $params) as $index) {
            [$snippet, $bestChunkSimilarity] = $this->bestChunk($index, $queryVector);
            $semantic = $this->clamp(max(
                Vector::cosineSimilarity($index->embedding ?? [], $queryVector),
                $bestChunkSimilarity,
            ));
            $lexical = $this->lexicalScore($index, $queryTerms);

            $finalScore = $semantic * $semanticWeight + $lexical * $lexicalWeight;
            $matchPercentage = round($finalScore * 100, 1);

            if ($matchPercentage < $threshold) {
                continue;
            }

            $version = $index->version;
            $file = $version->file;

            $results[] = [
                'file' => [
                    'id' => $file->public_id,
                    'name' => $file->name,
                    'relative_path' => $file->relative_path,
                    'mime_type' => $file->mime_type,
                    'size_bytes' => $version->size_bytes,
                    'version' => $version->version_number,
                ],
                'match_percentage' => $matchPercentage,
                'match_type' => $this->matchType($semantic, $lexical),
                'description' => $index->description,
                'matched_snippet' => $snippet ?? Str::limit($index->description, 200),
                'matched_keywords' => $this->matchedKeywords($index, $queryTerms),
                'download_url' => '/api/v1/files/'.$file->public_id.'/download',
            ];
        }

        usort($results, fn (array $a, array $b): int => $b['match_percentage'] <=> $a['match_percentage']);
        $results = array_slice($results, 0, $params->limit);

        $topScore = isset($results[0]) ? $results[0]['match_percentage'] / 100 : null;

        return ['results' => array_values($results), 'top_score' => $topScore];
    }

    /**
     * @return list<float>
     */
    private function embedQuery(string $query): array
    {
        $key = 'ai-search-embedding:'.$this->embeddings->model().':'.sha1(SearchQuery::normalize($query));

        return Cache::remember($key, now()->addSeconds(300), fn (): array => $this->embeddings->embed([$query])[0]->values);
    }

    /**
     * Owner-scoped, latest-version, non-trashed content indexes for the current
     * embedding model, with the requested filters applied in the query.
     *
     * @return Collection<int, FileContentIndex>
     */
    private function candidates(User $user, SearchParameters $params): Collection
    {
        return FileContentIndex::query()
            ->select('file_content_indexes.*')
            ->join('file_versions', 'file_versions.id', '=', 'file_content_indexes.file_version_id')
            ->join('files', 'files.id', '=', 'file_versions.file_id')
            ->whereColumn('files.latest_version_id', 'file_versions.id')
            ->where('files.user_id', $user->id)
            ->whereNull('files.deleted_at')
            ->where('file_content_indexes.embedding_model', $this->embeddings->model())
            ->when($params->categories, fn ($query, $categories) => $query->whereIn('files.category', $categories))
            ->when($params->mimeTypes, fn ($query, $mimeTypes) => $query->whereIn('files.mime_type', $mimeTypes))
            ->when($params->pathPrefix, fn ($query, $prefix) => $query->where('files.relative_path', 'like', $prefix.'%'))
            ->when($params->modifiedAfter, fn ($query, $date) => $query->where('files.updated_at', '>=', $date))
            ->with(['version.file', 'chunks'])
            ->get();
    }

    /**
     * @param  list<float>  $queryVector
     * @return array{0: string|null, 1: float}
     */
    private function bestChunk(FileContentIndex $index, array $queryVector): array
    {
        $bestSimilarity = 0.0;
        $bestSnippet = null;

        foreach ($index->chunks as $chunk) {
            $similarity = $this->clamp(Vector::cosineSimilarity($chunk->embedding ?? [], $queryVector));

            if ($similarity > $bestSimilarity) {
                $bestSimilarity = $similarity;
                $bestSnippet = $chunk->snippet;
            }
        }

        return [$bestSnippet, $bestSimilarity];
    }

    /**
     * @param  list<string>  $queryTerms
     */
    private function lexicalScore(FileContentIndex $index, array $queryTerms): float
    {
        if ($queryTerms === []) {
            return 0.0;
        }

        $file = $index->version->file;
        $haystack = mb_strtolower(implode(' ', [
            $file->name,
            $file->relative_path,
            $index->description,
            implode(' ', $index->keywords ?? []),
        ]));

        $matched = 0;
        foreach ($queryTerms as $term) {
            if (str_contains($haystack, $term)) {
                $matched++;
            }
        }

        return min(1.0, $matched / count($queryTerms));
    }

    /**
     * @param  list<string>  $queryTerms
     * @return list<string>
     */
    private function matchedKeywords(FileContentIndex $index, array $queryTerms): array
    {
        $keywords = array_map('mb_strtolower', $index->keywords ?? []);

        return array_values(array_intersect($keywords, $queryTerms));
    }

    private function matchType(float $semantic, float $lexical): string
    {
        return match (true) {
            $semantic > 0 && $lexical > 0 => 'hybrid',
            $lexical > 0 => 'lexical',
            default => 'semantic',
        };
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);

        return array_values(array_unique(array_filter(
            $matches[0],
            fn (string $token): bool => mb_strlen($token) >= 3,
        )));
    }

    private function clamp(float $value): float
    {
        return max(0.0, min(1.0, $value));
    }
}
