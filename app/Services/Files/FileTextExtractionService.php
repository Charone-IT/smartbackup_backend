<?php

namespace App\Services\Files;

use App\Contracts\Files\TextExtractor;
use App\Exceptions\Ai\PermanentIndexingException;
use App\Models\FileVersion;
use App\Services\Files\Extractors\PdfDocumentExtractor;
use App\Services\Files\Extractors\PlainTextExtractor;
use App\Services\Files\Extractors\WordDocumentExtractor;

/**
 * Routes a version's MIME type to a text extractor and normalizes the result.
 */
class FileTextExtractionService
{
    /** @var list<TextExtractor> */
    private array $extractors;

    public function __construct(
        private readonly FileStorageService $storage,
        PlainTextExtractor $plainText,
        WordDocumentExtractor $wordDocument,
        PdfDocumentExtractor $pdfDocument,
    ) {
        $this->extractors = [$plainText, $wordDocument, $pdfDocument];
    }

    /**
     * @throws PermanentIndexingException when no extractor supports the MIME type.
     */
    public function extract(FileVersion $version): string
    {
        $path = $this->storage->absolutePath($version->storage_key);

        foreach ($this->extractors as $extractor) {
            if ($extractor->supports($version->server_mime_type)) {
                return $this->normalize($extractor->extract($path));
            }
        }

        throw new PermanentIndexingException(
            'unsupported_type',
            'No text extractor is available for '.$version->server_mime_type.'.',
        );
    }

    /**
     * Force UTF-8, drop control characters (except tabs/newlines), collapse
     * whitespace, and cap the length to the configured maximum.
     */
    public function normalize(string $text): string
    {
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $text = preg_replace('/[^\P{C}\n\t]+/u', '', $text) ?? $text;
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;
        $text = trim($text);

        $max = (int) config('smartbackup.ai.max_extracted_characters');

        return $max > 0 ? mb_substr($text, 0, $max) : $text;
    }
}
