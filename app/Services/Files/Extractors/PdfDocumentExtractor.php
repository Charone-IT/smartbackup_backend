<?php

namespace App\Services\Files\Extractors;

use App\Contracts\Files\TextExtractor;
use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Extracts text from text-bearing PDFs via smalot/pdfparser. Scanned/image PDFs
 * yield little or no text and are treated as empty content downstream.
 */
class PdfDocumentExtractor implements TextExtractor
{
    public function __construct(private readonly Parser $parser) {}

    public function supports(string $mimeType): bool
    {
        return $mimeType === 'application/pdf';
    }

    public function extract(string $absolutePath): string
    {
        try {
            return trim($this->parser->parseFile($absolutePath)->getText());
        } catch (Throwable) {
            // Corrupt or unreadable PDFs are treated as empty rather than errors.
            return '';
        }
    }
}
