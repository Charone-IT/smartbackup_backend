<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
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
}
