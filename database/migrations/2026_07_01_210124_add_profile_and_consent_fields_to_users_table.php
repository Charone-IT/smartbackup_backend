<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('public_id')->nullable()->unique()->after('id');
            $table->boolean('ai_indexing_consent')->default(false)->after('password');
            $table->timestamp('ai_consent_at')->nullable()->after('ai_indexing_consent');
        });

        // The default utf8mb4_unicode_ci collation makes the existing unique
        // index on `email` case-insensitive, satisfying the UNIQUE(lower(email))
        // intent from the data model without a functional index.
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['public_id']);
            $table->dropColumn(['public_id', 'ai_indexing_consent', 'ai_consent_at']);
        });
    }
};
