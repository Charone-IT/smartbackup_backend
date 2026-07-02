<?php

namespace App\Http\Controllers\Api\V1\Files;

use App\Enums\AiIndexingStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\IndexStatusResource;
use App\Jobs\IndexFileVersion;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\User;
use App\Services\Files\FileEligibilityService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FileIndexController extends Controller
{
    public function __construct(private readonly FileEligibilityService $eligibility) {}

    /**
     * Latest-version indexing state, description, keywords, and safe failure.
     */
    public function status(Request $request, string $file): JsonResponse
    {
        $version = $this->latestVersion($request->user(), $file);

        return ApiResponse::success(new IndexStatusResource($version));
    }

    /**
     * Retry or rebuild the latest version's index. Re-checks consent and
     * eligibility; the client never chooses the provider model.
     */
    public function reindex(Request $request, string $file): JsonResponse
    {
        $user = $request->user();
        $version = $this->latestVersion($user, $file);

        $status = $this->eligibility->initialStatus(
            $user,
            requested: true,
            mimeType: $version->server_mime_type,
            sizeBytes: $version->size_bytes,
        );

        if ($status === AiIndexingStatus::Queued) {
            $version->queueForIndexing();
            IndexFileVersion::dispatch($version->id);
        } else {
            $version->markAiSkipped($status);
        }

        return ApiResponse::success(
            new IndexStatusResource($version->refresh()->loadMissing('file', 'contentIndex')),
            status: Response::HTTP_ACCEPTED,
        );
    }

    /**
     * Remove the description, chunks, and vectors while preserving the backup.
     */
    public function destroy(Request $request, string $file): JsonResponse
    {
        $version = $this->latestVersion($request->user(), $file);

        $version->contentIndex()->delete();
        $version->clearAiFailure(false);
        $version->indexed_at = null;
        $version->transitionAiTo(AiIndexingStatus::NotRequested);

        return ApiResponse::success(
            ['message' => 'The AI index has been removed. The backup is unchanged.'],
            status: Response::HTTP_ACCEPTED,
        );
    }

    private function latestVersion(User $user, string $filePublicId): FileVersion
    {
        /** @var File $file */
        $file = $user->files()->where('public_id', $filePublicId)->firstOrFail();

        $version = $file->latestVersion;
        abort_if($version === null, Response::HTTP_NOT_FOUND);

        return $version->setRelation('file', $file)->loadMissing('contentIndex');
    }
}
