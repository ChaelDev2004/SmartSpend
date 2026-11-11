<?php

namespace App\Http\Controllers\Api\Secretary;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SecretaryNotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:secretary']);
    }

    /**
     * GET /api/secretary/notifications?filter=unread|read&per_page=20
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $perPage = min((int) $request->get('per_page', 20), 100);

        $query = $user->notifications()->latest();

        if ($request->get('filter') === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->get('filter') === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $notifications = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => NotificationResource::collection($notifications),
            'unread_count' => $user->unreadNotificationsCount(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    /**
     * GET /api/secretary/notifications/recent
     */
    public function recent(): JsonResponse
    {
        $notifications = Auth::user()->notifications()
            ->limit(8)
            ->get();

        return response()->json([
            'success' => true,
            'data' => NotificationResource::collection($notifications),
            'unread_count' => Auth::user()->unreadNotificationsCount(),
        ]);
    }

    /**
     * GET /api/secretary/notifications/unread-count
     */
    public function unreadCount(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'count' => Auth::user()->unreadNotificationsCount(),
        ]);
    }

    /**
     * POST /api/secretary/notifications/{id}/read
     */
    public function markRead($id): JsonResponse
    {
        $notification = Auth::user()->notifications()->where('id', $id)->first();

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
            'action_url' => data_get($notification->data, 'action_url')
                ?? data_get($notification->data, 'link'),
        ]);
    }

    /**
     * POST /api/secretary/notifications/mark-all-read
     */
    public function markAllRead(): JsonResponse
    {
        Auth::user()->markAllNotificationsAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }

    /**
     * DELETE /api/secretary/notifications/{id}
     */
    public function destroy($id): JsonResponse
    {
        $deleted = Auth::user()->notifications()->where('id', $id)->delete();

        if (! $deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted.',
        ]);
    }

    /**
     * DELETE /api/secretary/notifications
     */
    public function clearAll(): JsonResponse
    {
        Auth::user()->clearAllNotifications();

        return response()->json([
            'success' => true,
            'message' => 'All notifications cleared.',
        ]);
    }
}
