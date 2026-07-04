<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UpdateNotificationRequest;
use App\Http\Resources\Api\V1\NotificationResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Symfony\Component\HttpFoundation\Response;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->notifications();

        if ($request->boolean('filter.unread')) {
            $query->whereNull('read_at');
        }

        $perPage = min(100, max(1, (int) $request->input('page.size', 20)));
        $page = max(1, (int) $request->input('page.number', 1));

        $notifications = $query->paginate($perPage, ['*'], 'page[number]', $page);

        return ApiResponse::success(
            NotificationResource::collection($notifications->items()),
            meta: [
                'unread_count' => $request->user()->unreadNotifications()->count(),
                'pagination' => [
                    'total' => $notifications->total(),
                    'per_page' => $notifications->perPage(),
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                ],
            ],
        );
    }

    public function update(UpdateNotificationRequest $request, string $notification): JsonResponse
    {
        $model = $this->resolve($request, $notification);

        $request->boolean('read') ? $model->markAsRead() : $model->markAsUnread();

        return ApiResponse::success(new NotificationResource($model->refresh()));
    }

    public function markAllRead(Request $request): Response
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->noContent();
    }

    public function destroy(Request $request, string $notification): Response
    {
        $this->resolve($request, $notification)->delete();

        return response()->noContent();
    }

    private function resolve(Request $request, string $id): DatabaseNotification
    {
        return $request->user()->notifications()->whereKey($id)->firstOrFail();
    }
}
