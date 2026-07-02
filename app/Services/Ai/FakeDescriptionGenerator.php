<?php

namespace App\Services\Ai;

use App\Contracts\Ai\DescriptionGenerator;
use App\DTOs\ExtractedDocument;
use App\DTOs\FileDescription;

/**
 * Deterministic, offline description generator for tests and CI: a truncated
 * summary plus the most frequent keywords. Never calls a real provider.
 */
class FakeDescriptionGenerator implements DescriptionGenerator
{
    public function model(): string
    {
        return 'fake-description-v1';
    }

    public function describe(ExtractedDocument $document): FileDescription
    {
        $summary = trim(preg_replace('/\s+/', ' ', $document->text) ?? $document->text);
        $description = mb_substr($summary, 0, 240);

        if ($description === '') {
            $description = 'No readable summary available.';
        }

        return new FileDescription(
            description: $description,
            keywords: $this->keywords($document->text),
            language: 'en',
            providerRequestId: null,
            inputTokens: str_word_count($document->text),
        );
    }

    /**
     * The five most frequent meaningful words.
     *
     * @return list<string>
     */
    private function keywords(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}]{4,}/u', mb_strtolower($text), $matches);

        $counts = array_count_values($matches[0]);
        arsort($counts);

        return array_values(array_slice(array_keys($counts), 0, 5));
    }
}
