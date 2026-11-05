<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class SecretaryNotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:secretary']);
    }

    public function index()
    {
        $user = Auth::user();

        $notifications = $user->notifications()
            ->paginate(20);

        $unreadCount = $user->unreadNotificationsCount();

        return view('secretary.notifications.index', compact('notifications', 'unreadCount'));
    }

    public function markRead($id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->first();

        if ($notification) {
            $notification->markAsRead();
        }

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        $url = data_get($notification?->data, 'action_url')
            ?? data_get($notification?->data, 'link');

        if ($url) {
            return redirect()->to($url);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllRead()
    {
        Auth::user()->markAllNotificationsAsRead();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    public function destroy($id)
    {
        Auth::user()->notifications()->where('id', $id)->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification deleted.');
    }

    public function clearAll()
    {
        Auth::user()->clearAllNotifications();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications cleared.');
    }

    public function unreadCount()
    {
        return response()->json([
            'count' => Auth::user()->unreadNotificationsCount(),
        ]);
    }

    public function recent()
    {
        $notifications = Auth::user()->notifications()
            ->limit(8)
            ->get()
            ->map(function ($notification) {
                $data = $notification->data ?? [];

                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $data['title'] ?? 'Notification',
                    'message' => $data['message'] ?? '',
                    'icon' => $data['icon'] ?? 'bell',
                    'color' => $data['color'] ?? 'info',
                    'action_url' => route('secretary.notifications.read', $notification->id),
                    'created_at_diff' => $notification->created_at->diffForHumans(),
                    'is_unread' => $notification->isUnread(),
                ];
            });

        return response()->json($notifications);
    }
}
