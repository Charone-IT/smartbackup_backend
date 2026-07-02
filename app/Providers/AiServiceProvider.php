<?php

namespace App\Providers;

use App\Contracts\Ai\DescriptionGenerator;
use App\Contracts\Ai\EmbeddingProvider;
use App\Services\Ai\FakeDescriptionGenerator;
use App\Services\Ai\FakeEmbeddingProvider;
use App\Services\Ai\OpenAiDescriptionGenerator;
use App\Services\Ai\OpenAiEmbeddingProvider;
use Illuminate\Support\ServiceProvider;

class AiServiceProvider extends ServiceProvider
{
    /**
     * Bind the AI provider contracts to a concrete implementation chosen by
     * configuration. Tests and CI select the deterministic fakes so a real
     * provider is never called or billed.
     */
    public function register(): void
    {
        $useFakes = config('smartbackup.ai.provider') === 'fake';

        $this->app->bind(
            EmbeddingProvider::class,
            $useFakes ? FakeEmbeddingProvider::class : OpenAiEmbeddingProvider::class,
        );

        $this->app->bind(
            DescriptionGenerator::class,
            $useFakes ? FakeDescriptionGenerator::class : OpenAiDescriptionGenerator::class,
        );
    }
}
