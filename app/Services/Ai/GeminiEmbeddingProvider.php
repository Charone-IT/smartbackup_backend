<?php

namespace App\Services\Ai;

use App\Contracts\Ai\EmbeddingProvider;
use App\DTOs\EmbeddingVector;
use App\Exceptions\Ai\TransientIndexingException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Embeddings via the Google Gemini API (Generative Language API). No vendor SDK
 * is used; the Laravel HTTP client sits behind the EmbeddingProvider contract.
 * Not exercised in tests, which use FakeEmbeddingProvider.
 */
class GeminiEmbeddingProvider implements EmbeddingProvider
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
        $requests = array_map(fn (string $text): array => [
            'model' => 'models/'.$this->model(),
            'content' => ['parts' => [['text' => $text]]],
            'outputDimensionality' => $this->dimensions(),
        ], array_values($texts));

        try {
            $response = $this->client()->post("/models/{$this->model()}:batchEmbedContents", [
                'requests' => $requests,
            ]);
        } catch (Throwable $e) {
            throw new TransientIndexingException('embedding_provider_error', 'The embedding provider is unavailable.');
        }

        if ($response->failed()) {
            throw new TransientIndexingException('embedding_provider_error', 'The embedding provider returned an error.');
        }

        return array_map(
            fn (array $embedding): EmbeddingVector => new EmbeddingVector(array_map('floatval', $embedding['values'])),
            $response->json('embeddings', []),
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('smartbackup.ai.gemini.base_url'))
            ->withHeaders(['x-goog-api-key' => (string) config('smartbackup.ai.gemini.api_key')])
            ->timeout((int) config('smartbackup.ai.provider_timeout_seconds'))
            ->acceptJson();
    }
}
