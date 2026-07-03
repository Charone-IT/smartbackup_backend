<?php

namespace App\DTOs;

/**
 * Validated, normalized inputs for one semantic/hybrid search.
 */
final readonly class SearchParameters
{
    /**
     * @param  list<string>  $categories
     * @param  list<string>  $mimeTypes
     */
    public function __construct(
        public string $query,
        public int $limit,
        public ?float $minimumMatchPercentage,
        public array $categories = [],
        public array $mimeTypes = [],
        public ?string $pathPrefix = null,
        public ?string $modifiedAfter = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $filters = $validated['filters'] ?? [];

        return new self(
            query: trim((string) $validated['query']),
            limit: (int) ($validated['limit'] ?? 20),
            minimumMatchPercentage: isset($validated['minimum_match_percentage'])
                ? (float) $validated['minimum_match_percentage']
                : null,
            categories: array_values($filters['categories'] ?? []),
            mimeTypes: array_values($filters['mime_types'] ?? []),
            pathPrefix: $filters['path_prefix'] ?? null,
            modifiedAfter: $filters['modified_after'] ?? null,
        );
    }

    /**
     * The filter set persisted with the search history record.
     *
     * @return array<string, mixed>
     */
    public function filtersForStorage(): array
    {
        return array_filter([
            'categories' => $this->categories,
            'mime_types' => $this->mimeTypes,
            'path_prefix' => $this->pathPrefix,
            'modified_after' => $this->modifiedAfter,
        ], fn ($value) => $value !== null && $value !== []);
    }
}
