<?php

namespace App\Providers;

use App\Contracts\Ai\DescriptionGenerator;
use App\Contracts\Ai\EmbeddingProvider;
use App\Services\Ai\FakeDescriptionGenerator;
use App\Services\Ai\FakeEmbeddingProvider;
use App\Services\Ai\GeminiDescriptionGenerator;
use App\Services\Ai\GeminiEmbeddingProvider;
use App\Services\Ai\OpenAiDescriptionGenerator;
use App\Services\Ai\OpenAiEmbeddingProvider;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    /**
     * Bind the AI provider contracts to a concrete implementation chosen by
     * configuration. Tests and CI select the deterministic fakes so a real
     * provider is never called or billed. Gemini is the default real provider.
     */
    public function register(): void
    {
        $provider = (string) config('smartbackup.ai.provider');

        $this->app->bind(EmbeddingProvider::class, match ($provider) {
            'fake' => FakeEmbeddingProvider::class,
            'openai' => OpenAiEmbeddingProvider::class,
            default => GeminiEmbeddingProvider::class,
        });

        $this->app->bind(DescriptionGenerator::class, match ($provider) {
            'fake' => FakeDescriptionGenerator::class,
            'openai' => OpenAiDescriptionGenerator::class,
            default => GeminiDescriptionGenerator::class,
        });
    }
}
