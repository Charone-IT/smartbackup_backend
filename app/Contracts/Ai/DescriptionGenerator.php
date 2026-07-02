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
}
