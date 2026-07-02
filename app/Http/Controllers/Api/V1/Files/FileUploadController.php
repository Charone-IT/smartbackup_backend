<?php

namespace App\Http\Controllers\Api\V1\Files;

use App\DTOs\NewVersionData;
use App\Enums\AiIndexingStatus;
use App\Enums\ApiErrorCode;
use App\Enums\BackupSessionStatus;
use App\Enums\FileCategory;
use App\Exceptions\InvalidStateTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Files\UploadFileRequest;
use App\Http\Resources\Api\V1\FileResource;
use App\Http\Resources\Api\V1\FileVersionResource;
use App\Models\BackupSession;
use App\Models\FileVersion;
use App\Models\User;
use App\Services\Files\FileVersionService;
use App\Support\ApiResponse;
use App\Support\RelativePath;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class FileUploadController extends Controller
{
    public function __construct(private readonly FileVersionService $versions) {}

    /**
     * Multipart upload that creates a logical file or a new immutable version.
     */
    public function store(UploadFileRequest $request, string $session): JsonResponse
    {
        $user = $request->user();
        $backupSession = $this->resolveSession($user, $session);

        // Idempotent replay: the same client_upload_id returns the original.
        if ($existing = $this->versions->findExistingUpload($user, $request->validated('client_upload_id'))) {
            return $this->respond($existing, Response::HTTP_OK);
        }

        $upload = $request->file('file');

        $serverSha256 = hash_file('sha256', $upload->getRealPath());
        if (! hash_equals($serverSha256, mb_strtolower($request->validated('sha256')))) {
            return ApiResponse::error(
                'The uploaded file does not match the provided checksum.',
                ApiErrorCode::ChecksumMismatch,
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        try {
            $relativePath = RelativePath::normalize($request->validated('relative_path'));
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['relative_path' => [$e->getMessage()]]);
        }

        $mime = $upload->getMimeType() ?? $upload->getClientMimeType();
        $name = RelativePath::basename($relativePath);

        $data = new NewVersionData(
            clientFileId: $request->validated('client_file_id'),
            clientUploadId: $request->validated('client_upload_id'),
            relativePath: $relativePath,
            name: $name,
            extension: $this->extensionFor($upload->getClientOriginalName(), $name),
            serverMime: $mime,
            category: FileCategory::fromMimeType($mime),
            sizeBytes: (int) $upload->getSize(),
            sha256: $serverSha256,
            sourceModifiedAt: $request->date('source_modified_at'),
            aiStatus: $this->resolveAiStatus($user, $request, $mime, (int) $upload->getSize()),
        );

        $version = $this->versions->createVersion($user, $backupSession, $upload, $data);

        // NOTE: Phase 5 dispatches IndexFileVersion here when ai_status is queued.

        return $this->respond($version, Response::HTTP_ACCEPTED);
    }

    private function respond(FileVersion $version, int $status): JsonResponse
    {
        $file = $version->file->loadMissing('latestVersion');

        return ApiResponse::success([
            'file' => new FileResource($file),
            'version' => new FileVersionResource($version),
        ], meta: [
            'poll' => '/api/v1/files/'.$file->public_id.'/index-status',
        ], status: $status);
    }

    private function resolveSession(User $user, string $publicId): BackupSession
    {
        $session = $user->backupSessions()->where('public_id', $publicId)->firstOrFail();

        if (! in_array($session->status, [BackupSessionStatus::Open, BackupSessionStatus::Processing], true)) {
            throw new InvalidStateTransitionException('This backup session is closed to new uploads.');
        }

        return $session;
    }

    private function resolveAiStatus(User $user, Request $request, string $mime, int $sizeBytes): AiIndexingStatus
    {
        $policyDefault = $user->backupPolicy?->shouldRequestAiIndexing() ?? true;
        $requested = $request->boolean('request_ai_indexing', $policyDefault);

        return match (true) {
            ! $requested => AiIndexingStatus::NotRequested,
            ! $user->hasAiConsent() => AiIndexingStatus::NotConsented,
            ! in_array($mime, (array) config('smartbackup.ai.supported_mime_types'), true) => AiIndexingStatus::SkippedType,
            $sizeBytes > (int) config('smartbackup.ai.max_file_bytes') => AiIndexingStatus::SkippedSize,
            default => AiIndexingStatus::Queued,
        };
    }

    private function extensionFor(string $originalName, string $fallbackName): ?string
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION)
            ?: pathinfo($fallbackName, PATHINFO_EXTENSION);

        return $extension !== '' ? mb_strtolower(substr($extension, 0, 32)) : null;
    }
}
