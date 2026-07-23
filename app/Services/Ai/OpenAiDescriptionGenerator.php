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

        return $this->parse($response);
    }

    public function describeImage(string $absolutePath, string $mimeType, string $name): FileDescription
    {
        $bytes = @file_get_contents($absolutePath);

        if ($bytes === false) {
            throw new PermanentIndexingException('image_unreadable', 'The image could not be read for indexing.');
        }

        try {
            $response = $this->client()->post('/chat/completions', [
                'model' => $this->model(),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => 'Describe the image for search. Note objects, people, scene, setting, colors, actions, and any visible text. Reply with strict JSON: {"description": string, "keywords": string[], "language": string (ISO 639-1)}.'],
                    ['role' => 'user', 'content' => [
                        ['type' => 'text', 'text' => 'Filename: '.$name],
                        ['type' => 'image_url', 'image_url' => ['url' => 'data:'.$mimeType.';base64,'.base64_encode($bytes)]],
                    ]],
                ],
            ]);
        } catch (Throwable $e) {
            throw new TransientIndexingException('description_provider_error', 'The description provider is unavailable.');
        }

        return $this->parse($response);
    }

    private function parse(\Illuminate\Http\Client\Response $response): FileDescription
    {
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
