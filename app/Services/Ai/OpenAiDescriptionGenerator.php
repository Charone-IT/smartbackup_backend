<?php

namespace App\Services\Ai;

use App\Contracts\Ai\DescriptionGenerator;
use App\DTOs\ExtractedDocument;
use App\DTOs\FileDescription;
use App\Exceptions\Ai\PermanentIndexingException;
use App\Exceptions\Ai\TransientIndexingException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Structured description/keywords via the OpenAI chat API. Not exercised in
 * tests, which use FakeDescriptionGenerator.
 */
class OpenAiDescriptionGenerator implements DescriptionGenerator
{
    public function model(): string
    {
        return (string) config('smartbackup.ai.description_model');
    }

    public function describe(ExtractedDocument $document): FileDescription
    {
        try {
            $response = $this->client()->post('/chat/completions', [
                'model' => $this->model(),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => 'Summarize the document. Reply with strict JSON: {"description": string, "keywords": string[], "language": string (ISO 639-1)}.'],
                    ['role' => 'user', 'content' => mb_substr($document->text, 0, 8000)],
                ],
            ]);
        } catch (Throwable $e) {
            throw new TransientIndexingException('description_provider_error', 'The description provider is unavailable.');
        }

        if ($response->failed()) {
            throw new TransientIndexingException('description_provider_error', 'The description provider returned an error.');
        }

        $payload = json_decode((string) $response->json('choices.0.message.content'), true);

        if (! is_array($payload) || ! isset($payload['description'], $payload['keywords'], $payload['language'])) {
            throw new PermanentIndexingException('invalid_ai_response', 'The description provider returned an unexpected format.');
        }

        return new FileDescription(
            description: (string) $payload['description'],
            keywords: array_values(array_map('strval', (array) $payload['keywords'])),
            language: (string) $payload['language'],
            providerRequestId: $response->json('id'),
            inputTokens: $response->json('usage.prompt_tokens'),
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
