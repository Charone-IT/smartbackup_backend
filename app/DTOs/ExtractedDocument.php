<?php

namespace App\DTOs;

/**
 * Normalized, readable text extracted from one file version.
 */
final readonly class ExtractedDocument
{
    public function __construct(
        public string $text,
        public string $mimeType,
        public string $name,
    ) {}

    public function isEmpty(): bool
    {
        return trim($this->text) === '';
    }
}
