<?php

namespace App\DTOs;

/**
 * A single embedding vector.
 */
final readonly class EmbeddingVector
{
    /**
     * @param  list<float>  $values
     */
    public function __construct(public array $values) {}

    public function dimensions(): int
    {
        return count($this->values);
    }
}
