<?php

namespace App\Services\Files\Extractors;

use App\Contracts\Files\TextExtractor;

/**
 * Reads inherently textual formats (plain text, Markdown, CSV, JSON) directly.
 */
class PlainTextExtractor implements TextExtractor
{
    private const MIME_TYPES = [
        'text/plain',
        'text/markdown',
        'text/csv',
        'application/csv',
        'application/json',
    ];

    public function supports(string $mimeType): bool
    {
        return in_array($mimeType, self::MIME_TYPES, true);
    }

    public function extract(string $absolutePath): string
    {
        return (string) file_get_contents($absolutePath);
    }
}
