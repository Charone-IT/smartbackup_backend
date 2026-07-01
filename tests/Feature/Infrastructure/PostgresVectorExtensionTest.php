<?php

namespace Tests\Feature\Infrastructure;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PostgresVectorExtensionTest extends TestCase
{
    public function test_vector_extension_is_enabled_on_postgresql(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('pgvector is verified by the PostgreSQL CI job.');
        }

        $extension = DB::selectOne(
            "SELECT extname, extversion FROM pg_extension WHERE extname = 'vector'",
        );

        $this->assertNotNull($extension);
        $this->assertSame('vector', $extension->extname);
        $this->assertNotEmpty($extension->extversion);
    }
}
