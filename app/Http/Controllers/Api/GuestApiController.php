<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MemberModuleResource;
use App\Models\Content;
use App\Models\Document;
use App\Models\MemberModule;
use App\Models\DocumentView;
use App\Models\DocumentDownload;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;
use App\Http\Resources\DocumentResource;
use App\Http\Resources\ContentResource;
use App\Http\Resources\FranchiseApplicationResource;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\UserResource;

class GuestApiController extends Controller
{
    /**
     * GuestApiController constructor.
     * Guests should have limited access - no authentication required for most endpoints
     */
    public function __construct()
    {
        // Only apply auth check for actions that require it
        $this->middleware('auth:sanctum')->only([
            'myDownloads',
            'myViews',
            'markNotificationRead',
            'markAllNotificationsRead',
            'clearAllNotifications'
        ]);
    }

    /**
     * Get guest role identifier
     */
    private function getGuestRole(): string
    {
        return 'guest';
    }

    /**
     * Check if guest can access document
     */
    private function canAccessDocument(Document $document): bool
    {
        $guestRole = $this->getGuestRole();

        if (!$document->is_published) {
            return false;
        }

        if ($document->is_expired) {
            return false;
        }

        if ($document->requires_login) {
            return false;
        }

        return $document->isViewableBy($guestRole);
    }

    /**
     * Check if guest can access content
     */
    private function canAccessContent(Content $content): bool
    {
        $guestRole = $this->getGuestRole();

        if ($content->status !== 'approved') {
            return false;
        }

        if ($content->expires_at && $content->expires_at->isPast()) {
            return false;
        }

        $viewerRole = Auth::user()?->effectiveMemberRole() ?? $guestRole;

        return $content->isViewableBy($viewerRole);
    }

    /**
     * Get the base document query for guests
     */
    private function getBaseDocumentQuery()
    {
        $guestRole = $this->getGuestRole();

        return Document::query()
            ->where('is_published', true)
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->where(function($q) use ($guestRole) {
                $q->where(function($subQ) {
                    $subQ->where('viewable_by', 'LIKE', '%"all"%')
                         ->orWhere('viewable_by', 'LIKE', '%all%')
                         ->orWhere('viewable_by', 'LIKE', '%\["all"%')
                         ->orWhere('viewable_by', 'LIKE', '%\"all\"%');
                })
                ->orWhere(function($subQ) use ($guestRole) {
                    $subQ->where('viewable_by', 'LIKE', '%"' . $guestRole . '"%')
                         ->orWhere('viewable_by', 'LIKE', '%' . $guestRole . '%')
                         ->orWhere('viewable_by', 'LIKE', '%\"' . $guestRole . '\"%');
                });
            });
    }

    // ==================== DOCUMENT ENDPOINTS ====================

    /**
     * GET /api/guest/documents
     * Display document library for guest users
     */
    public function documents(Request $request): JsonResponse
    {
        $query = $this->getBaseDocumentQuery();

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

        $perPage = $request->get('per_page', 12);
        $documents = $query->paginate($perPage);

        // Get categories with counts
        $guestRole = $this->getGuestRole();
        $categories = Document::distinct()
            ->whereNotNull('category')
            ->where('is_published', true)
            ->where(function($q) use ($guestRole) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"' . $guestRole . '"%');
            })
            ->pluck('category')
            ->values();

        // File types
        $fileTypes = Document::distinct()
            ->whereNotNull('file_type')
            ->where('is_published', true)
            ->where(function($q) use ($guestRole) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"' . $guestRole . '"%');
            })
            ->pluck('file_type')
            ->values();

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

        return response()->json([
            'success' => true,
            'data' => DocumentResource::collection($documents),
            'meta' => [
                'pagination' => [
                    'current_page' => $documents->currentPage(),
                    'last_page' => $documents->lastPage(),
                    'per_page' => $documents->perPage(),
                    'total' => $documents->total(),
                ],
                'filters' => [
                    'categories' => $categories,
                    'file_types' => $fileTypes,
                ],
                'featured_documents' => DocumentResource::collection($featuredDocuments),
                'stats' => $stats,
            ],
        ]);
    }

    /**
     * GET /api/guest/documents/{document}
     * Show single document for guest
     */
    public function showDocument(Document $document): JsonResponse
    {
        if (!$this->canAccessDocument($document)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view this document. Please login or register for access.',
            ], 403);
        }

        // Check if document is password protected
        if ($document->password && !session()->has('guest_document_access_' . $document->id)) {
            return response()->json([
                'success' => false,
                'message' => 'This document requires a password.',
                'requires_password' => true,
                'document_id' => $document->id,
            ], 401);
        }

        // Increment view count and log view
        $document->increment('view_count');
        DocumentView::logView($document, null);

        // Get related documents (same category)
        $guestRole = $this->getGuestRole();
        $relatedDocuments = Document::where('id', '!=', $document->id)
            ->where('is_published', true)
            ->where('category', $document->category)
            ->where(function($q) use ($guestRole) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"guest"%');
            })
            ->latest()
            ->take(4)
            ->get();

        return response()->json([
            'success' => true,
            'data' => new DocumentResource($document),
            'related_documents' => DocumentResource::collection($relatedDocuments),
        ]);
    }

    /**
     * GET /api/guest/documents/{document}/download
     * Download document as guest
     */
  public function downloadDocument(Document $document)
{
    if (!$this->canAccessDocument($document)) {
        return response()->json([
            'success' => false,
            'message' => 'You do not have permission to download this document.',
        ], 403);
    }

    if ($document->password && !session()->has('guest_document_access_' . $document->id)) {
        return response()->json([
            'success' => false,
            'message' => 'This document requires a password.',
            'requires_password' => true,
            'document_id' => $document->id,
        ], 401);
    }

    if (!Storage::disk('public')->exists($document->file_path)) {
        return response()->json([
            'success' => false,
            'message' => 'File not found.',
        ], 404);
    }

    // Increment download count
    $document->increment('download_count');

    // Log the download using the static method
    DocumentDownload::logDownload($document, null, request());

    // Return file download response
    return Storage::disk('public')->download($document->file_path, $document->file_name);
}

    /**
     * GET /api/guest/documents/{document}/view
     * Get document content for viewing (returns base64 or file URL)
     */
    public function viewDocument(Document $document): JsonResponse
    {
        if (!$this->canAccessDocument($document)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view this document.',
            ], 403);
        }

        if ($document->password && !session()->has('guest_document_access_' . $document->id)) {
            return response()->json([
                'success' => false,
                'message' => 'This document requires a password.',
                'requires_password' => true,
                'document_id' => $document->id,
            ], 401);
        }

        if (!Storage::disk('public')->exists($document->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found.',
            ], 404);
        }

        // Increment view count and log view
        $document->increment('view_count');
        DocumentView::logView($document, null);

        // Get file as base64 for certain file types
        $fileContent = Storage::disk('public')->get($document->file_path);
        $viewableTypes = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'txt'];

        if (in_array($document->file_type, $viewableTypes)) {
            $base64 = base64_encode($fileContent);
            $mimeType = Storage::disk('public')->mimeType($document->file_path);

            return response()->json([
                'success' => true,
                'data' => [
                    'document_id' => $document->id,
                    'title' => $document->title,
                    'file_name' => $document->file_name,
                    'file_type' => $document->file_type,
                    'mime_type' => $mimeType,
                    'content' => $base64,
                    'content_encoding' => 'base64',
                ],
            ]);
        }

        // For non-viewable files, return download URL
        return response()->json([
            'success' => true,
            'data' => [
                'document_id' => $document->id,
                'title' => $document->title,
                'file_name' => $document->file_name,
                'file_type' => $document->file_type,
                'download_url' => route('guest.documents.download', $document),
            ],
        ]);
    }

    /**
     * POST /api/guest/documents/{document}/verify-password
     * Verify password for password-protected document
     */
    public function verifyDocumentPassword(Request $request, Document $document): JsonResponse
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        if (!Hash::check($request->password, $document->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid password. Please try again.',
            ], 401);
        }

        // Store access in session for 2 hours
        session(['guest_document_access_' . $document->id => true]);
        session()->save();

        return response()->json([
            'success' => true,
            'message' => 'Password verified. You can now access the document.',
            'document_id' => $document->id,
        ]);
    }

    // ==================== CONTENT ENDPOINTS ====================

    /**
     * GET /api/guest/contents
     * Display content library for guest users
     */
    public function contents(Request $request): JsonResponse
    {

  $viewerRole = Auth::user()?->effectiveMemberRole() ?? $this->getGuestRole();
  $query = Content::query()
    ->with(['creator.profile'])
    ->withCount('reposts')
    ->withExists(['reposts as is_reposted' => function ($query) {
        $query->where('user_id', Auth::id());
    }])
    ->where('status', 'approved')
    ->viewableBy($viewerRole);

// ✅ only apply expires_at if column exists
if (\Schema::hasColumn('contents', 'expires_at')) {
    $query->where(function($q) {
        $q->whereNull('expires_at')
          ->orWhere('expires_at', '>', now());
    });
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

        $perPage = $request->get('per_page', 12);
        $contents = $query->paginate($perPage);

        // Get categories
        $categories = Content::distinct()
            ->where('status', 'approved')
            ->whereNotNull('category')
            ->pluck('category')
            ->values();

        // Get content types
        $contentTypes = Content::distinct()
            ->where('status', 'approved')
            ->pluck('type')
            ->values();

        // Featured/Popular content
        $popularContents = Content::with(['creator.profile'])
            ->where('status', 'approved')
            ->orderBy('view_count', 'desc')
            ->take(5)
            ->get();

        return response()->json([
            'success' => true,
            'data' => ContentResource::collection($contents),
            'meta' => [
                'pagination' => [
                    'current_page' => $contents->currentPage(),
                    'last_page' => $contents->lastPage(),
                    'per_page' => $contents->perPage(),
                    'total' => $contents->total(),
                ],
                'filters' => [
                    'categories' => $categories,
                    'content_types' => $contentTypes,
                ],
                'popular_contents' => ContentResource::collection($popularContents),
            ],
        ]);
    }

    /**
     * GET /api/guest/contents/{content}
     * Show single content for guest
     */
    public function showContent(Content $content): JsonResponse
    {
        if (!$this->canAccessContent($content)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to view this content.',
            ], 403);
        }

        $content->loadMissing(['creator.profile']);
        $content->increment('view_count');

        $viewerRole = Auth::user()?->effectiveMemberRole() ?? $this->getGuestRole();
        $relatedContents = Content::with(['creator.profile'])
            ->where('id', '!=', $content->id)
            ->where('status', 'approved')
            ->viewableBy($viewerRole)
            ->where('category', $content->category)
            ->latest()
            ->take(4)
            ->get();

        return response()->json([
            'success' => true,
            'data' => new ContentResource($content),
            'related_contents' => ContentResource::collection($relatedContents),
        ]);
    }

    /**
     * GET /api/guest/contents/{content}/download
     * Download content file (if applicable)
     */
    public function downloadContent(Content $content)
    {
        if (!$this->canAccessContent($content)) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to download this content.',
            ], 403);
        }

        if (!$content->file_path || !Storage::disk('public')->exists($content->file_path)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found.',
            ], 404);
        }

        if (\Schema::hasColumn('contents', 'download_count')) {
            $content->increment('download_count');
        }

        return Storage::disk('public')->download($content->file_path);
    }

    // ==================== NOTIFICATION ENDPOINTS ====================

    /**
     * GET /api/guest/notifications
     * Display public notifications (system-wide announcements)
     */
    public function notifications(Request $request): JsonResponse
    {
        $query = DB::table('notifications')
            ->where('type', 'public')
            ->orWhere('type', 'announcement')
            ->orWhere('data', 'LIKE', '%"public"%')
            ->orWhere('data', 'LIKE', '%"all_users"%');

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('data', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%");
            });
        }

        $perPage = $request->get('per_page', 20);
        $notifications = $query->orderBy('created_at', 'desc')
            ->paginate($perPage);

        // Get latest announcement
        $latestAnnouncement = DB::table('notifications')
            ->where('type', 'public')
            ->orWhere('type', 'announcement')
            ->orderBy('created_at', 'desc')
            ->first();

        return response()->json([
            'success' => true,
            'data' => NotificationResource::collection($notifications),
            'meta' => [
                'pagination' => [
                    'current_page' => $notifications->currentPage(),
                    'last_page' => $notifications->lastPage(),
                    'per_page' => $notifications->perPage(),
                    'total' => $notifications->total(),
                ],
                'latest_announcement' => $latestAnnouncement ? new NotificationResource($latestAnnouncement) : null,
            ],
        ]);
    }

    /**
     * GET /api/guest/notifications/{id}
     * Show single notification for guest
     */
    public function showNotification($id): JsonResponse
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
            return response()->json([
                'success' => false,
                'message' => 'Notification not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new NotificationResource($notification),
        ]);
    }

    // ==================== AUTHENTICATED GUEST ENDPOINTS ====================

    /**
     * GET /api/guest/my-downloads
     * Get user's downloaded documents (requires login)
     */
    public function myDownloads(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $downloads = DocumentDownload::where('user_id', Auth::id())
            ->with('document')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $downloads,
        ]);
    }

    /**
     * GET /api/guest/my-views
     * Get user's viewed documents (requires login)
     */
    public function myViews(Request $request): JsonResponse
    {
        $perPage = $request->get('per_page', 20);
        $views = DocumentView::where('user_id', Auth::id())
            ->with('document')
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $views,
        ]);
    }

    /**
     * PUT /api/guest/notifications/{id}/read
     * Mark a notification as read for authenticated user
     */
    public function markNotificationRead($id): JsonResponse
    {
        $updated = DB::table('notifications')
            ->where('id', $id)
            ->where('notifiable_id', Auth::id())
            ->where('notifiable_type', 'App\\Models\\User')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => (bool) $updated,
            'message' => $updated ? 'Notification marked as read.' : 'Notification not found.',
        ]);
    }

    /**
     * PUT /api/guest/notifications/read-all
     * Mark all notifications as read for authenticated user
     */
    public function markAllNotificationsRead(): JsonResponse
    {
        $count = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => "{$count} notifications marked as read.",
            'count' => $count,
        ]);
    }

    /**
     * DELETE /api/guest/notifications
     * Clear all notifications for authenticated user
     */
    public function clearAllNotifications(): JsonResponse
    {
        $deleted = DB::table('notifications')
            ->where('notifiable_type', 'App\\Models\\User')
            ->where('notifiable_id', Auth::id())
            ->delete();

        return response()->json([
            'success' => true,
            'message' => "{$deleted} notifications cleared.",
            'count' => $deleted,
        ]);
    }

    // ==================== DASHBOARD / HOME ENDPOINTS ====================

    /**
     * GET /api/guest/dashboard
     * Guest dashboard/homepage data
     */
    public function dashboard(): JsonResponse
    {
        $guestRole = $this->getGuestRole();

        // Get recent public announcements
        $recentAnnouncements = DB::table('notifications')
            ->where('type', 'public')
            ->orWhere('type', 'announcement')
            ->orderBy('created_at', 'desc')
            ->limit(3)
            ->get();

        // Get featured documents
        $featuredDocuments = Document::where('is_featured', true)
            ->where('is_published', true)
            ->where(function($q) use ($guestRole) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"guest"%');
            })
            ->latest()
            ->take(6)
            ->get();

        // Get recent approved content
        $recentContents = Content::with(['creator.profile'])
            ->where('status', 'approved')
            ->latest()
            ->take(6)
            ->get();

        // Statistics
        $recentModules = MemberModule::query()
            ->visibleForRole($guestRole)
            ->with(['creator', 'classModule'])
            ->latest()
            ->take(6)
            ->get();

        $stats = [
            'total_documents' => Document::where('is_published', true)->count(),
            'total_contents' => Content::where('status', 'approved')->count(),
            'total_modules' => MemberModule::visibleForRole($guestRole)->count(),
            'total_announcements' => DB::table('notifications')
                ->where('type', 'public')
                ->orWhere('type', 'announcement')
                ->count(),
        ];

        $user = Auth::user();
        $franchiseApplication = null;
        if ($user && $user->role === 'business') {
            $franchiseApplication = $user->provisionedFranchiseApplication()
                ->with(['reviewer', 'provisioner'])
                ->first()
                ?? $user->franchiseApplications()
                    ->where('status', 'approved')
                    ->with(['reviewer', 'provisioner'])
                    ->latest('approved_at')
                    ->first();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'recent_announcements' => NotificationResource::collection($recentAnnouncements),
                'featured_documents' => DocumentResource::collection($featuredDocuments),
                'recent_contents' => ContentResource::collection($recentContents),
                'recent_modules' => MemberModuleResource::collection($recentModules)->resolve(),
                'stats' => $stats,
                'user' => $user ? new UserResource($user) : null,
                'can_post' => $user?->canCreateMemberPosts() ?? false,
                'can_post_mop' => $user?->hasApprovedFranchiseApplication() ?? false,
                'has_approved_franchise' => $user?->hasApprovedFranchiseApplication() ?? false,
                'franchise_application' => $franchiseApplication
                    ? new FranchiseApplicationResource($franchiseApplication)
                    : null,
            ],
        ]);
    }

    /**
     * GET /api/guest/search
     * Search across all content types
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2',
        ]);

        $query = $request->get('q');
        $guestRole = $this->getGuestRole();

        // Search documents
        $documents = Document::where('is_published', true)
            ->where(function($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('category', 'like', "%{$query}%");
            })
            ->where(function($q) use ($guestRole) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%"guest"%');
            })
            ->take(5)
            ->get();

        // Search content
        $contents = Content::with(['creator.profile'])
            ->where('status', 'approved')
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
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'query' => $query,
                'documents' => DocumentResource::collection($documents),
                'contents' => ContentResource::collection($contents),
                'announcements' => NotificationResource::collection($announcements),
            ],
        ]);
    }
}
