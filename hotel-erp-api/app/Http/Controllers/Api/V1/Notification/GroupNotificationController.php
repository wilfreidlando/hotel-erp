<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Notification;

use App\Domain\Notification\Models\GroupNotification;
use App\Http\Controllers\Controller;
use App\Http\Resources\GroupNotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SA-É2 (SA-11) — ADR-0035. Pendant groupe de
 * {@see \App\Http\Controllers\Api\V1\Notification\NotificationController} :
 * même contrat, canal `group_notifications` distinct.
 */
final class GroupNotificationController extends Controller
{
    /**
     * GET /group/notifications?status=unread|read|all&page=&per_page=
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $status = (string) $request->query('status', 'all');
        $perPage = (int) $request->query('per_page', 50);
        $perPage = max(1, min($perPage, 200));

        $query = GroupNotification::query()
            ->where('user_id', $userId)
            ->when($status === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($status === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->orderByDesc('created_at');

        return GroupNotificationResource::collection($query->cursorPaginate($perPage))->response();
    }

    /**
     * GET /group/notifications/unread-count
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $count = GroupNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
        return response()->json(['data' => ['count' => $count]]);
    }

    /**
     * POST /group/notifications/{id}/read
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $notification = GroupNotification::query()
            ->where('id', $id)
            ->where('user_id', $userId)
            ->firstOrFail();
        $notification->markAsRead();
        return (new GroupNotificationResource($notification->refresh()))->response();
    }

    /**
     * POST /group/notifications/read-all
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $count = GroupNotification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        return response()->json(['data' => ['count' => (int) $count]]);
    }
}
