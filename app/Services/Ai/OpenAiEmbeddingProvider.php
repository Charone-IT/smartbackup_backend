<?php

namespace App\Services\Ai;

use App\Contracts\Ai\EmbeddingProvider;
use App\DTOs\EmbeddingVector;
use App\Exceptions\Ai\TransientIndexingException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Embeddings via the OpenAI HTTP API. No vendor SDK is used; the Laravel HTTP
 * client sits behind the EmbeddingProvider contract. Not exercised in tests.
 */
class OpenAiEmbeddingProvider implements EmbeddingProvider
{
    public function model(): string
    {
        return (string) config('smartbackup.ai.embedding_model');
    }

    public function dimensions(): int
    {
        return (int) config('smartbackup.ai.embedding_dimensions');
    }

    /**
     * @param  list<string>  $texts
     * @return list<EmbeddingVector>
     */
    public function embed(array $texts): array
    {
        try {
            $response = $this->client()->post('/embeddings', [
                'model' => $this->model(),
                'dimensions' => $this->dimensions(),
                'input' => array_values($texts),
            ]);
        } catch (Throwable $e) {
            throw new TransientIndexingException('embedding_provider_error', 'The embedding provider is unavailable.');
        }

        if ($response->failed()) {
            throw new TransientIndexingException('embedding_provider_error', 'The embedding provider returned an error.');
        }

        return array_map(
            fn (array $item): EmbeddingVector => new EmbeddingVector(array_map('floatval', $item['embedding'])),
            $response->json('data', []),
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('smartbackup.ai.openai.base_url'))
            ->withToken((string) config('smartbackup.ai.openai.api_key'))
            ->timeout((int) config('smartbackup.ai.provider_timeout_seconds'))
            ->acceptJson();
    }
}
