<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The circular reference (files -> file_versions -> files) is created
        // only after both tables exist. SQLite cannot add a foreign key via
        // ALTER TABLE, so the constraint is applied on the real database only;
        // the column already exists and is maintained in application logic.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('files', function (Blueprint $table): void {
            $table->foreign('latest_version_id')
                ->references('id')->on('file_versions')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('files', function (Blueprint $table): void {
            $table->dropForeign(['latest_version_id']);
        });
    }
};
