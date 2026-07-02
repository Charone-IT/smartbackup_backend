<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('client_session_id');
            $table->string('status', 20)->default('open')->index();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            // Unsigned counters inherently enforce the "counters >= 0" rule.
            $table->unsignedInteger('files_discovered')->default(0);
            $table->unsignedInteger('files_uploaded')->default(0);
            $table->unsignedInteger('files_failed')->default(0);
            $table->unsignedBigInteger('bytes_uploaded')->default(0);
            $table->text('error_summary')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'client_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backup_sessions');
    }
};
