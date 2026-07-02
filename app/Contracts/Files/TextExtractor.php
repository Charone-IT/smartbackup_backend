<?php

namespace App\Contracts\Files;

interface TextExtractor
{
    public function supports(string $mimeType): bool;

    /**
     * Extract readable text from a file on the local filesystem.
     */
    public function extract(string $absolutePath): string;
}
