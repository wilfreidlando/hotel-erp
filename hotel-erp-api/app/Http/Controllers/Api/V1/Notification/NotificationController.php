<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Notification;

use App\Domain\Notification\Models\Notification;
use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sprint C1 — M41 Notification center.
 *
 * Persistent query API for the operator's notification log. The
 * real-time Reverb broadcast complements this; the persistent log is
 * the source of truth.
 */
final class NotificationController extends Controller
{
    /**
     * GET /notifications?status=unread|read|all&page=&per_page=
     * Cursor-paginated. Filters by `read_at` (NULL = unread).
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $status = (string) $request->query('status', 'all');
        $perPage = (int) $request->query('per_page', 50);
        $perPage = max(1, min($perPage, 200));

        $query = Notification::query()
            ->where('user_id', $userId)
            ->when($status === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->when($status === 'read', fn ($q) => $q->whereNotNull('read_at'))
            ->orderByDesc('created_at');

        return NotificationResource::collection($query->cursorPaginate($perPage))->response();
    }

    /**
     * GET /notifications/unread-count — fast badge counter (the
     * back-office topbar polls this every 5 s).
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $count = Notification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->count();
        return response()->json(['data' => ['count' => $count]]);
    }

    /**
     * POST /notifications/{id}/read — mark one as read.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $notification = Notification::query()
            ->where('id', $id)
            ->where('user_id', $userId)
            ->firstOrFail();
        $notification->markAsRead();
        return (new NotificationResource($notification->refresh()))->response();
    }

    /**
     * POST /notifications/read-all — mark every notification for the
     * current user as read in one go. Returns the count of affected
     * rows.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $userId = (string) $request->user()?->getAuthIdentifier();
        $count = Notification::query()
            ->where('user_id', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
        return response()->json(['data' => ['count' => (int) $count]]);
    }
}