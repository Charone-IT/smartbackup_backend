<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_versions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->foreignId('backup_session_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('client_upload_id');
            $table->unsignedInteger('version_number');
            $table->string('disk', 50);
            $table->string('storage_key', 512)->unique();
            $table->string('original_name');
            $table->string('server_mime_type');
            $table->unsignedBigInteger('size_bytes');
            $table->char('sha256', 64)->index();
            $table->timestamp('source_modified_at')->nullable();
            $table->string('ai_status', 30)->default('not_requested')->index();
            $table->string('ai_failure_code', 100)->nullable();
            $table->text('ai_failure_message')->nullable();
            $table->timestamp('indexed_at')->nullable();
            $table->timestamps();

            $table->unique(['file_id', 'version_number']);
            $table->unique(['file_id', 'client_upload_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_versions');
    }
};
