<?php

namespace App\DTOs;

use App\Enums\AiIndexingStatus;
use App\Enums\FileCategory;
use DateTimeInterface;

/**
 * Server-validated metadata for creating one immutable file version.
 */
final readonly class NewVersionData
{
    public function __construct(
        public ?string $clientFileId,
        public string $clientUploadId,
        public string $relativePath,
        public string $name,
        public ?string $extension,
        public string $serverMime,
        public FileCategory $category,
        public int $sizeBytes,
        public string $sha256,
        public ?DateTimeInterface $sourceModifiedAt,
        public AiIndexingStatus $aiStatus,
    ) {}
}
