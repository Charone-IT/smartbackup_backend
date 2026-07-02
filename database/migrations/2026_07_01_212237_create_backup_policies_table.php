<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_policies', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('frequency', 20)->default('realtime');
            $table->string('network', 20)->default('wifi');
            $table->unsignedTinyInteger('minimum_battery_percent')->default(30);
            $table->string('destination', 20)->default('cloud');
            $table->unsignedBigInteger('maximum_file_bytes')->default(524_288_000);
            $table->json('included_types');
            $table->json('excluded_paths');
            $table->boolean('ai_indexing_enabled')->default(true);
            $table->timestamps();
        });

        // MySQL 8 enforces these; SQLite (fast local tests) validates the same
        // rules in the form request instead.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE backup_policies ADD CONSTRAINT chk_backup_policies_battery CHECK (minimum_battery_percent BETWEEN 0 AND 100)');
            DB::statement('ALTER TABLE backup_policies ADD CONSTRAINT chk_backup_policies_max_bytes CHECK (maximum_file_bytes > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_policies');
    }
};
