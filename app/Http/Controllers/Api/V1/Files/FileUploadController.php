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
use App\Jobs\IndexFileVersion;
use App\Models\BackupSession;
use App\Models\FileVersion;
use App\Models\User;
use App\Services\Files\FileEligibilityService;
use App\Services\Files\FileVersionService;
use App\Support\ApiResponse;
use App\Support\RelativePath;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class FileUploadController extends Controller
{
    public function __construct(
        private readonly FileVersionService $versions,
        private readonly FileEligibilityService $eligibility,
    ) {}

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
        $sizeBytes = (int) $upload->getSize();

        $requested = $request->boolean(
            'request_ai_indexing',
            $user->backupPolicy?->shouldRequestAiIndexing() ?? true,
        );

        $data = new NewVersionData(
            clientFileId: $request->validated('client_file_id'),
            clientUploadId: $request->validated('client_upload_id'),
            relativePath: $relativePath,
            name: $name,
            extension: $this->extensionFor($upload->getClientOriginalName(), $name),
            serverMime: $mime,
            category: FileCategory::fromMimeType($mime),
            sizeBytes: $sizeBytes,
            sha256: $serverSha256,
            sourceModifiedAt: $request->date('source_modified_at'),
            aiStatus: $this->eligibility->initialStatus($user, $requested, $mime, $sizeBytes),
        );

        $version = $this->versions->createVersion($user, $backupSession, $upload, $data);

        if ($version->ai_status === AiIndexingStatus::Queued) {
            IndexFileVersion::dispatch($version->id);
        }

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

    private function extensionFor(string $originalName, string $fallbackName): ?string
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION)
            ?: pathinfo($fallbackName, PATHINFO_EXTENSION);

        return $extension !== '' ? mb_strtolower(substr($extension, 0, 32)) : null;
    }
}
