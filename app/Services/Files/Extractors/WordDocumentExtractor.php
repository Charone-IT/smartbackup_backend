<?php

namespace App\Services\Files\Extractors;

use App\Contracts\Files\TextExtractor;
use ZipArchive;

/**
 * Extracts the visible text from a .docx (Office Open XML) file by reading its
 * document part directly — no heavyweight Office library required.
 */
class WordDocumentExtractor implements TextExtractor
{
    private const MIME_TYPE = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';

    public function supports(string $mimeType): bool
    {
        return $mimeType === self::MIME_TYPE;
    }

    public function extract(string $absolutePath): string
    {
        $zip = new ZipArchive;

        if ($zip->open($absolutePath) !== true) {
            return '';
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            return '';
        }

        // Turn paragraph and break boundaries into newlines, then strip the tags.
        $xml = str_replace(['</w:p>', '<w:br/>', '<w:br />'], "\n", $xml);

        return trim(html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1));
    }
}
