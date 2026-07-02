<?php

namespace App\Contracts\Ai;

use App\DTOs\EmbeddingVector;

interface EmbeddingProvider
{
    public function model(): string;

    public function dimensions(): int;

    /**
     * Embed a batch of texts, preserving order.
     *
     * @param  list<string>  $texts
     * @return list<EmbeddingVector>
     */
    public function embed(array $texts): array;
}
