<?php

namespace App\Http\Controllers\Api\V1\Files;

use App\Exceptions\InvalidStateTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\FileVersionResource;
use App\Jobs\DeleteStoredFile;
use App\Models\File;
use App\Models\FileVersion;
use App\Models\User;
use App\Notifications\RestoreCompleted;
use App\Services\Files\FileStorageService;
use App\Services\Files\FileVersionService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileVersionController extends Controller
{
    public function __construct(
        private readonly FileStorageService $storage,
        private readonly FileVersionService $versions,
    ) {}

    public function index(Request $request, string $file): JsonResponse
    {
        $model = $this->resolveFile($request->user(), $file);

        $versions = $model->versions()->orderByDesc('version_number')->get()
            ->each(fn (FileVersion $version) => $version->setRelation('file', $model));

        return ApiResponse::success(FileVersionResource::collection($versions));
    }

    public function show(Request $request, string $file, string $version): JsonResponse
    {
        $model = $this->resolveFile($request->user(), $file);

        return ApiResponse::success(new FileVersionResource($this->resolveVersion($model, $version)));
    }

    public function download(Request $request, string $file, string $version): StreamedResponse
    {
        $model = $this->resolveFile($request->user(), $file);
        $target = $this->resolveVersion($model, $version);

        return $this->storage->download($target->storage_key, $target->original_name);
    }

    public function restore(Request $request, string $file, string $version): JsonResponse
    {
        $model = $this->resolveFile($request->user(), $file);
        $source = $this->resolveVersion($model, $version);

        $created = $this->versions->restoreVersion($model, $source);
        $request->user()->notify(new RestoreCompleted($created));

        return ApiResponse::success(new FileVersionResource($created), status: Response::HTTP_CREATED);
    }

    public function destroy(Request $request, string $file, string $version): JsonResponse
    {
        $model = $this->resolveFile($request->user(), $file);
        $target = $this->resolveVersion($model, $version);

        if ($target->id === $model->latest_version_id) {
            throw new InvalidStateTransitionException('The current version cannot be deleted.');
        }

        DeleteStoredFile::dispatch($target->disk, $target->storage_key);
        $target->delete();
        $model->recomputeVersionStats();

        return ApiResponse::success(
            ['message' => 'The version is being permanently deleted.'],
            status: Response::HTTP_ACCEPTED,
        );
    }

    private function resolveFile(User $user, string $publicId): File
    {
        return $user->files()->where('public_id', $publicId)->firstOrFail();
    }

    private function resolveVersion(File $file, string $publicId): FileVersion
    {
        return $file->versions()->where('public_id', $publicId)->firstOrFail()
            ->setRelation('file', $file);
    }
}
