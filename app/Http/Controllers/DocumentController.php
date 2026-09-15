<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentView;
use App\Models\DocumentDownload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    /**
     * Get user's role for document access
     */
    private function getUserRole()
    {
        if (Auth::check()) {
            return Auth::user()->role;
        }

        return 'guest';
    }

    /**
     * Check if user can access document
     */
    private function canAccessDocument(Document $document, $userRole = null)
    {
        $userRole = $userRole ?? $this->getUserRole();

        // Allow super_admin and admin to view all documents
        if (in_array($userRole, ['super_admin', 'admin'])) {
            return true;
        }

        // Check if document is published
        if (!$document->is_published) {
            return false;
        }

        // Check if document is expired
        if ($document->is_expired) {
            return false;
        }

        // Check if user's role is in viewable_by list
        return $document->isViewableBy($userRole);
    }

    /**
     * Display document library for all users
     */
   public function index(Request $request)
{
    $userRole = $this->getUserRole();

    \Log::info("=== DEBUG: Document Index ===");
    \Log::info("User Role: " . $userRole);
    \Log::info("Is Admin?: " . (in_array($userRole, ['super_admin', 'admin']) ? 'Yes' : 'No'));

    $query = Document::query();

    // For regular users, only show published documents they can view
    if (!in_array($userRole, ['super_admin', 'admin'])) {
        $query->where('is_published', true);
        \Log::info("Applied published filter");
    }

    // FIXED: Handle double-encoded JSON strings
    if (!in_array($userRole, ['super_admin', 'admin'])) {
        $query->where(function($q) use ($userRole) {
            // Method 1: Try to decode the JSON string first
            // Since it's double-encoded, we need to check both formats

            // Check for "all" in various formats
            $q->where(function($subQ) {
                $subQ->where('viewable_by', 'LIKE', '%"all"%')
                     ->orWhere('viewable_by', 'LIKE', '%all%')
                     ->orWhere('viewable_by', 'LIKE', '%\["all"%')  // ["all
                     ->orWhere('viewable_by', 'LIKE', '%\"all\"%'); // \"all\"
            });

            // Also check for the user's role
            if ($userRole && $userRole !== 'all') {
                $q->orWhere(function($subQ) use ($userRole) {
                    $subQ->where('viewable_by', 'LIKE', '%"' . $userRole . '"%')
                         ->orWhere('viewable_by', 'LIKE', '%' . $userRole . '%')
                         ->orWhere('viewable_by', 'LIKE', '%\"' . $userRole . '\"%');
                });
            }
        });
        \Log::info("Applied viewable_by filter for role: " . $userRole);
    }

    // Search functionality
    if ($request->has('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('category', 'like', "%{$search}%")
              ->orWhere('file_name', 'like', "%{$search}%");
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
    $sortOptions = [
        'latest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'name_asc' => ['title', 'asc'],
        'name_desc' => ['title', 'desc'],
        'downloads' => ['download_count', 'desc'],
        'size_asc' => ['file_size', 'asc'],
        'size_desc' => ['file_size', 'desc'],
    ];

    $sort = $request->get('sort', 'latest');
    if (isset($sortOptions[$sort])) {
        $query->orderBy($sortOptions[$sort][0], $sortOptions[$sort][1]);
    }

    // If featured is requested, prioritize featured documents
    if ($request->has('featured') && $request->featured === 'true') {
        $query->where('is_featured', true);
    }

    // DEBUG: Test the query
    $testCount = $query->count();
    \Log::info("Query found: " . $testCount . " documents");

    // Log sample data for debugging
    $sampleDoc = Document::first();
    if ($sampleDoc) {
        \Log::info("Sample document viewable_by: " . $sampleDoc->viewable_by);
        \Log::info("Raw viewable_by length: " . strlen($sampleDoc->viewable_by));
        \Log::info("Raw viewable_by: " . json_encode($sampleDoc->viewable_by));
    }

    $documents = $query->paginate(12)->withQueryString();

    // Get categories
    $categories = Document::distinct()
        ->whereNotNull('category')
        ->pluck('category')
        ->sort();

    // Get category counts
    $categoryCounts = [];
    foreach ($categories as $category) {
        $countQuery = Document::where('category', $category);

        if (!in_array($userRole, ['super_admin', 'admin'])) {
            $countQuery->where('is_published', true)
                ->where(function($q) use ($userRole) {
                    $q->where('viewable_by', 'LIKE', '%"all"%')
                      ->orWhere('viewable_by', 'LIKE', '%all%')
                      ->orWhere('viewable_by', 'LIKE', '%\["all"%')
                      ->orWhere('viewable_by', 'LIKE', '%\"all\"%');

                    if ($userRole && $userRole !== 'all') {
                        $q->orWhere('viewable_by', 'LIKE', '%"' . $userRole . '"%')
                          ->orWhere('viewable_by', 'LIKE', '%' . $userRole . '%')
                          ->orWhere('viewable_by', 'LIKE', '%\"' . $userRole . '\"%');
                    }
                });
        }

        $categoryCounts[$category] = $countQuery->count();
    }

    $fileTypes = Document::distinct()
        ->whereNotNull('file_type')
        ->pluck('file_type')
        ->sort();

    // Featured documents
    $featuredQuery = Document::query();

    if (!in_array($userRole, ['super_admin', 'admin'])) {
        $featuredQuery->where('is_published', true)
            ->where(function($q) use ($userRole) {
                $q->where('viewable_by', 'LIKE', '%"all"%')
                  ->orWhere('viewable_by', 'LIKE', '%all%')
                  ->orWhere('viewable_by', 'LIKE', '%\["all"%')
                  ->orWhere('viewable_by', 'LIKE', '%\"all\"%');

                if ($userRole && $userRole !== 'all') {
                    $q->orWhere('viewable_by', 'LIKE', '%"' . $userRole . '"%')
                      ->orWhere('viewable_by', 'LIKE', '%' . $userRole . '%')
                      ->orWhere('viewable_by', 'LIKE', '%\"' . $userRole . '\"%');
                }
            });
    }

    $featuredDocuments = $featuredQuery->where('is_featured', true)
        ->latest()
        ->take(3)
        ->get();

    // Statistics
    $stats = [
        'total_documents' => Document::count(),
        'published_documents' => Document::where('is_published', true)->count(),
        'total_downloads' => Document::sum('download_count'),
        'total_views' => Document::sum('view_count'),
    ];

    // Get user's accessible document count
    $userDocumentCount = $documents->total();

    \Log::info("Returning " . $documents->total() . " documents to view");
    \Log::info("=== END DEBUG ===");

    return view('documents.index', compact(
        'documents',
        'categories',
        'categoryCounts',
        'fileTypes',
        'featuredDocuments',
        'stats',
        'userRole',
        'userDocumentCount'
    ));
}
    /**
     * Show single document
     */
    public function show(Document $document)
    {
        $userRole = $this->getUserRole();

        // Check if user can view this document
        if (!$this->canAccessDocument($document, $userRole)) {
            if (Auth::check()) {
                abort(403, 'You do not have permission to view this document.');
            } else {
                return redirect()->route('login')->with('error', 'Please login to access this document.');
            }
        }

        // Check if document requires login and user is not logged in
        if ($document->requires_login && !Auth::check()) {
            return redirect()->route('login')->with('error', 'This document requires login.');
        }

        // Check if document is password protected
        if ($document->password && !session()->has('document_access_' . $document->id)) {
            return redirect()->route('documents.public.index')
                ->with('error', 'This document requires a password.');
        }

        // Increment view count and log view
        $document->increment('view_count');
        DocumentView::logView($document, Auth::id());

        // Get related documents (same category)
        $relatedDocuments = $this->getRelatedDocuments($document, $userRole);

        // Get similar documents
        $similarDocuments = $this->getSimilarDocuments($document, $userRole);

        return view('documents.show', compact(
            'document',
            'relatedDocuments',
            'similarDocuments',
            'userRole'
        ));
    }

    /**
     * Download document
     */
    public function download(Document $document)
    {
        $userRole = $this->getUserRole();

        // Check if user can access this document
        if (!$this->canAccessDocument($document, $userRole)) {
            if (Auth::check()) {
                abort(403, 'You do not have permission to download this document.');
            } else {
                return redirect()->route('login')->with('error', 'Please login to download this document.');
            }
        }

        // Check if document requires login and user is not logged in
        if ($document->requires_login && !Auth::check()) {
            return redirect()->route('login')->with('error', 'This document requires login.');
        }

        // Check if document is password protected
        if ($document->password && !session()->has('document_access_' . $document->id)) {
            return redirect()->route('documents.public.index')
                ->with('error', 'This document requires a password.');
        }

        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File not found.');
        }

        // Increment download count and log download
        $document->increment('download_count');
        DocumentDownload::logDownload($document, Auth::id());

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    /**
     * View document in browser (for PDFs and images)
     */
    public function view(Document $document)
    {
        $userRole = $this->getUserRole();

        // Check if user can access this document
        if (!$this->canAccessDocument($document, $userRole)) {
            if (Auth::check()) {
                abort(403, 'You do not have permission to view this document.');
            } else {
                return redirect()->route('login')->with('error', 'Please login to view this document.');
            }
        }

        // Check if document requires login and user is not logged in
        if ($document->requires_login && !Auth::check()) {
            return redirect()->route('login')->with('error', 'This document requires login.');
        }

        // Check if document is password protected
        if ($document->password && !session()->has('document_access_' . $document->id)) {
            return redirect()->route('documents.public.index')
                ->with('error', 'This document requires a password.');
        }

        if (!Storage::disk('public')->exists($document->file_path)) {
            abort(404, 'File not found.');
        }

        $document->increment('view_count');
        DocumentView::logView($document, Auth::id());

        return \App\Support\FilePreview::respond(
            request(),
            $document->file_path,
            $document->file_name ?: basename($document->file_path),
            $document->file_type,
            true
        );
    }

    /**
     * Verify password for password-protected document
     */
    public function verifyPassword(Request $request, Document $document)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        // Check if password is correct
        if (Hash::check($request->password, $document->password)) {
            // Store access in session for 2 hours
            session(['document_access_' . $document->id => true]);
            session()->save();

            return redirect()->route('nonWorking.documents.public.show', $document)
                ->with('success', 'Password verified. You can now access the document.');
        }

        return back()->with('error', 'Invalid password. Please try again.');
    }

    /**
     * Get related documents
     */
    private function getRelatedDocuments(Document $document, $userRole)
    {
        $query = Document::where('id', '!=', $document->id);

        if (!in_array($userRole, ['super_admin', 'admin'])) {
            $query->where('is_published', true)
                  ->where(function($q) use ($userRole) {
                      $q->whereJsonContains('viewable_by', 'all')
                        ->orWhereJsonContains('viewable_by', $userRole);
                  })
                  ->where(function($q) {
                      $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                  });
        }

        if ($document->category) {
            $query->where('category', $document->category);
        }

        return $query->latest()
                     ->take(4)
                     ->get();
    }

    /**
     * Get similar documents
     */
    private function getSimilarDocuments(Document $document, $userRole)
    {
        $query = Document::where('id', '!=', $document->id);

        if (!in_array($userRole, ['super_admin', 'admin'])) {
            $query->where('is_published', true)
                  ->where(function($q) use ($userRole) {
                      $q->whereJsonContains('viewable_by', 'all')
                        ->orWhereJsonContains('viewable_by', $userRole);
                  })
                  ->where(function($q) {
                      $q->whereNull('expires_at')
                        ->orWhere('expires_at', '>', now());
                  });
        }

        // Find similar by file type or category
        $query->where(function($q) use ($document) {
            $q->where('file_type', $document->file_type)
              ->orWhere('category', $document->category);
        });

        return $query->latest()
                     ->take(8)
                     ->get();
    }

    /**
     * Get user's accessible documents
     */
    public function myDocuments(Request $request)
    {
        $userRole = $this->getUserRole();

        $query = Document::query();

        // For regular users, only show published documents they can view
        if (!in_array($userRole, ['super_admin', 'admin'])) {
            $query->where('is_published', true);
        }

        // Filter documents viewable by user's role
        if (!in_array($userRole, ['super_admin', 'admin'])) {
            $query->where(function($q) use ($userRole) {
                $q->whereJsonContains('viewable_by', 'all')
                  ->orWhereJsonContains('viewable_by', $userRole);
            })
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            });
        }

        // Show only user's uploaded documents if requested
        if ($request->has('my_uploads') && Auth::check()) {
            $query->where('uploaded_by', Auth::id());
        }

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $documents = $query->latest()->paginate(12);

        return view('documents.my', compact('documents', 'userRole'));
    }

    /**
     * Document Dashboard for admins
     */
    public function dashboard()
    {
        // Check if user is admin
        $userRole = $this->getUserRole();
        if (!in_array($userRole, ['super_admin', 'admin', 'sub_admin'])) {
            abort(403, 'Access denied. Admin privileges required.');
        }

        // Get statistics
        $stats = [
            'total_documents' => Document::count(),
            'published_documents' => Document::where('is_published', true)->count(),
            'unpublished_documents' => Document::where('is_published', false)->count(),
            'featured_documents' => Document::where('is_featured', true)->count(),
            'total_downloads' => Document::sum('download_count'),
            'total_views' => Document::sum('view_count'),
        ];

        // Get role-based statistics
        $roleStats = [];
        $roles = Document::getAllowedRoles();

        foreach ($roles as $role) {
            if ($role === 'all') continue;

            $total = Document::whereJsonContains('viewable_by', $role)->count();
            $published = Document::where('is_published', true)
                ->whereJsonContains('viewable_by', $role)
                ->count();

            $roleStats[$role] = [
                'total' => $total,
                'published' => $published,
                'avg_downloads' => $total > 0 ? round(Document::whereJsonContains('viewable_by', $role)->avg('download_count'), 1) : 0,
                'access_percentage' => $total > 0 ? round(($published / $total) * 100, 1) : 0,
            ];
        }

        // Get recent activity
        $recentActivity = $this->getRecentActivity();

        // Get categories by role
        $categoriesByRole = $this->getCategoriesByRole();

        // Get top documents
        $topDocuments = Document::orderBy('download_count', 'desc')
            ->take(10)
            ->get();

        return view('documents.dashboard', compact(
            'stats',
            'roleStats',
            'recentActivity',
            'categoriesByRole',
            'topDocuments'
        ));
    }

    /**
     * Get recent activity
     */
    private function getRecentActivity()
    {
        $activity = [];

        // Recent downloads
        $recentDownloads = DocumentDownload::with(['document', 'user'])
            ->latest()
            ->take(5)
            ->get();

        foreach ($recentDownloads as $download) {
            $activity[] = [
                'type' => 'download',
                'title' => $download->document->title,
                'user' => $download->user ? $download->user->name : 'Guest',
                'time' => $download->created_at->diffForHumans(),
            ];
        }

        // Recent views
        $recentViews = DocumentView::with(['document', 'user'])
            ->latest()
            ->take(5)
            ->get();

        foreach ($recentViews as $view) {
            $activity[] = [
                'type' => 'view',
                'title' => $view->document->title,
                'user' => $view->user ? $view->user->name : 'Guest',
                'time' => $view->created_at->diffForHumans(),
            ];
        }

        // Sort by time
        usort($activity, function($a, $b) {
            return strtotime($b['time']) - strtotime($a['time']);
        });

        return array_slice($activity, 0, 10);
    }

    /**
     * Get categories grouped by role
     */
    private function getCategoriesByRole()
    {
        $categories = Document::distinct()
            ->whereNotNull('category')
            ->pluck('category');

        $categoriesByRole = [];

        foreach ($categories as $category) {
            $documents = Document::where('category', $category)->get();
            $roles = [];

            foreach ($documents as $document) {
                $roles = array_merge($roles, $document->viewable_by ?? []);
            }

            $roles = array_unique($roles);
            $categoriesByRole[$category] = array_diff($roles, ['all']);
        }

        return $categoriesByRole;
    }

    /**
     * Refresh dashboard data (AJAX)
     */
    public function refreshDashboard(Request $request)
    {
        if (!$request->ajax()) {
            abort(404);
        }

        $userRole = $this->getUserRole();
        if (!in_array($userRole, ['super_admin', 'admin', 'sub_admin'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $stats = [
            'total_documents' => Document::count(),
            'published_documents' => Document::where('is_published', true)->count(),
            'total_downloads' => Document::sum('download_count'),
        ];

        return response()->json([
            'stats' => $stats,
            'timestamp' => now()->toDateTimeString(),
        ]);
    }
}
