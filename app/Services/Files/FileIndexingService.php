<?php

namespace App\Services\Files;

use App\Contracts\Ai\DescriptionGenerator;
use App\Contracts\Ai\EmbeddingProvider;
use App\DTOs\EmbeddingVector;
use App\DTOs\ExtractedDocument;
use App\DTOs\FileDescription;
use App\Enums\AiIndexingStatus;
use App\Exceptions\Ai\PermanentIndexingException;
use App\Exceptions\Ai\TransientIndexingException;
use App\Models\FileContentIndex;
use App\Models\FileVersion;
use App\Notifications\FileIndexed;
use Illuminate\Support\Facades\DB;

/**
 * Owns the full extract -> describe -> embed -> index pipeline and all AI status
 * transitions for one version. Designed to be idempotent so a retry cannot
 * create duplicate indexes or chunks, and to never leave partial vectors behind.
 */
class FileIndexingService
{
    public function __construct(
        private readonly FileTextExtractionService $extraction,
        private readonly FileEligibilityService $eligibility,
        private readonly DescriptionGenerator $descriptions,
        private readonly EmbeddingProvider $embeddings,
        private readonly FileStorageService $storage,
    ) {}

    public function index(FileVersion $version): void
    {
        $version->loadMissing('file.user');

        // Already fully indexed for this content + model: nothing to do.
        $existing = $version->contentIndex()->first();
        if ($version->ai_status === AiIndexingStatus::Indexed && $existing !== null) {
            return;
        }

        // Consent/type/size may have changed since upload.
        if ($skip = $this->eligibility->recheck($version)) {
            $version->markAiSkipped($skip);

            return;
        }

        if ($this->eligibility->isImageType($version->server_mime_type)) {
            $this->indexImage($version, $existing);

            return;
        }

        $this->indexDocument($version, $existing);
    }

    /**
     * Text path: extract readable text, summarize it, then embed.
     */
    private function indexDocument(FileVersion $version, ?FileContentIndex $existing): void
    {
        $version->transitionAiTo(AiIndexingStatus::Extracting);
        $text = $this->extraction->extract($version);

        if (trim($text) === '') {
            throw new PermanentIndexingException('empty_content', 'The file has no readable text to index.');
        }

        $contentHash = hash('sha256', $text);

        // Same content already embedded with the same model: reuse it.
        if ($this->canReuse($existing, $contentHash)) {
            $version->markIndexed($existing->indexed_at ?? now());

            return;
        }

        $version->transitionAiTo(AiIndexingStatus::Describing);
        $description = $this->descriptions->describe(
            new ExtractedDocument($text, $version->server_mime_type, $version->original_name),
        );
        $this->assertValidDescription($description);

        $this->persist($version, $description, $this->chunk($text), $contentHash);
    }

    /**
     * Vision path: an image has no extractable text, so a vision model produces
     * the description directly and that text becomes the searchable content.
     */
    private function indexImage(FileVersion $version, ?FileContentIndex $existing): void
    {
        // The image bytes are the content; the version's checksum keys reuse.
        $contentHash = (string) $version->sha256;

        if ($this->canReuse($existing, $contentHash)) {
            $version->markIndexed($existing->indexed_at ?? now());

            return;
        }

        $version->transitionAiTo(AiIndexingStatus::Describing);
        $description = $this->descriptions->describeImage(
            $this->storage->absolutePath($version->storage_key),
            $version->server_mime_type,
            $version->original_name,
        );
        $this->assertValidDescription($description);

        // Make the description + keywords searchable through chunk/lexical scoring.
        $searchText = trim($description->description.' '.implode(' ', $description->keywords));

        $this->persist($version, $description, $this->chunk($searchText), $contentHash);
    }

    private function canReuse(?FileContentIndex $existing, string $contentHash): bool
    {
        return $existing !== null
            && $existing->content_hash === $contentHash
            && $existing->embedding_model === $this->embeddings->model();
    }

    /**
     * Embed the description + snippets and store the index and its chunks.
     *
     * @param  list<string>  $snippets
     */
    private function persist(FileVersion $version, FileDescription $description, array $snippets, string $contentHash): void
    {
        $version->transitionAiTo(AiIndexingStatus::Embedding);
        $inputs = array_merge([$description->description], $snippets);
        $vectors = $this->embeddings->embed($inputs);

        if (count($vectors) !== count($inputs)) {
            throw new TransientIndexingException(
                'embedding_count_mismatch',
                'The embedding provider returned an unexpected number of vectors.',
            );
        }

        DB::transaction(function () use ($version, $description, $snippets, $vectors, $contentHash): void {
            $index = FileContentIndex::updateOrCreate(
                ['file_version_id' => $version->id],
                [
                    'description' => $description->description,
                    'keywords' => $description->keywords,
                    'language' => $description->language,
                    'embedding' => $vectors[0]->values,
                    'description_model' => $this->descriptions->model(),
                    'embedding_model' => $this->embeddings->model(),
                    'content_hash' => $contentHash,
                    'provider_request_id' => $description->providerRequestId,
                    'input_tokens' => $description->inputTokens,
                    'indexed_at' => now(),
                ],
            );

            $index->replaceChunks($this->chunkRows($snippets, array_slice($vectors, 1)));
        });

        $version->markIndexed(now());
        $version->file->user->notify(new FileIndexed($version));
    }

    private function assertValidDescription(FileDescription $description): void
    {
        if (trim($description->description) === '') {
            throw new PermanentIndexingException('invalid_ai_response', 'The description provider returned no description.');
        }
    }

    /**
     * Split normalized text into a bounded number of fixed-size chunks.
     *
     * @return list<string>
     */
    private function chunk(string $text): array
    {
        $maxCharacters = max(1, (int) config('smartbackup.ai.chunk.max_characters'));
        $maxCount = max(1, (int) config('smartbackup.ai.chunk.max_count'));

        $snippets = [];
        $length = mb_strlen($text);

        for ($offset = 0; $offset < $length && count($snippets) < $maxCount; $offset += $maxCharacters) {
            $piece = trim(mb_substr($text, $offset, $maxCharacters));

            if ($piece !== '') {
                $snippets[] = $piece;
            }
        }

        return $snippets;
    }

    /**
     * @param  list<string>  $snippets
     * @param  list<EmbeddingVector>  $vectors
     * @return list<array{sequence:int, snippet:string, embedding:list<float>, embedding_model:string}>
     */
    private function chunkRows(array $snippets, array $vectors): array
    {
        $rows = [];

        foreach ($snippets as $i => $snippet) {
            $rows[] = [
                'sequence' => $i,
                'snippet' => $snippet,
                'embedding' => $vectors[$i]->values,
                'embedding_model' => $this->embeddings->model(),
            ];
        }

        return $rows;
    }
}
