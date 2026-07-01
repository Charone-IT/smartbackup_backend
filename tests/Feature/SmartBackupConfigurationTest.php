<?php

namespace Tests\Feature;

use Tests\TestCase;

class SmartBackupConfigurationTest extends TestCase
{
    public function test_embedding_and_database_dimensions_match(): void
    {
        $this->assertSame(
            config('smartbackup.ai.embedding_dimensions'),
            config('smartbackup.ai.database_vector_dimensions'),
        );
        $this->assertSame(1536, config('smartbackup.ai.embedding_dimensions'));
    }

    public function test_search_weights_total_one(): void
    {
        $total = config('smartbackup.ai.search.semantic_weight')
            + config('smartbackup.ai.search.lexical_weight');

        $this->assertEqualsWithDelta(1.0, $total, 0.00001);
    }

    public function test_phase_zero_evaluation_manifest_has_twelve_valid_queries(): void
    {
        $fixtureDirectory = base_path('tests/Fixtures/ai-evaluation');
        $manifest = json_decode(
            file_get_contents($fixtureDirectory.'/queries.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertCount(12, $manifest);

        foreach ($manifest as $evaluation) {
            $this->assertNotEmpty($evaluation['query']);
            $this->assertNotEmpty($evaluation['expected_files']);

            foreach ($evaluation['expected_files'] as $filename) {
                $this->assertFileExists($fixtureDirectory.'/documents/'.$filename);
            }
        }
    }
}
