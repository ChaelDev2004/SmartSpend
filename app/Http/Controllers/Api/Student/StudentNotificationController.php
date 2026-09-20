<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class StudentNotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:cbma_student']);
    }

    // ─── GET /api/student/notifications ──────────────────────────────────────
    /**
     * Return paginated notifications for the authenticated student.
     * The data JSON string is decoded so Flutter receives a real Map,
     * not a raw string — this prevents the _Notif.fromJson fallback
     * from needing to re-parse JSON on the client side.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = Auth::id();
        $perPage = (int) $request->get('per_page', 20);

        $notifications = Notification::where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $items = $notifications->map(function ($n) {
            return [
                'id'         => $n->id,
                'type'       => $n->type,
                'data'       => is_string($n->data) ? json_decode($n->data, true) : $n->data,
                'read_at'    => $n->read_at?->toISOString(),
                'created_at' => $n->created_at->toISOString(),
                'updated_at' => $n->updated_at->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'notifications' => $items,
                'unread_count'  => Notification::where('notifiable_type', 'App\\Models\\User')
                    ->where('notifiable_id', $userId)
                    ->whereNull('read_at')
                    ->count(),
            ],
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page'    => $notifications->lastPage(),
                'per_page'     => $notifications->perPage(),
                'total'        => $notifications->total(),
            ],
        ]);
    }

    // ─── GET /api/student/notifications/unread-count ──────────────────────────
    /**
     * Return only the unread notification count.
     * Lightweight — used for badge polling without fetching full list.
     */
    public function unreadCount(): JsonResponse
    {
        $count = Notification::where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'success' => true,
            'data'    => ['count' => $count],
        ]);
    }

    // ─── POST /api/student/notifications/{id}/read ────────────────────────────
    /**
     * Mark a single notification as read.
     * Returns 404 if the notification doesn't belong to the user.
     */
    public function markRead(string $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->first();

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found',
            ], 404);
        }

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
            'data'    => [
                'id'      => $notification->id,
                'read_at' => $notification->read_at->toISOString(),
            ],
        ]);
    }

    // ─── POST /api/student/notifications/read-all ─────────────────────────────
    /**
     * Mark every unread notification for this user as read in one query.
     */
    public function markAllRead(): JsonResponse
    {
        $updated = Notification::where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "$updated notification(s) marked as read",
            'data'    => ['updated_count' => $updated],
        ]);
    }

    // ─── DELETE /api/student/notifications/{id} ───────────────────────────────
    /**
     * Delete a single notification (optional — register route if needed).
     */
    public function destroy(string $id): JsonResponse
    {
        $notification = Notification::where('id', $id)
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->first();

        if (! $notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notification not found',
            ], 404);
        }

        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted',
        ]);
    }

    // ─── DELETE /api/student/notifications ───────────────────────────────────
    /**
     * Clear all notifications for this user (optional — register route if needed).
     */
    public function destroyAll(): JsonResponse
    {
        $deleted = Notification::where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->delete();

        return response()->json([
            'success' => true,
            'message' => "$deleted notification(s) deleted",
            'data'    => ['deleted_count' => $deleted],
        ]);
    }
}
