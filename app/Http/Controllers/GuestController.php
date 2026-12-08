<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Document;
use App\Models\DocumentView;
use App\Models\Event;
use App\Models\FranchiseApplyRequest;
use App\Models\MemberModule;
use App\Models\Notification;
use App\Support\FilePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;

class GuestController extends Controller
{
    /**
     * GuestController constructor.
     * Guests should have limited access - no authentication required
     */
    public function __construct()
    {
        // Only apply auth check for actions that require it
        $this->middleware('auth')->only([
            'myDownloads',
            'myViews',
            'markNotificationRead',
            'markAllNotificationsRead',
            'clearAllNotifications',
            'eventsIndex',
            'showEvent',
            'modules',
            'showModule',
            'downloadModuleAttachment',
        ]);
    }

    /**
     * Get guest role identifier
     */
    private function getGuestRole()
    {
        return 'guest';
    }

    /**
     * Check if guest can access document
     */
    private function canAccessDocument(Document $document)
    {
        $guestRole = $this->getGuestRole();

        // Check if document is published
        if (!$document->is_published) {
            return false;
        }

        // Check if document is expired
        if ($document->is_expired) {
            return false;
        }

        // Check if document requires login
        if ($document->requires_login) {
            return false;
        }

        // Check if guest role is in viewable_by list
        return $document->isViewableBy($guestRole);
    }

    /**
     * Check if guest can access content
     */
    private function canAccessContent(Content $content)
    {
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? $this->getGuestRole();

        // Check if content is published/approved
        if ($content->status !== 'approved') {
            return false;
        }

        // Check if content has expiry and is not expired (column may not exist yet)
        if (\Schema::hasColumn('contents', 'expires_at')
            && $content->expires_at
            && $content->expires_at->isPast()) {
            return false;
        }

        return $content->isViewableBy($viewerRole);
    }

    // ==================== DOCUMENT METHODS ====================

    /**
     * Display document library for guest users
     */
    public function documents(Request $request)
    {
        $guestRole = $this->getGuestRole();

        $query = Document::query()
            ->where('is_published', true)
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });

        // Filter documents viewable by guest role
        $query->where(function($q) use ($guestRole) {
            // Check for "all" in various formats
            $q->where(function($subQ) {
                $subQ->where('viewable_by', 'LIKE', '%"all"%')
                     ->orWhere('viewable_by', 'LIKE', '%all%')
                     ->orWhere('viewable_by', 'LIKE', '%\["all"%')
                     ->orWhere('viewable_by', 'LIKE', '%\"all\"%');
            });

            // Also check for guest role
            $q->orWhere(function($subQ) use ($guestRole) {
                $subQ->where('viewable_by', 'LIKE', '%"' . $guestRole . '"%')
                     ->orWhere('viewable_by', 'LIKE', '%' . $guestRole . '%')
                     ->orWhere('viewable_by', 'LIKE', '%\"' . $guestRole . '\"%');
            });
        });

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        // Filter by file type
        if ($request->has('file_type') && $request->file_type !== 'all') {
            $query->where('file_type', $request->file_type);
        }

        // Sort options
        $sort = $request->get('sort', 'latest');
        $sortOptions = [
            'latest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'name_asc' => ['title', 'asc'],
            'name_desc' => ['title', 'desc'],
            'downloads' => ['download_count', 'desc'],
        ];

        if (isset($sortOptions[$sort])) {
            $query->orderBy($sortOptions[$sort][0], $sortOptions[$sort][1]);
        }

        // Featured documents
        if ($request->has('featured') && $request->featured === 'true') {
            $query->where('is_featured', true);
        }

        $documents = $query->paginate(12)->withQueryString();

        // Get categories with counts
        $categories = Document::distinct()
            ->whereNotNull('category')
            ->pluck('category')
            ->sort();

        $categoryCounts = [];
        foreach ($categories as $category) {
            $categoryCounts[$category] = Document::where('category', $category)
                ->where('is_published', true)
                ->where(function($q) use ($guestRole) {
                    $q->where('viewable_by', 'LIKE', '%"all"%')
                      ->orWhere('viewable_by', 'LIKE', '%all%')
                      ->orWhere('viewable_by', 'LIKE', '%"' . $guestRole . '"%');
                })
                ->count();
        }

        // File types
        $fileTypes = Document::distinct()
            ->whereNotNull('file_type')
            ->where('is_published', true)
            ->pluck('file_type')
            ->sort();

        // Featured documents for sidebar
        $featuredDocuments = Document::where('is_featured', true)
            ->where('is_published', true)
            ->where(function($q) use ($guestRole) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"' . $guestRole . '"%');
            })
            ->latest()
            ->take(5)
            ->get();

        // Statistics
        $stats = [
            'total_documents' => Document::where('is_published', true)->count(),
            'total_downloads' => Document::sum('download_count'),
            'total_views' => Document::sum('view_count'),
        ];

        return view('guest.documents.index', compact(
            'documents',
            'categories',
            'categoryCounts',
            'fileTypes',
            'featuredDocuments',
            'stats',
            'guestRole'
        ));
    }

    /**
     * Show single document for guest
     */
    public function showDocument(Document $document)
    {
        // Check if guest can view this document
        if (!$this->canAccessDocument($document)) {
            abort(403, 'You do not have permission to view this document. Please login or register for access.');
        }

        // Check if document is password protected
        if ($document->password && !session()->has('guest_document_access_' . $document->id)) {
            return redirect()->route('guest.documents.verify-password', $document)
                ->with('info', 'This document requires a password.');
        }

        // Increment view count and log view (with null for guest user)
        $document->increment('view_count');
        DocumentView::logView($document, null); // null for guest

        // Get related documents (same category)
        $relatedDocuments = Document::where('id', '!=', $document->id)
            ->where('is_published', true)
            ->where('category', $document->category)
            ->where(function($q) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"guest"%');
            })
            ->latest()
            ->take(4)
            ->get();

        return view('guest.documents.show', compact('document', 'relatedDocuments'));
    }

    /**
     * Download document as guest
     */
    public function downloadDocument(Document $document)
    {
        // Check if guest can access this document
        if (!$this->canAccessDocument($document)) {
            abort(403, 'You do not have permission to download this document. Please login or register for access.');
        }

        // Check if document is password protected
        if ($document->password && !session()->has('guest_document_access_' . $document->id)) {
            return redirect()->route('guest.documents.verify-password', $document)
                ->with('error', 'This document requires a password.');
        }

        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File not found.');
        }

        // Increment download count and log download (with null for guest)
        $document->increment('download_count');

        // Log download for guest
        \App\Models\DocumentDownload::create([
            'document_id' => $document->id,
            'user_id' => null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'downloaded_at' => now(),
        ]);

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    /**
     * View document in browser (for PDFs and images) as guest
     */
    public function viewDocument(Document $document)
    {
        // Check if guest can access this document
        if (!$this->canAccessDocument($document)) {
            abort(403, 'You do not have permission to view this document. Please login or register for access.');
        }

        // Check if document is password protected
        if ($document->password && !session()->has('guest_document_access_' . $document->id)) {
            return redirect()->route('guest.documents.verify-password', $document)
                ->with('error', 'This document requires a password.');
        }

        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File not found.');
        }

        $path = $document->file_path;
        $file = Storage::disk('public')->get($path);

        // Increment view count and log view
        $document->increment('view_count');
        DocumentView::logView($document, null);

        // Return appropriate response based on file type
        $contentTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'txt' => 'text/plain',
        ];

        if (isset($contentTypes[$document->file_type])) {
            return response($file, 200)
                ->header('Content-Type', $contentTypes[$document->file_type])
                ->header('Content-Disposition', 'inline; filename="' . $document->file_name . '"');
        }

        // For other file types, force download
        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    /**
     * Show password verification form for document
     */
    public function showPasswordForm(Document $document)
    {
        return view('guest.documents.verify-password', compact('document'));
    }

    /**
     * Verify password for password-protected document
     */
    public function verifyDocumentPassword(Request $request, Document $document)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        // Check if password is correct
        if (Hash::check($request->password, $document->password)) {
            // Store access in session for 2 hours
            session(['guest_document_access_' . $document->id => true]);
            session()->save();

            $intendedUrl = session()->pull('url.intended', route('guest.documents.show', $document));

            return redirect()->to($intendedUrl)
                ->with('success', 'Password verified. You can now access the document.');
        }

        return back()->with('error', 'Invalid password. Please try again.');
    }

    // ==================== CONTENT METHODS ====================

    /**
     * Display content library for guest users
     */
    public function contents(Request $request)
    {
        $query = Content::query()
            ->with(['creator.profile'])
            ->where('status', 'approved');

        // Only filter by expires_at when the column exists
        if (\Schema::hasColumn('contents', 'expires_at')) {
            $query->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
        }

        if (\Schema::hasColumn('contents', 'viewable_by')) {
            $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'guest';
            $query->viewableBy($viewerRole);
        }

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter by category
        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        // Filter by type
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Sort options
        $sort = $request->get('sort', 'latest');
        $sortOptions = [
            'latest' => ['created_at', 'desc'],
            'oldest' => ['created_at', 'asc'],
            'title_asc' => ['title', 'asc'],
            'title_desc' => ['title', 'desc'],
            'popular' => ['view_count', 'desc'],
        ];

        if (isset($sortOptions[$sort])) {
            $query->orderBy($sortOptions[$sort][0], $sortOptions[$sort][1]);
        }

        $contents = $query->paginate(12)->withQueryString();

        // Get categories
        $categories = Content::distinct()
            ->where('status', 'approved')
            ->whereNotNull('category')
            ->pluck('category')
            ->sort();

        // Get content types
        $contentTypes = Content::distinct()
            ->where('status', 'approved')
            ->pluck('type')
            ->sort();

        // Featured/Popular content
        $popularContents = Content::with(['creator.profile'])
            ->where('status', 'approved')
            ->orderBy('view_count', 'desc')
            ->take(5)
            ->get();

        return view('guest.contents.index', compact(
            'contents',
            'categories',
            'contentTypes',
            'popularContents'
        ));
    }

    /**
     * Show single content for guest
     */
    public function showContent(Content $content)
    {
        // Check if guest can view this content
        if (!$this->canAccessContent($content)) {
            abort(403, 'You do not have permission to view this content.');
        }

        $content->loadMissing(['creator.profile']);

        // Increment view count
        $content->increment('view_count');

        // Get related contents (same category)
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'guest';
        $relatedContents = Content::with(['creator.profile'])
            ->where('id', '!=', $content->id)
            ->where('status', 'approved')
            ->viewableBy($viewerRole)
            ->where('category', $content->category)
            ->latest()
            ->take(4)
            ->get();

        return view('guest.contents.show', compact('content', 'relatedContents'));
    }

    /**
     * Browse approved events (guest).
     */
    public function eventsIndex(Request $request)
    {
        $query = Event::visible()
            ->with(['creator.profile'])
            ->withCount(['likes', 'comments'])
            ->latest('event_date');

        if ($request->filled('filter')) {
            if ($request->filter === 'upcoming') {
                $query->where('event_date', '>=', now());
            } elseif ($request->filter === 'past') {
                $query->where('event_date', '<', now());
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $events = $query->paginate(12)->withQueryString();

        return view('guest.events.index', compact('events'));
    }

    /**
     * Show a single approved event (guest).
     */
    public function showEvent(Event $event)
    {
        if (! $event->isVisible()) {
            abort(404, 'This event is not available.');
        }

        $event->load(['creator.profile']);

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
            $franchiseRequestRoute = 'guest.franchise.request';
            $franchiseStatusRoute = 'guest.franchise.status';
            $franchiseApplyRoute = 'guest.franchise.apply';
        }

        return view('guest.events.show', compact(
            'event',
            'paidRegistration',
            'applyRequest',
            'franchiseRequestRoute',
            'franchiseStatusRoute',
            'franchiseApplyRoute'
        ));
    }

    /**
     * Download content file (if applicable)
     */
    public function downloadContent(Content $content)
    {
        // Check if guest can view this content
        if (!$this->canAccessContent($content)) {
            abort(403, 'You do not have permission to download this content.');
        }

        // Check if content has a file
        if (!$content->file_path || !Storage::disk('public')->exists($content->file_path)) {
            abort(404, 'File not found.');
        }

        // Increment download count if column exists
        if (\Schema::hasColumn('contents', 'download_count')) {
            $content->increment('download_count');
        }

        return Storage::disk('public')->download($content->file_path);
    }

    // ==================== NOTIFICATION METHODS ====================

    /**
     * Display public notifications (system-wide announcements)
     */
    public function notifications(Request $request)
    {
        // Get public/system notifications only
        // These should be notifications marked as 'public' or 'announcement'

        $query = DB::table('notifications')
            ->where('type', 'public')
            ->orWhere('type', 'announcement')
            ->orWhere('data', 'LIKE', '%"public"%')
            ->orWhere('data', 'LIKE', '%"all_users"%');

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('data', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $notifications = $query->orderBy('created_at', 'desc')
            ->paginate(20);

        // Decode JSON data for each notification
        $notifications->getCollection()->transform(function ($notification) {
            $data = json_decode($notification->data, true);
            $notification->title = $data['title'] ?? 'Announcement';
            $notification->message = $data['message'] ?? '';
            $notification->icon = $data['icon'] ?? 'bullhorn';
            $notification->color = $data['color'] ?? 'primary';
            $notification->action_url = $data['action_url'] ?? '#';
            $notification->created_at_diff = \Carbon\Carbon::parse($notification->created_at)->diffForHumans();
            return $notification;
        });

        // Get latest announcement
        $latestAnnouncement = DB::table('notifications')
            ->where('type', 'public')
            ->orWhere('type', 'announcement')
            ->orderBy('created_at', 'desc')
            ->first();

        if ($latestAnnouncement) {
            $data = json_decode($latestAnnouncement->data, true);
            $latestAnnouncement->title = $data['title'] ?? 'Announcement';
            $latestAnnouncement->message = $data['message'] ?? '';
        }

        return view('guest.notifications.index', compact('notifications', 'latestAnnouncement'));
    }

    /**
     * Show single notification for guest
     */
    public function showNotification($id)
    {
        $notification = DB::table('notifications')
            ->where('id', $id)
            ->where(function($q) {
                $q->where('type', 'public')
                  ->orWhere('type', 'announcement')
                  ->orWhere('data', 'LIKE', '%"public"%');
            })
            ->first();

        if (!$notification) {
            abort(404, 'Notification not found.');
        }

        $data = json_decode($notification->data, true);
        $notification->title = $data['title'] ?? 'Announcement';
        $notification->message = $data['message'] ?? '';
        $notification->icon = $data['icon'] ?? 'bullhorn';
        $notification->color = $data['color'] ?? 'primary';
        $notification->action_url = $data['action_url'] ?? '#';
        $notification->created_at_formatted = \Carbon\Carbon::parse($notification->created_at)->format('F j, Y g:i A');

        return view('guest.notifications.show', compact('notification'));
    }

    // ==================== AUTHENTICATED GUEST METHODS ====================
    // These methods require login but maintain guest perspective

    /**
     * Get user's downloaded documents (requires login)
     */
    public function myDownloads()
    {
        $downloads = \App\Models\DocumentDownload::where('user_id', Auth::id())
            ->with('document')
            ->latest()
            ->paginate(20);

        return view('guest.profile.downloads', compact('downloads'));
    }

    /**
     * Get user's viewed documents (requires login)
     */
    public function myViews()
    {
        $views = \App\Models\DocumentView::where('user_id', Auth::id())
            ->with('document')
            ->latest()
            ->paginate(20);

        return view('guest.profile.views', compact('views'));
    }

    /**
     * Mark a notification as read for authenticated user
     */
    public function markNotificationRead($id)
    {
        DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_id', Auth::id())
            ->where('notifiable_type', 'App\\Models\\User')
            ->update(['read_at' => now()]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Notification marked as read.');
    }

    /**
     * Mark all notifications as read for authenticated user
     */
    public function markAllNotificationsRead()
    {
        DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * Clear all notifications for authenticated user
     */
    public function clearAllNotifications()
    {
        DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->delete();

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'All notifications cleared.');
    }

    // ==================== DASHBOARD / HOME ====================

    /**
     * Guest dashboard/homepage
     */
    public function dashboard()
    {
        $user = Auth::user();
        if ($user && $user->isMemberAccount()) {
            return redirect()->route('nonWorking.dashboard');
        }

        // Get recent public announcements
        $recentAnnouncements = DB::table('notifications')
            ->where('type', 'public')
            ->orWhere('type', 'announcement')
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get()
            ->map(function ($notification) {
                $data = json_decode($notification->data, true);
                $notification->title = $data['title'] ?? 'Announcement';
                $notification->message = $data['message'] ?? '';
                $notification->icon = $data['icon'] ?? 'bullhorn';
                return $notification;
            });

        $viewerRole = Auth::user()?->effectiveMemberRole() ?? 'guest';
        $feed = \App\Support\BrowseFeed::build(['all', 'guest'], 20, 40, $viewerRole);

        $stats = [
            'total_documents' => Document::where('is_published', true)->count(),
            'total_contents' => Content::where('status', 'approved')->count(),
            'total_events' => Event::visible()->whereNull('cancelled_at')->count(),
            'total_modules' => MemberModule::visibleForRole('guest')->count(),
            'total_announcements' => DB::table('notifications')
                ->where('type', 'public')
                ->orWhere('type', 'announcement')
                ->count(),
        ];

        return view('guest.dashboard', compact(
            'recentAnnouncements',
            'feed',
            'stats'
        ));
    }

    /**
     * Search across all content types
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');

        if (strlen($query) < 2) {
            return redirect()->route('guest.dashboard')
                ->with('warning', 'Please enter at least 2 characters to search.');
        }

        // Search documents
        $documents = Document::where('is_published', true)
            ->where(function($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('category', 'like', "%{$query}%");
            })
            ->where(function($q) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"guest"%');
            })
            ->take(5)
            ->get();

        // Search content
        $contents = Content::where('status', 'approved')
            ->where(function($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('body', 'like', "%{$query}%")
                  ->orWhere('category', 'like', "%{$query}%");
            })
            ->take(5)
            ->get();

        // Search announcements
        $announcements = DB::table('notifications')
            ->where('type', 'public')
            ->orWhere('type', 'announcement')
            ->where('data', 'like', "%{$query}%")
            ->take(5)
            ->get()
            ->map(function ($notification) {
                $data = json_decode($notification->data, true);
                $notification->title = $data['title'] ?? 'Announcement';
                $notification->message = $data['message'] ?? '';
                return $notification;
            });

        return view('guest.search.results', compact('query', 'documents', 'contents', 'announcements'));
    }

    public function modules(Request $request)
    {
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? $this->getGuestRole();

        $query = MemberModule::query()
            ->visibleForRole($viewerRole)
            ->with(['creator', 'classModule'])
            ->latest();

        if ($request->filled('search')) {
            $search = (string) $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $modules = $query->paginate(12)->withQueryString();
        $modules->getCollection()->each(fn (MemberModule $module) => $module->setAttribute('card', $this->moduleCard($module)));

        return view('guest.modules.index', compact('modules'));
    }

    /**
     * Normalised attachment list for a guest-visible module.
     */
    private function moduleAttachments(MemberModule $module): \Illuminate\Support\Collection
    {
        $attachments = collect($module->classModule?->attachments ?? [])
            ->map(fn ($file, $index) => is_array($file) ? $file + ['id' => $index] : null)
            ->filter(fn ($file) => $file && ! empty($file['path']))
            ->values();

        if ($attachments->isEmpty() && $module->file_path) {
            $attachments = collect([[
                'id' => 'file',
                'original_name' => basename((string) $module->file_path),
                'path' => $module->file_path,
                'type' => $module->file_type,
            ]]);
        }

        // Flag files whose record exists but whose upload is gone from the server.
        return $attachments->map(fn ($file) => $file + [
            'missing' => FilePreview::resolvePublicPath((string) $file['path']) === null,
        ]);
    }

    /**
     * Thumbnail, file summary and poster details for a module card.
     */
    private function moduleCard(MemberModule $module): array
    {
        $files = $this->moduleAttachments($module)->reject(fn ($file) => $file['missing'])->map(function ($file) use ($module) {
            $name = (string) ($file['original_name'] ?? basename((string) $file['path']));
            $kind = FilePreview::kind($name, (string) ($file['mime_type'] ?? $file['type'] ?? ''));

            return [
                'name' => $name,
                'kind' => $kind,
                'ext' => strtoupper((string) (FilePreview::extensionFrom($name, (string) $file['path']) ?: $kind)),
                'url' => route('guest.modules.download-attachment', [$module, $file['id']]).'?inline=1',
            ];
        });

        $image = $files->firstWhere('kind', 'image');
        $video = FilePreview::videoEmbed($module->video_url);
        $youtubeId = ($video['provider'] ?? null) === 'youtube' ? basename((string) $video['src']) : null;
        $primary = $files->first();

        $thumb = match (true) {
            (bool) $image => ['type' => 'image', 'src' => $image['url']],
            (bool) $youtubeId => ['type' => 'image', 'src' => "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg", 'video' => true],
            (bool) $primary => ['type' => 'file', 'kind' => $primary['kind'], 'ext' => $primary['ext'], 'name' => $primary['name']],
            default => ['type' => 'empty'],
        };

        $creator = $module->creator;

        return [
            'thumb' => $thumb,
            'file_count' => $files->count(),
            'kinds' => $files->pluck('kind')->unique()->values()->all(),
            'is_mine' => $creator && Auth::id() === $creator->id,
            'poster' => [
                'name' => $creator?->name ?? 'Instructor',
                'avatar' => $creator?->hasCustomAvatar() ? $creator->avatar_url : null,
                'initials' => $creator?->initials ?? 'I',
            ],
        ];
    }

    public function showModule(MemberModule $module)
    {
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? $this->getGuestRole();

        if (! $module->isVisibleForRole($viewerRole)) {
            abort(404);
        }

        $module->loadMissing(['creator', 'classModule']);
        $module->increment('view_count');

        $attachments = $this->moduleAttachments($module);
        $card = $this->moduleCard($module);

        return view('guest.modules.show', compact('module', 'attachments', 'card'));
    }

    public function downloadModuleAttachment(Request $request, MemberModule $module, string $attachmentId)
    {
        $viewerRole = Auth::user()?->effectiveMemberRole() ?? $this->getGuestRole();

        if (! $module->isVisibleForRole($viewerRole)) {
            abort(404);
        }

        $module->loadMissing('classModule');
        $classModule = $module->classModule;

        if ($classModule) {
            $attachment = FilePreview::findAttachment($classModule->attachments ?? [], $attachmentId);
            abort_if(! $attachment || empty($attachment['path']), 404);

            return FilePreview::respond(
                $request,
                (string) $attachment['path'],
                (string) ($attachment['original_name'] ?? basename((string) $attachment['path'])),
                $attachment['mime_type'] ?? $attachment['type'] ?? null,
                $request->boolean('inline')
            );
        }

        abort_if(! $module->file_path || ! in_array($attachmentId, ['file', (string) $module->id], true), 404);

        return FilePreview::respond(
            $request,
            (string) $module->file_path,
            basename((string) $module->file_path),
            $module->file_type,
            $request->boolean('inline')
        );
    }
}
