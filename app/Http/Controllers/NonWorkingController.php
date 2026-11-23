<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Content;
use App\Models\Event;
use App\Models\Document;
use App\Models\FranchiseApplyRequest;



class NonWorkingController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:non_working']);
    }

    /**
     * Dashboard for Non-Working Users
     */
public function dashboard()
{
    $user = Auth::user();

    // Content Statistics
    $contentCount = Content::where('status', 'approved')->count();

    // Content by type for chart
    $contentByType = Content::where('status', 'approved')
        ->selectRaw('type, COUNT(*) as count')
        ->groupBy('type')
        ->get()
        ->pluck('count', 'type')
        ->toArray();

    // Content by category for chart
    $contentByCategory = Content::where('status', 'approved')
        ->whereNotNull('category')
        ->selectRaw('category, COUNT(*) as count')
        ->groupBy('category')
        ->orderByDesc('count')
        ->limit(5)
        ->get()
        ->pluck('count', 'category')
        ->toArray();

    // Event Statistics
    $upcomingEvents = Event::visible()
        ->whereDate('event_date', '>=', now()->toDateString())
        ->count();

    $pastEvents = Event::visible()
        ->whereDate('event_date', '<', now()->toDateString())
        ->count();

    // Next event date
    $nextEvent = Event::visible()
        ->whereDate('event_date', '>=', now()->toDateString())
        ->orderBy('event_date', 'asc')
        ->first();
    $nextEventDate = $nextEvent ? $nextEvent->event_date->format('M d, Y') : 'No events';

    // Monthly event distribution for chart
    $monthlyEvents = Event::visible()
        ->whereYear('event_date', now()->year)
        ->selectRaw('MONTH(event_date) as month, COUNT(*) as count')
        ->groupBy('month')
        ->orderBy('month')
        ->get();

    // Recent approved content with creator
    $recentContent = Content::with(['creator.profile'])
        ->where('status', 'approved')
        ->latest()
        ->take(5)
        ->get();

    // Upcoming events with creator
    $upcomingEventsList = Event::visible()->with(['creator.profile'])
        ->whereDate('event_date', '>=', now()->toDateString())
        ->orderBy('event_date')
        ->take(5)
        ->get();

    // Notification Statistics
    $notificationCount = $user->notifications()->count();
    $unreadNotifications = $user->unreadNotifications()->count();

    // Recent notifications
    $recentNotifications = $user->notifications()
        ->latest()
        ->take(3)
        ->get();

    // Document Statistics
    $memberDocumentQuery = Document::query()
        ->where('is_published', true)
        ->where(function ($q) {
            foreach (\App\Models\User::memberDocumentRoles() as $role) {
                $q->orWhere('viewable_by', 'LIKE', '%"'.$role.'"%');
            }
        });

    $documentCount = (clone $memberDocumentQuery)->count();

    // Recent documents
    $recentDocuments = (clone $memberDocumentQuery)
        ->latest()
        ->take(3)
        ->get();

    // Weekly activity data
    $weeklyActivity = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = now()->subDays($i)->format('Y-m-d');
        $contentPublished = Content::where('status', 'approved')
            ->whereDate('created_at', $date)
            ->count();
        $eventsScheduled = Event::visible()
            ->whereDate('event_date', $date)
            ->count();

        $weeklyActivity[] = [
            'date' => now()->subDays($i)->format('D'),
            'content' => $contentPublished,
            'events' => $eventsScheduled,
        ];
    }

    // Popular content (most viewed)
    $popularContent = Content::with(['creator.profile'])
        ->where('status', 'approved')
        ->orderByDesc('view_count')
        ->take(3)
        ->get();

    return view('nonWorking.dashboard', compact(
        'user',
        'contentCount',
        'contentByType',
        'contentByCategory',
        'upcomingEvents',
        'pastEvents',
        'nextEventDate',
        'monthlyEvents',
        'recentContent',
        'upcomingEventsList',
        'notificationCount',
        'unreadNotifications',
        'recentNotifications',
        'documentCount',
        'recentDocuments',
        'weeklyActivity',
        'popularContent'
    ));
}

/**
 * Top-nav browse feed (content, events, documents).
 */
public function feed()
{
    $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'non_working';
    $feed = \App\Support\BrowseFeed::build(\App\Models\User::memberDocumentRoles(), 20, 40, $viewerRole);

    $stats = [
        'contents' => Content::where('status', 'approved')->count(),
        'events' => Event::visible()->whereNull('cancelled_at')->count(),
        'documents' => Document::where('is_published', true)->count(),
    ];

    $browseNav = [
        'brand' => 'SmartSpend',
        'feed' => route('nonWorking.feed'),
        'dashboard' => route('nonWorking.dashboard'),
        'links' => [
            ['label' => 'Feed', 'url' => route('nonWorking.feed'), 'active' => true],
            ['label' => 'Content', 'url' => route('nonWorking.content.index'), 'active' => false],
            ['label' => 'Events', 'url' => route('nonWorking.events.index'), 'active' => false],
            ['label' => 'Docs', 'url' => route('nonWorking.documents.public.index'), 'active' => false],
        ],
    ];

    return view('nonWorking.feed', compact('feed', 'stats', 'browseNav'));
}

    /**
     * View Approved Content
     */
    public function contentIndex(Request $request)
    {
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'non_working';
        $query = Content::with(['creator.profile'])
            ->withCount(['likes', 'comments'])
            ->where('status', 'approved')
            ->viewableBy($viewerRole);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter by type
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Filter by category
        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        // Sort options
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'title_asc':
                $query->orderBy('title', 'asc');
                break;
            case 'title_desc':
                $query->orderBy('title', 'desc');
                break;
            default: // 'latest'
                $query->orderBy('created_at', 'desc');
        }

        $contents = $query->paginate(12)->withQueryString();

        // Get unique categories for filter
        $categories = Content::where('status', 'approved')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        // Get content types for filter
        $types = [
            'text' => 'Text Content',
            'image' => 'Image',
            'video' => 'Video',
            'pdf' => 'PDF Document'
        ];

        return view('nonWorking.content.index', compact('contents', 'categories', 'types'));
    }

    /**
     * View Single Content
     */
    public function showContent(Content $content)
    {
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'non_working';

        // Ensure only approved content can be viewed
        if ($content->status !== 'approved' || ! $content->isViewableBy($viewerRole)) {
            abort(403, 'This content is not available.');
        }

        $content->load(['creator.profile', 'comments.user']);
        $content->loadCount(['likes', 'comments']);

        // Increment view count
        $content->increment('view_count');

        // Get related content (same category or type)
        $relatedContent = Content::with(['creator.profile'])
            ->where('status', 'approved')
            ->viewableBy($viewerRole)
            ->where('id', '!=', $content->id)
            ->where(function($query) use ($content) {
                $query->where('category', $content->category)
                      ->orWhere('type', $content->type);
            })
            ->latest()
            ->take(3)
            ->get();

        return view('nonWorking.content.show', compact('content', 'relatedContent'));
    }

    /**
     * View Events (Upcoming and Past)
     */
    public function eventsIndex(Request $request)
    {
        $query = Event::visible()->with(['creator.profile']);

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $status = $request->get('status', $request->get('event_status'));
        if ($status === 'upcoming') {
            $query->where('event_date', '>=', now());
        } elseif ($status === 'past') {
            $query->where('event_date', '<', now());
        }

        // Sort options
        $sort = $request->get('sort', 'upcoming');
        switch ($sort) {
            case 'latest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'event_date_asc':
                $query->orderBy('event_date', 'asc');
                break;
            case 'event_date_desc':
                $query->orderBy('event_date', 'desc');
                break;
            default: // 'upcoming'
                $query->orderBy('event_date', 'asc');
        }

        $events = $query->paginate(12)->withQueryString();

        // Get statistics
        $upcomingCount = Event::visible()
            ->whereDate('event_date', '>=', now()->toDateString())
            ->count();
        $pastCount = Event::visible()
            ->whereDate('event_date', '<', now()->toDateString())
            ->count();

        return view('nonWorking.events.index', compact('events', 'upcomingCount', 'pastCount'));
    }

    /**
     * View Single Event
     */
    public function showEvent(Event $event)
    {
        // Ensure only approved events can be viewed
        if (! $event->isVisible()) {
            abort(403, 'This event is not available.');
        }

        $event->load(['creator.profile']);

        // Get related events
        $relatedEvents = Event::visible()->with(['creator.profile'])
            ->where('id', '!=', $event->id)
            ->whereMonth('event_date', $event->event_date->month)
            ->whereYear('event_date', $event->event_date->year)
            ->orderBy('event_date')
            ->take(3)
            ->get();

        $user = Auth::user();
        $paidRegistration = null;
        if ($user) {
            $paidRegistration = \App\Models\EventRegistration::where('event_id', $event->id)
                ->where(function ($q) use ($user) {
                    $q->where('user_id', $user->id)
                        ->orWhere('email', strtolower((string) $user->email));
                })
                ->latest()
                ->first();
        }

        $applyRequest = null;
        $franchiseRequestRoute = null;
        $franchiseStatusRoute = null;
        $franchiseApplyRoute = null;
        if ($user && $event->isForApplicants()) {
            $applyRequest = FranchiseApplyRequest::where('user_id', $user->id)
                ->where('event_id', $event->id)
                ->first();
            $franchiseRequestRoute = 'nonWorking.franchise.request';
            $franchiseStatusRoute = 'nonWorking.franchise.status';
            $franchiseApplyRoute = 'nonWorking.franchise.apply';
        }

        return view('nonWorking.events.show', compact(
            'event',
            'relatedEvents',
            'paidRegistration',
            'applyRequest',
            'franchiseRequestRoute',
            'franchiseStatusRoute',
            'franchiseApplyRoute'
        ));
    }

    /**
     * User Profile
     */
    public function profile()
    {
        $user = Auth::user();
        return view('nonWorking.profile', compact('user'));
    }

    /**
     * Update Profile
     */
    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        // Handle profile picture upload (accept either field name)
        $imageFile = $request->file('profile_image') ?: $request->file('profile_picture');
        if ($imageFile) {
            if ($user->profile_image) {
                \Storage::disk('public')->delete($user->profile_image);
            }

            $user->profile_image = $imageFile->store('profile_images', 'public');
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? $user->phone;
        if (array_key_exists('address', $validated) && \Illuminate\Support\Facades\Schema::hasColumn('users', 'address')) {
            $user->address = $validated['address'];
        }
        $user->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * View Notifications
     */
  /**
 * View Notifications
 */
public function notifications(Request $request)
{
    $user = Auth::user();

    // Base query
    $query = $user->notifications();

    // Apply filters
    if ($request->has('filter')) {
        if ($request->filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->filter === 'read') {
            $query->whereNotNull('read_at');
        }
    }

    // Filter by type
    if ($request->has('type') && $request->type !== 'all') {
        $query->where('type', $request->type);
    }

    // Filter by date
    if ($request->has('date')) {
        if ($request->date === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($request->date === 'this_week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($request->date === 'this_month') {
            $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        }
    }

    // Search
    if ($request->has('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('type', 'like', "%{$search}%")
              ->orWhere('data', 'like', "%{$search}%");
        });
    }

    // Sort
    $sort = $request->get('sort', 'latest');
    switch ($sort) {
        case 'oldest':
            $query->orderBy('created_at', 'asc');
            break;
        case 'unread_first':
            $query->orderByRaw('read_at IS NULL DESC')->orderBy('created_at', 'desc');
            break;
        default: // 'latest'
            $query->orderBy('created_at', 'desc');
    }

    $notifications = $query->paginate(20);

    // Statistics
    $stats = [
        'total' => $user->notifications()->count(),
        'unread' => $user->notifications()->whereNull('read_at')->count(),
        'read' => $user->notifications()->whereNotNull('read_at')->count(),
        'today' => $user->notifications()->whereDate('created_at', today())->count(),
        'this_week' => $user->notifications()->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
        'this_month' => $user->notifications()->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
    ];

    // Get notification types with counts
    $types = $user->notifications()
        ->reorder()
        ->select('type')
        ->selectRaw('COUNT(*) as count')
        ->groupBy('type')
        ->get()
        ->pluck('count', 'type')
        ->toArray();

    // Define icons for notification types
    $typeIcons = [
        'content_approved' => 'check-circle',
        'content_rejected' => 'times-circle',
        'content_pending' => 'clock',
        'user_account_created' => 'user-plus',
        'user_account_updated' => 'user-edit',
        'user_account_deleted' => 'user-minus',
        'event_created' => 'calendar-plus',
        'event_updated' => 'calendar-edit',
        'event_deleted' => 'calendar-minus',
        'event_cancelled' => 'calendar-times',
        'franchise_application_submitted' => 'store',
        'franchise_application_approved' => 'check-circle',
        'franchise_application_rejected' => 'times-circle',
        'franchise_application_under_review' => 'clock',
        'document_uploaded' => 'file-upload',
        'document_updated' => 'file-edit',
        'document_deleted' => 'file-minus',
        'announcement_published' => 'bullhorn',
        'announcement_updated' => 'bullhorn',
        'faq_published' => 'question-circle',
        'faq_updated' => 'question-circle',
        'system_notification' => 'cog',
        'admin_notification' => 'user-shield',
        'user_activated' => 'user-check',
        'user_deactivated' => 'user-slash',
    ];

    // Define colors for notification types
    $typeColors = [
        'content_approved' => 'success',
        'content_rejected' => 'danger',
        'content_pending' => 'warning',
        'user_account_created' => 'info',
        'user_account_updated' => 'primary',
        'user_account_deleted' => 'danger',
        'event_created' => 'primary',
        'event_updated' => 'warning',
        'event_deleted' => 'danger',
        'event_cancelled' => 'danger',
        'franchise_application_submitted' => 'info',
        'franchise_application_approved' => 'success',
        'franchise_application_rejected' => 'danger',
        'franchise_application_under_review' => 'warning',
        'document_uploaded' => 'primary',
        'document_updated' => 'warning',
        'document_deleted' => 'danger',
        'announcement_published' => 'info',
        'announcement_updated' => 'warning',
        'faq_published' => 'success',
        'faq_updated' => 'primary',
        'system_notification' => 'secondary',
        'admin_notification' => 'dark',
        'user_activated' => 'success',
        'user_deactivated' => 'danger',
    ];

    // Get unread count for the badge
    $unreadCount = $stats['unread'];

    return view('nonWorking.notifications.index', compact(
        'notifications',
        'stats',
        'types',
        'typeIcons',
        'typeColors',
        'unreadCount'
    ));
}

    /**
     * Mark Notification as Read
     */
    public function markNotificationAsRead($id)
    {
        $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark All Notifications as Read
     */
    public function markAllNotificationsAsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Change Password
     */
    public function changePassword()
    {
        return view('nonWorking.change-password');
    }

    /**
     * Update Password
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|confirmed|min:8',
        ]);

        Auth::user()->update([
            'password' => bcrypt($validated['password']),
        ]);

        return back()->with('success', 'Password updated successfully.');
    }
    public function getUnreadCount()
{
    $count = Auth::user()->unreadNotifications()->count();


    return response()->json(['count' => $count]);
}

/**
 * Check for new notifications
 */
public function checkNewNotifications(Request $request)
{
    $lastCheck = $request->session()->get('last_notification_check', now()->subMinutes(5));
    $hasNew = Auth::user()->notifications()
        ->where('created_at', '>', $lastCheck)
        ->exists();

    $request->session()->put('last_notification_check', now());

    return response()->json(['hasNew' => $hasNew]);
}

/**
 * Delete a single notification
 */
public function deleteNotification($id)
{
    $notification = Auth::user()->notifications()->where('id', $id)->firstOrFail();
    $notification->delete();

    if (request()->wantsJson()) {
        return response()->json(['success' => true]);
    }

    return back()->with('success', 'Notification deleted successfully.');
}

/**
 * Clear all notifications
 */
public function clearAllNotifications()
{
    Auth::user()->notifications()->delete();

    if (request()->wantsJson()) {
        return response()->json(['success' => true]);
    }

    return back()->with('success', 'All notifications cleared.');
}
}
