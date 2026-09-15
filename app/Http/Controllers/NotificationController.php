<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Display all notifications for the authenticated user
     */
    public function index()
    {
        $user = Auth::user();

        $totalNotifications = $user->notifications()->count();
        $unreadNotifications = $user->notifications()->unread()->count();

        $recentNotifications = $user->notifications()
            ->limit(50)
            ->get()
            ->map(function ($notification) {
                $data = $notification->data ?? [];
                $notification->title = $data['title'] ?? 'Notification';
                $notification->message = $data['message'] ?? '';
                $notification->icon = $data['icon'] ?? 'bell';
                $notification->color = $data['color'] ?? 'info';
                $notification->action_url = $data['action_url'] ?? $data['link'] ?? '#';
                $notification->created_at_diff = $notification->created_at->diffForHumans();
                return $notification;
            });

        return view('instructor.notifications.settings', compact(
            'totalNotifications',
            'unreadNotifications',
            'recentNotifications'
        ));
    }

    /**
     * Mark a specific notification as read
     */
    public function markRead($id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all notifications as read
     */
    public function markAllRead()
    {
        Auth::user()->markAllNotificationsAsRead();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Get unread count for AJAX requests
     */
    public function unreadCount()
    {
        return response()->json([
            'count' => Auth::user()->unreadNotificationsCount(),
        ]);
    }

    /**
     * Get recent notifications for dropdown/header
     */
    public function recent()
    {
        $notifications = Auth::user()->notifications()
            ->limit(5)
            ->get()
            ->map(function ($notification) {
                $data = $notification->data ?? [];

                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $data['title'] ?? 'Notification',
                    'message' => $data['message'] ?? '',
                    'icon' => $data['icon'] ?? 'bell',
                    'color' => $data['color'] ?? 'default',
                    'action_url' => $data['action_url'] ?? $data['link'] ?? '#',
                    'created_at_diff' => $notification->created_at->diffForHumans(),
                    'is_unread' => $notification->isUnread(),
                ];
            });

        return response()->json($notifications);
    }

    /**
     * Delete a notification
     */
    public function destroy($id)
    {
        Auth::user()->notifications()->where('id', $id)->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification deleted.');
    }

    /**
     * Clear all notifications
     */
    public function clearAll()
    {
        Auth::user()->clearAllNotifications();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications cleared.');
    }
}
