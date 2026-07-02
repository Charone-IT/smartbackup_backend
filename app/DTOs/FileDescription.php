<?php

namespace App\DTOs;

/**
 * Structured summary metadata produced by a description generator.
 */
final readonly class FileDescription
{
    /**
     * @param  list<string>  $keywords
     */
    public function __construct(
        public string $description,
        public array $keywords,
        public string $language,
        public ?string $providerRequestId = null,
        public ?int $inputTokens = null,
    ) {}
}
