<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_content_indexes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('file_version_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('description');
            $table->json('keywords');
            $table->string('language', 16);
            // MySQL has no native vector type in the prototype: embeddings are
            // stored as a JSON array and ranked with application-side cosine
            // similarity.
            $table->json('embedding');
            $table->string('description_model', 120);
            $table->string('embedding_model', 120);
            $table->char('content_hash', 64)->index();
            $table->string('provider_request_id')->nullable();
            $table->unsignedInteger('input_tokens')->nullable();
            $table->timestamp('indexed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_content_indexes');
    }
};
