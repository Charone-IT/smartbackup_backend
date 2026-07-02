<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('client_file_id')->nullable();
            $table->string('name');
            $table->text('relative_path');
            $table->string('extension', 32)->nullable();
            $table->string('mime_type');
            $table->string('category', 20)->index();
            // latest_version_id FK is added in a later migration once file_versions exists.
            $table->unsignedBigInteger('latest_version_id')->nullable()->index();
            $table->unsignedInteger('version_count')->default(0);
            $table->softDeletes();
            $table->timestamps();

            // PostgreSQL/MySQL both allow multiple NULL client_file_id values,
            // so this only constrains real device identifiers.
            $table->unique(['user_id', 'client_file_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
