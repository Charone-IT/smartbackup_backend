<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->assertAiConfigurationIsValid();
        $this->configurePasswordRules();
        $this->configureRateLimiters();
    }

    private function assertAiConfigurationIsValid(): void
    {
        $embeddingDimensions = (int) config('smartbackup.ai.embedding_dimensions');
        $databaseDimensions = (int) config('smartbackup.ai.database_vector_dimensions');
        $semanticWeight = (float) config('smartbackup.ai.search.semantic_weight');
        $lexicalWeight = (float) config('smartbackup.ai.search.lexical_weight');

        if ($embeddingDimensions < 1) {
            throw new LogicException('AI embedding dimensions must be a positive integer.');
        }

        if ($embeddingDimensions !== $databaseDimensions) {
            throw new LogicException(sprintf(
                'AI embedding dimensions (%d) do not match database vector dimensions (%d).',
                $embeddingDimensions,
                $databaseDimensions,
            ));
        }

        if (abs(($semanticWeight + $lexicalWeight) - 1.0) > 0.00001) {
            throw new LogicException('AI search semantic and lexical weights must total 1.0.');
        }
    }

    private function configurePasswordRules(): void
    {
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }

    /**
     * Named limiters for the sensitive authentication endpoints. Each is scoped
     * so a single client cannot exhaust the limit for other users.
     */
    private function configureRateLimiters(): void
    {
        RateLimiter::for('auth-register', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        foreach (['auth-login', 'auth-forgot', 'auth-reset'] as $limiter) {
            RateLimiter::for($limiter, fn (Request $request) => Limit::perMinute(5)
                ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));
        }

        // Per-user limits on the expensive/billed operations.
        RateLimiter::for('ai-search', fn (Request $request) => Limit::perMinute(30)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('file-upload', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('ai-reindex', fn (Request $request) => Limit::perMinute(20)
            ->by($request->user()?->id ?: $request->ip()));
    }
}
