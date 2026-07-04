<?php

namespace Database\Seeders;

use App\Enums\AiIndexingStatus;
use App\Enums\BackupSessionStatus;
use App\Jobs\IndexFileVersion;
use App\Models\User;
use App\Services\Files\FileStorageService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * Seeds a demo account with sample, non-personal files. When AI_PROVIDER=fake
 * the files are indexed synchronously and immediately searchable; with a real
 * provider, indexing is attempted and skipped gracefully if it is unavailable.
 */
class DemoSeeder extends Seeder
{
    /**
     * @var list<array{name:string, mime:string, category:string, body:string}>
     */
    private const DOCUMENTS = [
        ['name' => 'welcome.txt', 'mime' => 'text/plain', 'category' => 'document', 'body' => "Welcome to SmartBackup.\n\nThis demo document explains how automatic backups protect your files and how versioning lets you restore an earlier copy at any time."],
        ['name' => 'marketing-plan.md', 'mime' => 'text/markdown', 'category' => 'document', 'body' => "# 2025 Marketing Plan\n\nThe annual budget funds digital advertising, partner campaigns, live events, and creative research. Monthly variance is reviewed and approved by finance."],
        ['name' => 'pancakes.md', 'mime' => 'text/markdown', 'category' => 'document', 'body' => "# Fluffy Pancakes\n\nCombine flour, eggs, milk, sugar, and baking powder. Cook on a hot griddle until golden and serve with maple syrup and fresh berries."],
    ];

    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'demo@smartbackup.test'],
            ['name' => 'Demo User', 'password' => Hash::make('Demo-Passw0rd')],
        );
        $user->grantAiConsent();
        $user->backupPolicy()->firstOrCreate([]);

        if ($user->files()->exists()) {
            return; // already seeded
        }

        $session = $user->backupSessions()->create([
            'client_session_id' => (string) Str::uuid(),
            'status' => BackupSessionStatus::Completed,
            'started_at' => now(),
            'completed_at' => now(),
            'files_discovered' => count(self::DOCUMENTS),
            'files_uploaded' => count(self::DOCUMENTS),
        ]);

        $storage = app(FileStorageService::class);

        foreach (self::DOCUMENTS as $document) {
            $file = $user->files()->create([
                'client_file_id' => (string) Str::uuid(),
                'name' => $document['name'],
                'relative_path' => '/Documents/'.$document['name'],
                'extension' => pathinfo($document['name'], PATHINFO_EXTENSION),
                'mime_type' => $document['mime'],
                'category' => $document['category'],
            ]);

            $key = $storage->generateKey($user->public_id, $file->public_id, 1);
            $storage->disk()->put($key, $document['body']);

            $version = $file->versions()->create([
                'backup_session_id' => $session->id,
                'client_upload_id' => (string) Str::uuid(),
                'version_number' => 1,
                'disk' => $storage->diskName(),
                'storage_key' => $key,
                'original_name' => $document['name'],
                'server_mime_type' => $document['mime'],
                'size_bytes' => strlen($document['body']),
                'sha256' => hash('sha256', $document['body']),
                'ai_status' => AiIndexingStatus::Queued,
            ]);

            $file->forceFill(['latest_version_id' => $version->id, 'version_count' => 1])->save();

            try {
                IndexFileVersion::dispatchSync($version->id);
            } catch (Throwable $e) {
                // Leave the version queued for a worker if the provider is unavailable.
            }
        }
    }
}
