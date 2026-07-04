<?php

namespace App\Http\Controllers\Api\V1\Backup;

use App\Enums\BackupSessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Backup\CreateBackupSessionRequest;
use App\Http\Resources\Api\V1\BackupSessionResource;
use App\Models\BackupSession;
use App\Notifications\BackupCompleted;
use App\Notifications\BackupFailed;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BackupSessionController extends Controller
{
    /**
     * Open a session. Idempotent on (user, client_session_id): a repeat returns
     * the original session instead of creating a duplicate.
     */
    public function store(CreateBackupSessionRequest $request): JsonResponse
    {
        $session = $request->user()->backupSessions()->firstOrNew([
            'client_session_id' => $request->validated('client_session_id'),
        ]);

        $created = ! $session->exists;

        if ($created) {
            $session->fill([
                'started_at' => $request->date('started_at') ?? now(),
                'files_discovered' => (int) $request->validated('files_discovered', 0),
            ]);
            $session->status = BackupSessionStatus::Open;
            $session->save();
        }

        return ApiResponse::success(
            new BackupSessionResource($session),
            status: $created ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    /**
     * Paginated session history for the current user, newest first.
     */
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->backupSessions()->latest();

        $status = BackupSessionStatus::tryFrom((string) $request->input('filter.status'));
        if ($status !== null) {
            $query->where('status', $status);
        }

        $perPage = min(100, max(1, (int) $request->input('page.size', 20)));
        $page = max(1, (int) $request->input('page.number', 1));

        $sessions = $query->paginate($perPage, ['*'], 'page[number]', $page);

        return ApiResponse::success(
            BackupSessionResource::collection($sessions->items()),
            meta: ['pagination' => [
                'total' => $sessions->total(),
                'per_page' => $sessions->perPage(),
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
            ]],
        );
    }

    public function show(Request $request, string $session): JsonResponse
    {
        return ApiResponse::success(new BackupSessionResource($this->resolve($request, $session)));
    }

    public function complete(Request $request, string $session): JsonResponse
    {
        $model = $this->resolve($request, $session);

        // Finalize as partial when some files failed, otherwise completed.
        if ($model->files_failed > 0) {
            $model->markPartial('Some files failed to upload.');
            $request->user()->notify(new BackupFailed($model));
        } else {
            $model->complete();
            $request->user()->notify(new BackupCompleted($model));
        }

        return ApiResponse::success(new BackupSessionResource($model), status: Response::HTTP_ACCEPTED);
    }

    public function cancel(Request $request, string $session): JsonResponse
    {
        $model = $this->resolve($request, $session);
        $model->cancel();

        return ApiResponse::success(new BackupSessionResource($model));
    }

    public function retry(Request $request, string $session): JsonResponse
    {
        $model = $this->resolve($request, $session);
        $model->reopenForRetry();

        return ApiResponse::success(new BackupSessionResource($model), status: Response::HTTP_ACCEPTED);
    }

    /**
     * Resolve a session scoped to the authenticated user so another user's
     * session is never reachable (returns 404 rather than 403).
     */
    private function resolve(Request $request, string $publicId): BackupSession
    {
        return $request->user()->backupSessions()->where('public_id', $publicId)->firstOrFail();
    }
}
