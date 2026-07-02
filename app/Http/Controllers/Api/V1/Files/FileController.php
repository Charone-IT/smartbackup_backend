<?php

namespace App\Http\Controllers\Api\V1\Files;

use App\Enums\AiIndexingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Files\UpdateFileRequest;
use App\Http\Resources\Api\V1\FileResource;
use App\Jobs\PurgeFile;
use App\Models\File;
use App\Models\User;
use App\Services\Files\FileStorageService;
use App\Support\ApiResponse;
use App\Support\RelativePath;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function __construct(private readonly FileStorageService $storage) {}

    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->files()->with('latestVersion');

        $this->applyFilters($query, $request);

        $perPage = min(100, max(1, (int) $request->input('page.size', 20)));
        $page = max(1, (int) $request->input('page.number', 1));

        $files = $query->latest()->paginate($perPage, ['*'], 'page[number]', $page);

        return ApiResponse::success(
            FileResource::collection($files->items()),
            meta: ['pagination' => [
                'total' => $files->total(),
                'per_page' => $files->perPage(),
                'current_page' => $files->currentPage(),
                'last_page' => $files->lastPage(),
            ]],
        );
    }

    public function show(Request $request, string $file): JsonResponse
    {
        $model = $this->resolve($request->user(), $file, withTrashed: true)->loadMissing('latestVersion');

        return ApiResponse::success(new FileResource($model));
    }

    public function update(UpdateFileRequest $request, string $file): JsonResponse
    {
        $model = $this->resolve($request->user(), $file);

        if ($request->has('name')) {
            $model->rename($request->validated('name'));
        }

        if ($request->has('relative_path')) {
            try {
                $model->moveTo(RelativePath::normalize($request->validated('relative_path')));
            } catch (InvalidArgumentException $e) {
                throw ValidationException::withMessages(['relative_path' => [$e->getMessage()]]);
            }
        }

        return ApiResponse::success(new FileResource($model->loadMissing('latestVersion')));
    }

    public function destroy(Request $request, string $file): Response
    {
        $this->resolve($request->user(), $file)->moveToTrash();

        return response()->noContent();
    }

    public function restore(Request $request, string $file): JsonResponse
    {
        $model = $this->resolve($request->user(), $file, withTrashed: true);
        $model->restoreFromTrash();

        return ApiResponse::success(new FileResource($model->loadMissing('latestVersion')));
    }

    public function purge(Request $request, string $file): JsonResponse
    {
        $model = $this->resolve($request->user(), $file, withTrashed: true);

        $model->moveToTrash();
        PurgeFile::dispatch($model->id);

        return ApiResponse::success(
            ['message' => 'The file and all of its versions are being permanently deleted.'],
            status: Response::HTTP_ACCEPTED,
        );
    }

    public function download(Request $request, string $file): StreamedResponse
    {
        $model = $this->resolve($request->user(), $file)->loadMissing('latestVersion');
        $version = $model->latestVersion;

        abort_if($version === null, Response::HTTP_NOT_FOUND);

        return $this->storage->download($version->storage_key, $version->original_name);
    }

    /**
     * @param  Builder<File>  $query
     */
    private function applyFilters(Builder $query, Request $request): void
    {
        if ($request->boolean('filter.trash')) {
            $query->onlyTrashed();
        }

        if ($category = $request->input('filter.category')) {
            $query->where('category', $category);
        }

        if ($aiStatus = $request->input('filter.ai_status')) {
            $query->whereHas('latestVersion', fn (Builder $q) => $q->where('ai_status', $aiStatus));
        }

        if ($status = $request->input('filter.status')) {
            $statuses = $this->statusGroup($status);
            $query->whereHas('latestVersion', fn (Builder $q) => $q->whereIn('ai_status', $statuses));
        }

        if ($prefix = $request->input('filter.path_prefix')) {
            $query->where('relative_path', 'like', $prefix.'%');
        }

        if ($modifiedAfter = $request->input('filter.modified_after')) {
            $query->where('updated_at', '>=', $modifiedAfter);
        }

        if ($term = $request->input('query')) {
            $query->where(fn (Builder $q) => $q
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('relative_path', 'like', '%'.$term.'%'));
        }
    }

    /**
     * Map a friendly status filter to the underlying AI statuses.
     *
     * @return list<string>
     */
    private function statusGroup(string $status): array
    {
        return match ($status) {
            'protected' => [AiIndexingStatus::Indexed->value],
            'pending' => [
                AiIndexingStatus::Queued->value,
                AiIndexingStatus::Extracting->value,
                AiIndexingStatus::Describing->value,
                AiIndexingStatus::Embedding->value,
            ],
            'failed' => [AiIndexingStatus::Failed->value],
            'not_indexed' => [
                AiIndexingStatus::NotRequested->value,
                AiIndexingStatus::SkippedType->value,
                AiIndexingStatus::SkippedSize->value,
                AiIndexingStatus::NotConsented->value,
            ],
            default => [$status],
        };
    }

    private function resolve(User $user, string $publicId, bool $withTrashed = false): File
    {
        $query = $user->files();

        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->where('public_id', $publicId)->firstOrFail();
    }
}
