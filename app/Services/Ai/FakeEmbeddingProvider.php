<?php

namespace App\Services\Ai;

use App\Contracts\Ai\EmbeddingProvider;
use App\DTOs\EmbeddingVector;

/**
 * Deterministic, offline embedding provider for tests and CI. It hashes tokens
 * into buckets so texts that share vocabulary produce similar vectors, which
 * makes cosine-similarity ordering predictable without calling a real service.
 */
class FakeEmbeddingProvider implements EmbeddingProvider
{
    public function model(): string
    {
        return 'fake-embedding-v1';
    }

    public function dimensions(): int
    {
        return max(1, (int) config('smartbackup.ai.embedding_dimensions'));
    }

    /**
     * @param  list<string>  $texts
     * @return list<EmbeddingVector>
     */
    public function embed(array $texts): array
    {
        return array_map(fn (string $text): EmbeddingVector => $this->embedOne($text), array_values($texts));
    }

    private function embedOne(string $text): EmbeddingVector
    {
        $dimensions = $this->dimensions();
        $vector = array_fill(0, $dimensions, 0.0);

        foreach ($this->tokenize($text) as $token) {
            $bucket = (int) (crc32($token) % $dimensions);
            $vector[$bucket] += 1.0;
        }

        return new EmbeddingVector($vector);
    }

    /**
     * @return list<string>
     */
    private function tokenize(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $matches);

        return $matches[0];
    }
}
