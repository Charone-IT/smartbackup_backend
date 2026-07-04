<?php

namespace App\Services\Files;

use App\DTOs\NewVersionData;
use App\Enums\AiIndexingStatus;
use App\Models\BackupSession;
use App\Models\File;
use App\Models\FileContentChunk;
use App\Models\FileContentIndex;
use App\Models\FileVersion;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Creates logical files and their immutable versions, keeping the stored object
 * and the database records consistent even when one of them fails.
 */
class FileVersionService
{
    public function __construct(private readonly FileStorageService $storage) {}

    /**
     * Return the version already created for this upload id, if any, so a
     * repeated upload is idempotent instead of creating a duplicate version.
     */
    public function findExistingUpload(User $user, string $clientUploadId): ?FileVersion
    {
        return FileVersion::query()
            ->where('client_upload_id', $clientUploadId)
            ->whereHas('file', fn ($query) => $query->where('user_id', $user->id))
            ->first();
    }

    /**
     * Store the upload and create a new logical file or a new immutable version.
     */
    public function createVersion(
        User $user,
        ?BackupSession $session,
        UploadedFile $upload,
        NewVersionData $data,
    ): FileVersion {
        $existing = $this->resolveExistingFile($user, $data->clientFileId);
        $filePublicId = $existing?->public_id ?? (string) Str::uuid();
        $versionNumber = $existing ? $existing->nextVersionNumber() : 1;

        $storageKey = $this->storage->generateKey($user->public_id, $filePublicId, $versionNumber);

        // Persist the object first; if the database work fails we delete it so
        // no orphaned object is left behind.
        $this->storage->store($upload, $storageKey);

        try {
            return DB::transaction(function () use ($user, $session, $existing, $filePublicId, $versionNumber, $storageKey, $data) {
                $file = $existing ?? new File(['public_id' => $filePublicId]);

                if ($existing?->trashed()) {
                    $existing->restore();
                }

                $file->user()->associate($user);
                $file->forceFill([
                    'public_id' => $filePublicId,
                    'name' => $data->name,
                    'relative_path' => $data->relativePath,
                    'extension' => $data->extension,
                    'mime_type' => $data->serverMime,
                    'category' => $data->category->value,
                    'client_file_id' => $data->clientFileId,
                ])->save();

                $version = $file->versions()->create([
                    'backup_session_id' => $session?->id,
                    'client_upload_id' => $data->clientUploadId,
                    'version_number' => $versionNumber,
                    'disk' => $this->storage->diskName(),
                    'storage_key' => $storageKey,
                    'original_name' => $data->name,
                    'server_mime_type' => $data->serverMime,
                    'size_bytes' => $data->sizeBytes,
                    'sha256' => $data->sha256,
                    'source_modified_at' => $data->sourceModifiedAt,
                    'ai_status' => $data->aiStatus->value,
                ]);

                $file->latest_version_id = $version->id;
                $file->version_count = $file->versions()->count();
                $file->save();

                $session?->recordSuccessfulUpload($data->sizeBytes);

                return $version->setRelation('file', $file);
            });
        } catch (Throwable $e) {
            $this->storage->delete($storageKey);

            throw $e;
        }
    }

    /**
     * Restore an older version by copying its stored object into a brand new
     * current version, preserving the full audit trail.
     */
    public function restoreVersion(File $file, FileVersion $source): FileVersion
    {
        $versionNumber = $file->nextVersionNumber();
        $storageKey = $this->storage->generateKey($file->user->public_id, $file->public_id, $versionNumber);

        $this->storage->copy($source->storage_key, $storageKey);

        // The restored content is byte-identical, so any existing index can be
        // copied to the new version without calling the AI provider again.
        $source->loadMissing('contentIndex.chunks');

        try {
            return DB::transaction(function () use ($file, $source, $versionNumber, $storageKey) {
                $sourceIndex = $source->contentIndex;

                $version = $file->versions()->create([
                    'backup_session_id' => null,
                    'client_upload_id' => (string) Str::uuid(),
                    'version_number' => $versionNumber,
                    'disk' => $this->storage->diskName(),
                    'storage_key' => $storageKey,
                    'original_name' => $source->original_name,
                    'server_mime_type' => $source->server_mime_type,
                    'size_bytes' => $source->size_bytes,
                    'sha256' => $source->sha256,
                    'source_modified_at' => $source->source_modified_at,
                    'ai_status' => ($sourceIndex ? AiIndexingStatus::Indexed : AiIndexingStatus::NotRequested)->value,
                ]);

                if ($sourceIndex !== null) {
                    $version->indexed_at = now();
                    $version->save();
                    $this->copyContentIndex($version, $sourceIndex);
                }

                $file->latest_version_id = $version->id;
                $file->version_count = $file->versions()->count();
                $file->save();

                return $version->setRelation('file', $file);
            });
        } catch (Throwable $e) {
            $this->storage->delete($storageKey);

            throw $e;
        }
    }

    private function copyContentIndex(FileVersion $version, FileContentIndex $source): void
    {
        $index = $version->contentIndex()->create([
            'description' => $source->description,
            'keywords' => $source->keywords,
            'language' => $source->language,
            'embedding' => $source->embedding,
            'description_model' => $source->description_model,
            'embedding_model' => $source->embedding_model,
            'content_hash' => $source->content_hash,
            'provider_request_id' => $source->provider_request_id,
            'input_tokens' => $source->input_tokens,
            'indexed_at' => now(),
        ]);

        $index->replaceChunks($source->chunks->map(fn (FileContentChunk $chunk): array => [
            'sequence' => $chunk->sequence,
            'snippet' => $chunk->snippet,
            'embedding' => $chunk->embedding,
            'embedding_model' => $chunk->embedding_model,
        ])->all());
    }

    private function resolveExistingFile(User $user, ?string $clientFileId): ?File
    {
        if ($clientFileId === null) {
            return null;
        }

        return $user->files()->withTrashed()->where('client_file_id', $clientFileId)->first();
    }
}
