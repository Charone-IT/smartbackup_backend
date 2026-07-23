<?php

namespace App\Contracts\Ai;

use App\DTOs\ExtractedDocument;
use App\DTOs\FileDescription;

interface DescriptionGenerator
{
    /**
     * The model identifier stored alongside generated metadata.
     */
    public function model(): string;

    public function describe(ExtractedDocument $document): FileDescription;

    /**
     * Describe an image using a vision model. The image at [$absolutePath] is
     * the content — there is no extracted text to summarize.
     */
    public function describeImage(string $absolutePath, string $mimeType, string $name): FileDescription;
}
