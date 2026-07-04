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
 * Structured description/keywords via the Google Gemini API, using a JSON
 * response schema. Not exercised in tests, which use FakeDescriptionGenerator.
 */
class GeminiDescriptionGenerator implements DescriptionGenerator
{
    public function model(): string
    {
        return (string) config('smartbackup.ai.description_model');
    }

    public function describe(ExtractedDocument $document): FileDescription
    {
        try {
            $response = $this->client()->post("/models/{$this->model()}:generateContent", [
                'systemInstruction' => [
                    'parts' => [['text' => 'Summarize the document for search. Reply only with JSON matching the schema.']],
                ],
                'contents' => [
                    ['parts' => [['text' => mb_substr($document->text, 0, 8000)]]],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'description' => ['type' => 'STRING'],
                            'keywords' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                            'language' => ['type' => 'STRING'],
                        ],
                        'required' => ['description', 'keywords', 'language'],
                    ],
                ],
            ]);
        } catch (Throwable $e) {
            throw new TransientIndexingException('description_provider_error', 'The description provider is unavailable.');
        }

        if ($response->failed()) {
            throw new TransientIndexingException('description_provider_error', 'The description provider returned an error.');
        }

        $payload = json_decode((string) $response->json('candidates.0.content.parts.0.text'), true);

        if (! is_array($payload) || ! isset($payload['description'], $payload['keywords'], $payload['language'])) {
            throw new PermanentIndexingException('invalid_ai_response', 'The description provider returned an unexpected format.');
        }

        return new FileDescription(
            description: (string) $payload['description'],
            keywords: array_values(array_map('strval', (array) $payload['keywords'])),
            language: (string) $payload['language'],
            providerRequestId: $response->json('responseId'),
            inputTokens: $response->json('usageMetadata.promptTokenCount'),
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
