<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminNotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:admin,super_admin']);
    }

    /**
     * GET /api/admin/notifications
     * Personal inbox for admin / super_admin.
     * Super admin may pass scope=system to browse all notifications.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = min((int) $request->get('per_page', 20), 100);
        $scope = $request->get('scope', 'mine');

        if ($scope === 'system' && $user->role === 'super_admin') {
            $query = Notification::query()->latest();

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
                'scope' => 'system',
                'data' => NotificationResource::collection($notifications),
                'unread_count' => Notification::whereNull('read_at')->count(),
                'meta' => [
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                    'per_page' => $notifications->perPage(),
                    'total' => $notifications->total(),
                ],
            ]);
        }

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
            'scope' => 'mine',
            'data' => NotificationResource::collection($notifications),
            'unread_count' => $user->notifications()->unread()->count(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    /**
     * GET /api/admin/notifications/unread-count
     */
    public function unreadCount()
    {
        $user = Auth::user();

        return response()->json([
            'success' => true,
            'count' => $user->notifications()->unread()->count(),
            'mine' => $user->notifications()->unread()->count(),
            'system' => $user->role === 'super_admin'
                ? Notification::whereNull('read_at')->count()
                : null,
        ]);
    }

    /**
     * POST /api/admin/notifications/{id}/read
     */
    public function markRead($id)
    {
        $user = Auth::user();

        $notification = $user->notifications()->where('id', $id)->first();

        // Super admin can mark any system notification as read
        if (!$notification && $user->role === 'super_admin') {
            $notification = Notification::find($id);
        }

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    /**
     * POST /api/admin/notifications/read-all
     */
    public function markAllRead(Request $request)
    {
        $user = Auth::user();
        $scope = $request->get('scope', 'mine');

        if ($scope === 'system' && $user->role === 'super_admin') {
            Notification::whereNull('read_at')->update(['read_at' => now()]);
        } else {
            $user->notifications()->unread()->update(['read_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }
}
