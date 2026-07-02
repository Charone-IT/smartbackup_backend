<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_content_chunks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('file_content_index_id')->constrained('file_content_indexes')->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->text('snippet');
            $table->json('embedding');
            $table->string('embedding_model', 120);
            $table->timestamps();

            $table->unique(['file_content_index_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_content_chunks');
    }
};
