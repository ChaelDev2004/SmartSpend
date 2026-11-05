<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Content;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Mail\SendUserCredentials;
use App\Models\Faq;
use App\Models\Announcement;
use App\Models\FranchiseApplication;
use App\Mail\FranchiseApplicationStatus;
use Illuminate\Support\Facades\DB;
use App\Models\Document;
use App\Services\NotificationService;
use App\Models\Notification;
use App\Services\ChatService;
use App\Models\ChatGroup;
use App\Support\AndroidApp;
class SubAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:sub_admin']);
    }

    /**
     * Dashboard for Sub Admin
     */
    public function dashboard(Request $request)
    {
        $period = $request->input('period', '7');
        $fromInput = $request->input('from');
        $toInput = $request->input('to');

        if ($fromInput && $toInput) {
            $fromDate = \Carbon\Carbon::parse($fromInput)->startOfDay();
            $toDate = \Carbon\Carbon::parse($toInput)->endOfDay();
            if ($fromDate->gt($toDate)) {
                [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
            }
        } else {
            $days = in_array((string) $period, ['7', '30', '90'], true) ? (int) $period : 7;
            $toDate = now()->endOfDay();
            $fromDate = now()->subDays($days - 1)->startOfDay();
            $period = (string) $days;
        }

        $from = $fromDate->toDateString();
        $to = $toDate->toDateString();
        $daySpan = max(1, min(366, (int) $fromDate->diffInDays($toDate) + 1));

        // Content Statistics (within selected range for created items)
        $pendingContent = Content::where('status', 'pending')->count();
        $approvedContent = Content::where('status', 'approved')
            ->whereBetween('updated_at', [$fromDate, $toDate])
            ->count();
        $rejectedContent = Content::where('status', 'rejected')
            ->whereBetween('updated_at', [$fromDate, $toDate])
            ->count();
        $totalContent = Content::whereBetween('created_at', [$fromDate, $toDate])->count();

        // Event Statistics
        $totalEvents = Event::whereBetween('created_at', [$fromDate, $toDate])->count();
        $upcomingEvents = Event::where('event_date', '>=', now())->count();
        $pastEvents = Event::where('event_date', '<', now())->count();
        $events = Event::with('creator')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // User Statistics
        $people = User::peopleOverviewCounts();
        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();
        $recentUsers = User::whereBetween('created_at', [$fromDate, $toDate])->latest()->take(5)->get();

        // Content Approval Timeline (selected range)
        $contentTimeline = Content::selectRaw('DATE(created_at) as date, status, COUNT(*) as count')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->groupBy('date', 'status')
            ->orderBy('date')
            ->get()
            ->groupBy('date');

        // Event Distribution by Month (within range year or current)
        $eventDistribution = Event::selectRaw('MONTH(event_date) as month, COUNT(*) as count')
            ->whereBetween('event_date', [$fromDate, $toDate])
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Recent Pending Content
        $recentPendingContent = Content::with('creator')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        // Event Type/Status Distribution
        $eventStatuses = Event::selectRaw('status, COUNT(*) as count')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->groupBy('status')
            ->get();

        // Activity by day across selected range
        $weeklyActivity = [];
        for ($i = 0; $i < $daySpan; $i++) {
            $date = $fromDate->copy()->addDays($i)->format('Y-m-d');
            $weeklyActivity[$date] = [
                'content' => Content::whereDate('created_at', $date)->count(),
                'events' => Event::whereDate('created_at', $date)->count(),
            ];
        }

        return view('subadmin.dashboard', compact(
            'pendingContent',
            'approvedContent',
            'rejectedContent',
            'totalContent',
            'totalEvents',
            'upcomingEvents',
            'pastEvents',
            'events',
            'people',
            'totalUsers',
            'activeUsers',
            'inactiveUsers',
            'recentUsers',
            'contentTimeline',
            'eventDistribution',
            'recentPendingContent',
            'eventStatuses',
            'weeklyActivity',
            'from',
            'to',
            'period',
            'daySpan'
        ));
    }


    /**
     * Content Approval
     */
    public function contentApproval()
    {
        $contents = Content::where('status', 'pending')->latest()->paginate(10);
        $pendingContentCount = Content::where('status', 'pending')->count();

        return view('subadmin.content.approval', compact('contents', 'pendingContentCount'));
    }

    /**
     * Approve content
     */
    public function approveContent(Content $content)
    {
        $content->update(['status' => 'approved']);
NotificationService::notifyContentApproved($content, $content->creator);
        return redirect()->back()->with('success', 'Content approved successfully.');
    }

    /**
     * Reject content
     */

//       public function rejectContent(Content $content)
//     {
//          $request->validate([
//         'reason' => 'nullable|string|max:500',
//     ]);
//         $content->update(['status' => 'rejected']);
//  NotificationService::notifyContentRejected($content, $content->creator, $request->reason);
//         return redirect()->back()->with('success', 'Content rejected successfully.');
//     }

/**
 * Show content details
 */
public function showContent(Content $content)
{
    // Load the content with its creator (user who created it)
    $content->load(['creator']);

        $pendingContentCount = Content::where('status', 'pending')->count();

    // Get related content (same category or from same creator)
    $relatedContent = Content::where('id', '!=', $content->id)
        ->where(function($query) use ($content) {
            // You can customize this logic based on your needs
            // For example, same category or same creator
            if ($content->category) {
                $query->where('category', $content->category);
            } else {
                $query->orWhere('created_by', $content->created_by);
            }
        })
        ->where('status', 'approved') // Only show approved related content
        ->latest()
        ->take(5)
        ->get();

    // Get content statistics
    $stats = [
        'views' => $content->views ?? 0, // If you have view counting
        'comments' => $content->comments_count ?? 0, // If you have comments
        'likes' => $content->likes_count ?? 0, // If you have likes
        'shares' => $content->shares_count ?? 0, // If you have shares
    ];

    // Get content history/activity log (if you have activity logging)
    $activityLog = []; // You can populate this if you have activity logs

    // Log the view for analytics
    \Log::info('Content viewed by sub-admin', [
        'content_id' => $content->id,
        'content_title' => $content->title,
        'viewer_id' => Auth::id(),
        'viewed_at' => now()
    ]);

    return view('subadmin.content.show', compact(
        'content',
        'relatedContent',
        'stats',
        'activityLog',
        'pendingContentCount'
    ));
}

/**
 * Get content preview (for AJAX/modal preview)
 */
public function previewContent(Content $content)
{
    // For AJAX requests or modal previews
    if (request()->wantsJson()) {
        return response()->json([
            'success' => true,
            'content' => [
                'id' => $content->id,
                'title' => $content->title,
                'body' => $content->body,
                'excerpt' => Str::limit(strip_tags($content->body), 200),
                'image' => $content->featured_image ? asset('storage/' . $content->featured_image) : null,
                'author' => $content->creator->name ?? 'Unknown',
                'created_at' => $content->created_at->format('M d, Y'),
                'status' => $content->status,
                'category' => $content->category,
            ]
        ]);
    }

    // For regular requests, redirect to show page
    return redirect()->route('subadmin.content.show', $content);
}

/**
 * Get content version history (if you have versioning)
 */
public function contentHistory(Content $content)
{
    // If you're using a package like Spatie's Laravel Revisionable
    // or if you have your own versioning system

    $revisions = []; // Fetch revisions/history here

    return view('subadmin.content.history', compact('content', 'revisions'));
}
/**
 * Show edit content form
 */
public function editContent(Content $content)
{
    // Check if content can be edited (pending, draft, or rejected)
    if (!in_array($content->status, ['pending', 'draft', 'rejected'])) {
        return redirect()->back()->with('error', 'This content cannot be edited.');
    }

    return view('subadmin.content.edit', compact('content'));
}

/**
 * Update content
 */
public function updateContent(Request $request, Content $content)
{
    // Check if content can be updated
    if (!in_array($content->status, ['pending', 'draft', 'rejected'])) {
        return redirect()->back()->with('error', 'This content cannot be updated.');
    }

    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'body' => 'required|string',
        'category' => 'nullable|string|max:100',
        'status' => 'required|in:draft,pending,rejected',
        'meta_description' => 'nullable|string|max:160',
        'tags' => 'nullable|string|max:255',
        'featured_image' => 'nullable|image|max:2048',
        'is_published' => 'nullable|boolean',
        'allow_comments' => 'nullable|boolean',
        'is_featured' => 'nullable|boolean',
    ]);

    try {
        // Handle featured image upload
        if ($request->hasFile('featured_image')) {
            // Delete old image
            if ($content->featured_image && Storage::disk('public')->exists($content->featured_image)) {
                Storage::disk('public')->delete($content->featured_image);
            }

            // Store new image
            $validated['featured_image'] = $request->file('featured_image')
                ->store('content/featured-images', 'public');
        }

        // Handle featured image removal
        if ($request->has('remove_featured_image') && $request->remove_featured_image) {
            if ($content->featured_image && Storage::disk('public')->exists($content->featured_image)) {
                Storage::disk('public')->delete($content->featured_image);
            }
            $validated['featured_image'] = null;
        }

        // Handle attachments
        if ($request->hasFile('attachments')) {
            $attachments = $content->attachments ?? [];
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('content/attachments', 'public');
                $attachments[] = $path;
            }
            $validated['attachments'] = $attachments;
        }

        // Handle removed attachments
        if ($request->has('remove_attachments') && !empty($request->remove_attachments)) {
            $removedPaths = explode(',', $request->remove_attachments);
            $currentAttachments = $content->attachments ?? [];

            foreach ($removedPaths as $path) {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
                $currentAttachments = array_diff($currentAttachments, [$path]);
            }

            $validated['attachments'] = array_values($currentAttachments);
        }

        // Handle boolean fields
        $validated['is_published'] = $request->boolean('is_published');
        $validated['allow_comments'] = $request->boolean('allow_comments');
        $validated['is_featured'] = $request->boolean('is_featured');

        $content->update($validated);

        // Log the update
        \Log::info('Content updated by sub-admin', [
            'content_id' => $content->id,
            'content_title' => $content->title,
            'updated_by' => Auth::id(),
            'updated_at' => now()
        ]);

        return redirect()
            ->route('subadmin.content.show', $content)
            ->with('success', 'Content updated successfully.');

    } catch (\Exception $e) {
        \Log::error('Content update failed: ' . $e->getMessage());
        return redirect()
            ->back()
            ->withInput()
            ->with('error', 'Failed to update content. Please try again.');
    }
}
/**
 * Delete content
 */
public function deleteContent(Content $content)
{
    // Check if content can be deleted (only pending, draft, or rejected)
    if (!in_array($content->status, ['pending', 'draft', 'rejected'])) {
        return redirect()->back()->with('error', 'Only pending, draft, or rejected content can be deleted.');
    }

    try {
        $contentTitle = $content->title;

        // Delete any associated files/images if they exist
        if ($content->featured_image && Storage::disk('public')->exists($content->featured_image)) {
            Storage::disk('public')->delete($content->featured_image);
        }

        // Delete the content
        $content->delete();

        // Log the deletion
        \Log::info('Content deleted by sub-admin', [
            'content_id' => $content->id,
            'content_title' => $contentTitle,
            'deleted_by' => Auth::id(),
            'deleted_at' => now()
        ]);

        return redirect()
            ->route('subadmin.content.pending')
            ->with('success', 'Content deleted successfully.');

    } catch (\Exception $e) {
        \Log::error('Content deletion failed: ' . $e->getMessage());
        return redirect()
            ->back()
            ->with('error', 'Failed to delete content. Please try again.');
    }
}
/**
 * Preview content before approval (for approval page)
 */
public function previewForApproval(Content $content)
{
    // This can be used on the approval page to preview content
    // without marking it as viewed

    return view('subadmin.content.preview', compact('content'));
}

public function rejectContent(Request $request, Content $content)
{
    $request->validate([
        'reason' => 'nullable|string|max:500',
    ]);

    $content->update(['status' => 'rejected']);

    NotificationService::notifyContentRejected(
        $content,
        $content->creator,
        $request->reason
    );

    return redirect()->back()->with('success', 'Content rejected successfully.');
}

    /**
     * Event management
     */
    public function events(Request $request)
    {
        $query = Event::with('creator');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'upcoming') {
                $query->where('event_date', '>=', now());
            } elseif ($request->status === 'past') {
                $query->where('event_date', '<', now());
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('event_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('event_date', '<=', $request->date_to);
        }

        $events = $query->latest('event_date')->paginate(10)->withQueryString();
        $totalEvents = Event::count();
        $upcomingEvents = Event::where('event_date', '>=', now())->count();
        $pastEvents = Event::where('event_date', '<', now())->count();

        return view('subadmin.events.index', compact(
            'events',
            'totalEvents',
            'upcomingEvents',
            'pastEvents'
        ));
    }

    /**
     * Show create event form
     */
    public function createEvent()
    {
        return view('subadmin.events.create');
    }

    /**
     * Store event
     */
 public function storeEvent(Request $request)
{
    // Debug: Log the incoming request
    \Log::info('=== EVENT CREATION ATTEMPT ===');
    \Log::info('Request data:', $request->all());
    \Log::info('Auth ID:', ['id' => Auth::id()]);

    try {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date'  => 'required|date|after_or_equal:today',
            'location'    => 'nullable|string|max:255',
        ]);

        \Log::info('Validation passed:', $validated);

        // Test with manual creation first
        $eventData = [
            'title'       => $validated['title'],
            'description' => $validated['description'] ?? '',
            'event_date'  => $validated['event_date'],
            'location'    => $validated['location'] ?? '',
            'created_by'  => Auth::id(),
            'status'      => 'pending'
        ];

        \Log::info('Attempting to create event with:', $eventData);

        $event = Event::create($eventData);

        \Log::info('Event created successfully! ID: ' . $event->id);

        // Try notification (optional, comment out if you want to test without it)
        try {
            NotificationService::notifyEventCreated($event, Auth::user());
            \Log::info('Notification sent successfully');
        } catch (\Exception $notifError) {
            \Log::warning('Notification failed but event was created: ' . $notifError->getMessage());
        }

        return redirect()->route('subadmin.events.index')
                         ->with('success', 'Event created successfully.');

    } catch (\Exception $e) {
        \Log::error('=== EVENT CREATION FAILED ===');
        \Log::error('Error: ' . $e->getMessage());
        \Log::error('File: ' . $e->getFile());
        \Log::error('Line: ' . $e->getLine());
        \Log::error('Trace: ' . $e->getTraceAsString());

        return redirect()->back()
                         ->withInput()
                         ->with('error', 'Failed to create event. Error: ' . $e->getMessage());
    }
}

    /**
     * Show edit event form
     */
    public function editEvent(Event $event)
    {
        if(Auth::id() !== $event->created_by && !Auth::User()->hasRole('super_admin')) {
            abort(403, 'You are not authorized to edit this event.');
        }
        return view('subadmin.events.edit', compact('event'));
    }

    /**
     * Update event
     */
  public function updateEvent(Request $request, Event $event)
{
    // Check if the current user can edit this event
    if (Auth::id() !== $event->created_by && !Auth::user()->hasRole('admin')) {
        abort(403, 'You are not authorized to edit this event.');
    }

    $validated = $request->validate([
        'title'       => 'required|string|max:255',
        'description' => 'nullable|string',
        'event_date'  => 'required|date',
        'location'    => 'nullable|string|max:255',
        'status'      => 'required|in:pending,approved,cancelled,completed',
        'is_featured' => 'nullable|boolean',
    ]);

    try {
        // Format the date properly
        $validated['event_date'] = date('Y-m-d H:i:s', strtotime($validated['event_date']));

        // Convert checkbox to boolean
        $validated['is_featured'] = $request->boolean('is_featured');

        $event->update($validated);

        // Log the update
        \Log::info('Event updated', [
            'event_id' => $event->id,
            'updated_by' => Auth::id(),
            'changes' => $validated
        ]);

        return redirect()->route('subadmin.events.index')
                         ->with('success', 'Event updated successfully.');

    } catch (\Exception $e) {
        \Log::error('Event Update Error: ' . $e->getMessage());
        return redirect()->back()
                         ->withInput()
                         ->with('error', 'Failed to update event. Please try again.');
    }
}

    /**
     * Delete event
     */
 public function deleteEvent(Event $event)
{
    // Check if the current user can delete this event
    if (Auth::id() !== $event->created_by && !Auth::user()->hasRole('admin')) {
        abort(403, 'You are not authorized to delete this event.');
    }

    try {
        $eventTitle = $event->title;
        $event->delete();

        \Log::info('Event deleted', [
            'event_title' => $eventTitle,
            'deleted_by' => Auth::id()
        ]);

        return redirect()->route('subadmin.events.index')
                         ->with('success', 'Event deleted successfully.');

    } catch (\Exception $e) {
        \Log::error('Event Deletion Error: ' . $e->getMessage());
        return redirect()->back()
                         ->with('error', 'Failed to delete event. Please try again.');
    }
}
/**
 * Show event details
 */
public function showEvent(Event $event)
{
    $event->load(['creator']);

    // Get related events (same month or similar category)
    $relatedEvents = Event::where('id', '!=', $event->id)
        ->where(function($query) use ($event) {
            $query->whereMonth('event_date', $event->event_date->month)
                  ->orWhereYear('event_date', $event->event_date->year);
        })
        ->where('status', 'approved')
        ->take(3)
        ->get();

    // Get event statistics (if you have them)
    $stats = [
        'views' => 0, // You can implement view counting
        'registrations' => 0, // If you have registration system
        'attendees' => 0,
        'rating' => null,
    ];

    // Log view (for analytics)
    \Log::info('Event viewed', [
        'event_id' => $event->id,
        'viewer_id' => Auth::id(),
        'viewed_at' => now()
    ]);

    return view('subadmin.events.show', compact('event', 'relatedEvents', 'stats'));
}

/**
 * Cancel event
 */
public function cancelEvent(Request $request, Event $event)
{
    // Check if the current user can cancel this event
    if (Auth::id() !== $event->created_by && !Auth::user()->hasRole('admin')) {
        abort(403, 'You are not authorized to cancel this event.');
    }

    $request->validate([
        'cancel_reason' => 'nullable|string|max:500',
    ]);

    try {
        $previousStatus = $event->status;

        $event->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => Auth::id(),
            'cancel_reason' => $request->cancel_reason,
        ]);

        // Log the cancellation
        \Log::info('Event cancelled', [
            'event_id' => $event->id,
            'previous_status' => $previousStatus,
            'cancelled_by' => Auth::id(),
            'reason' => $request->cancel_reason
        ]);

        // Send notification
        NotificationService::notifyEventCancelled($event, $request->cancel_reason);

        return redirect()->route('subadmin.events.show', $event->id)
                         ->with('success', 'Event cancelled successfully.');

    } catch (\Exception $e) {
        \Log::error('Event Cancellation Error: ' . $e->getMessage());
        return redirect()->back()
                         ->withInput()
                         ->with('error', 'Failed to cancel event. Please try again.');
    }
}
    /**
     * USER MANAGEMENT SECTION
     */

    /**
     * List all users (with search and filter)
     */
    public function userManagement(Request $request)
    {
        $query = User::query()->notArchived();
        $facultyGroups = User::facultyGroups();
        $facultyKey = trim((string) $request->input('faculty', ''));

        if ($facultyKey !== '' && isset($facultyGroups[$facultyKey])) {
            $query->whereIn('role', $facultyGroups[$facultyKey]['roles']);
        } else {
            $query->whereIn('role', User::facultyRoles());
        }

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('student_id', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('role', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true)->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', 'active');
                });
            } elseif ($request->status === 'inactive') {
                $query->where(function ($q) {
                    $q->where('is_active', false)->orWhere('status', 'inactive');
                });
            } elseif ($request->status === 'pending') {
                $query->where('status', 'pending');
            } elseif ($request->status === 'suspended') {
                $query->where('status', 'suspended');
            }
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();

        // Statistics (faculty only)
        $facultyRoles = User::facultyRoles();
        $totalUsers = User::notArchived()->whereIn('role', $facultyRoles)->count();
        $activeUsers = User::notArchived()->whereIn('role', $facultyRoles)->where('is_active', true)->count();
        $inactiveUsers = User::notArchived()->whereIn('role', $facultyRoles)->where('is_active', false)->count();
        $archivedUsersCount = User::archived()->count();

        $facultyCounts = [];
        foreach ($facultyGroups as $key => $group) {
            $facultyCounts[$key] = User::notArchived()->whereIn('role', $group['roles'])->count();
        }

        // Role counts
        $roleCounts = [
            'sub_admin' => $facultyCounts['sub_admins'] ?? 0,
            'cbma_student' => $facultyCounts['students'] ?? 0,
            'instructors' => $facultyCounts['instructors'] ?? 0,
            'secretaries' => $facultyCounts['secretaries'] ?? 0,
        ];

        return view('subadmin.users.index', compact(
            'users',
            'totalUsers',
            'activeUsers',
            'inactiveUsers',
            'archivedUsersCount',
            'roleCounts',
            'facultyGroups',
            'facultyCounts',
            'facultyKey'
        ));
    }

    /**
     * Show create user form
     */
    public function createUser()
    {
        return view('subadmin.users.create');
    }

    /**
     * Store new user
     */
    public function storeUser(Request $request)
    {
        $rules = [
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'role'  => 'required|in:sub_admin,cbma_student,guest',
            'is_active' => 'nullable|boolean',
        ];

        // Role-specific fields
        if ($request->role === 'cbma_student') {
            $rules['student_id'] = 'nullable|unique:users';
        }

        $validated = $request->validate($rules);

        // Generate random password
        $password = Str::random(10);

        // Auto-generate student_id if needed
        if ($request->role === 'cbma_student' && empty($validated['student_id'])) {
            $year = now()->year;
            $lastStudent = User::whereNotNull('student_id')
                ->whereYear('created_at', $year)
                ->orderBy('id', 'desc')
                ->first();

            $next = $lastStudent
                ? intval(substr($lastStudent->student_id, -4)) + 1
                : 1;

            $validated['student_id'] = $year . str_pad($next, 4, '0', STR_PAD_LEFT);
        }

        $user = User::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'role'        => $validated['role'],
            'student_id'  => $validated['student_id'] ?? null,
            'password'    => Hash::make($password),
            'is_active'   => $validated['is_active'] ?? true,
        ]);

        // Send credentials via email (optional)
        try {
            Mail::to($user->email)->send(new SendUserCredentials($user, $password));
            $emailStatus = "Login credentials sent to {$user->email}.";
        } catch (\Exception $e) {
            \Log::error('Email sending failed: ' . $e->getMessage());
            $emailStatus = "User created but email sending failed.";
        }
      NotificationService::notifyUserCreated($user, Auth::user());
        return redirect()
            ->route('subadmin.users.index')
            ->with('success', "User created successfully. {$emailStatus}");
    }

    /**
     * Show user details
     */
    public function showUser(User $user)
    {
        $user->load('events'); // If you have events relationship
        return view('subadmin.users.show', compact('user'));
    }

    /**
     * Show edit user form
     */
    public function editUser(User $user)
    {
        return view('subadmin.users.edit', compact('user'));
    }

    /**
     * Update user profile
     */
    public function updateUser(Request $request, User $user)
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:sub_admin,cbma_student,guest'],
            'is_active' => ['nullable', 'boolean'],
            'profile_image' => ['nullable', 'image', 'max:2048'],
        ];

        // Role-specific validation
        if ($request->role === 'cbma_student') {
            $rules['student_id'] = ['nullable', Rule::unique('users')->ignore($user->id)];
        }

        $validated = $request->validate($rules);

        // Handle profile image upload
        if ($request->hasFile('profile_image')) {
            // Delete old image
            if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
                Storage::disk('public')->delete($user->profile_image);
            }

            // Store new image
            $validated['profile_image'] = $request->file('profile_image')->store('profiles', 'public');
        }

        $user->update($validated);

        return redirect()
            ->route('subadmin.users.show', $user)
            ->with('success', 'User profile updated successfully.');
    }

    /**
     * Show change password form
     */
    public function showChangePasswordForm(User $user)
    {
        return view('subadmin.users.change-password', compact('user'));
    }

    /**
     * Change user password
     */
    public function changePassword(Request $request, User $user)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()
            ->route('subadmin.users.show', $user)
            ->with('success', 'Password changed successfully.');
    }

    /**
     * Remove user profile image
     */
    public function removeUserImage(User $user)
    {
        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
            $user->update(['profile_image' => null]);
        }

        return back()->with('success', 'Profile image removed successfully.');
    }

    /**
     * Toggle user active status
     *//**
 * Toggle user active status (AJAX compatible)
 */
public function toggleUserStatus(Request $request, User $user)
{
    // Prevent toggling your own status
    if ($user->id === Auth::id()) {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot change your own status.'
            ], 400);
        }
        return back()->with('error', 'You cannot change your own status.');
    }

    $newStatus = !$user->is_active;
    $user->update(['is_active' => $newStatus]);

    $status = $newStatus ? 'activated' : 'deactivated';

    // Log the action
    \Log::info('User status toggled', [
        'user_id' => $user->id,
        'user_name' => $user->name,
        'new_status' => $newStatus,
        'changed_by' => Auth::id()
    ]);

    // Send notification if needed
    if ($newStatus) {
        NotificationService::notifyUserActivated($user, Auth::user());
    } else {
        NotificationService::notifyUserDeactivated($user, Auth::user());
    }

    if ($request->ajax() || $request->wantsJson()) {
        return response()->json([
            'success' => true,
            'message' => "User {$status} successfully.",
            'is_active' => $newStatus,
            'status_text' => $newStatus ? 'Active' : 'Inactive',
            'button_class' => $newStatus ? 'secondary' : 'success',
            'button_title' => $newStatus ? 'Deactivate' : 'Activate',
            'button_icon' => $newStatus ? 'ban' : 'check'
        ]);
    }

    return back()->with('success', "User {$status} successfully.");
}

    /**
     * Archive inactive user (replaces hard delete).
     */
    public function deleteUser(Request $request, User $user)
    {
        $result = \App\Services\UserArchiveService::archive($user, Auth::user());

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $result['ok'],
                'message' => $result['message'],
            ], $result['ok'] ? 200 : 422);
        }

        return redirect()
            ->route('subadmin.users.index')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function archivedUsers(Request $request)
    {
        $settings = \App\Models\ArchiveSetting::current();
        $days = \App\Models\ArchiveSetting::purgeAfterDays();

        $query = User::archived()->with('archivedBy')->latest('archived_at');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('subadmin.users.archive', compact('users', 'settings', 'days'));
    }

    public function restoreArchivedUser(User $user)
    {
        if (!$user->archived_at) {
            return back()->with('error', 'User is not archived.');
        }

        \App\Services\UserArchiveService::restore($user, true);

        return back()->with('success', "{$user->name} has been restored and activated.");
    }

    public function permanentlyDeleteArchivedUser(User $user)
    {
        if (!$user->archived_at) {
            return back()->with('error', 'User is not archived.');
        }

        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'You cannot permanently delete your own account.');
        }

        $name = $user->name;
        \App\Services\UserArchiveService::permanentlyDelete($user);

        return back()->with('success', "{$name} was permanently deleted.");
    }

    public function updateArchiveSettings(Request $request)
    {
        $validated = $request->validate([
            'purge_after_days' => 'required|integer|min:1|max:365',
        ]);

        $settings = \App\Models\ArchiveSetting::current();
        $settings->update([
            'purge_after_days' => $validated['purge_after_days'],
            'updated_by' => Auth::id(),
        ]);

        return back()->with('success', 'Archive retention updated to ' . $validated['purge_after_days'] . ' days.');
    }

    /**
     * Export users to CSV
     */
    public function exportUsers()
    {
        $users = User::notArchived()->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=users_' . date('Y-m-d') . '.csv',
        ];

        $callback = function() use ($users) {
            $file = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($file, [
                'ID',
                'Name',
                'Email',
                'Role',
                'Student ID',
                'Status',
                'Created At',
                'Last Login'
            ]);

            // Add data rows
            foreach ($users as $user) {
                fputcsv($file, [
                    $user->id,
                    $user->name,
                    $user->email,
                    $user->role,
                    $user->student_id,
                    $user->is_active ? 'Active' : 'Inactive',
                    $user->created_at,
                    $user->last_login_at
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bulk actions for users
     */
    public function bulkUserActions(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,archive',
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id'
        ]);

        $users = User::whereIn('id', $validated['user_ids'])->notArchived();

        switch ($validated['action']) {
            case 'activate':
                $users->update(['is_active' => true, 'status' => 'active']);
                $message = count($validated['user_ids']) . ' users activated successfully.';
                break;

            case 'deactivate':
                $users->update(['is_active' => false, 'status' => 'inactive']);
                $message = count($validated['user_ids']) . ' users deactivated successfully.';
                break;

            case 'archive':
                if (in_array(auth()->id(), $validated['user_ids'])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'You cannot archive your own account.'
                    ], 400);
                }

                $archived = 0;
                $skipped = 0;
                foreach ($users->get() as $user) {
                    $result = \App\Services\UserArchiveService::archive($user, Auth::user());
                    if ($result['ok']) {
                        $archived++;
                    } else {
                        $skipped++;
                    }
                }

                $message = "{$archived} user(s) archived.";
                if ($skipped > 0) {
                    $message .= " {$skipped} skipped (must be inactive first).";
                }
                break;
        }

        return response()->json([
            'success' => true,
            'message' => $message
        ]);
    }

    /**
     * Show user's activity log
     */
    public function userActivity(User $user)
    {
        // You can implement activity logging here
        // For now, we'll show basic info
        return view('subadmin.users.activity', compact('user'));
    }

    /**
     * Send reset password email to user
     */
    public function sendPasswordReset(User $user)
    {
        try {
            // Generate temporary password
            $tempPassword = Str::random(10);
            $user->update(['password' => Hash::make($tempPassword)]);

            // Send email with new password
            Mail::to($user->email)->send(new SendUserCredentials($user, $tempPassword));

            return back()->with('success', 'Password reset email sent successfully.');
        } catch (\Exception $e) {
            \Log::error('Password reset email failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to send password reset email.');
        }
    }


    //FAQ QUESTIONS

    /**
 * FAQ MANAGEMENT SECTION
 */

/**
 * List all FAQs
 */
public function faqManagement(Request $request)
{
    $query = Faq::with('creator');

    // Search functionality
    if ($request->has('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('question', 'like', "%{$search}%")
              ->orWhere('answer', 'like', "%{$search}%")
              ->orWhere('category', 'like', "%{$search}%");
        });
    }

    // Filter by status
    if ($request->has('status')) {
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }
    }

    // Filter by category
    if ($request->has('category') && $request->category !== 'all') {
        $query->where('category', $request->category);
    }

    $faqs = $query->ordered()->paginate(15);

    // Statistics
    $totalFaqs = Faq::count();
    $activeFaqs = Faq::where('is_active', true)->count();
    $inactiveFaqs = Faq::where('is_active', false)->count();

    // Get unique categories
    $categories = Faq::distinct()->pluck('category')->filter();

    return view('subadmin.faqs.index', compact(
        'faqs',
        'totalFaqs',
        'activeFaqs',
        'inactiveFaqs',
        'categories'
    ));
}

/**
 * Show create FAQ form
 */
public function createFaq()
{
    $categories = Faq::distinct()->pluck('category')->filter();
    return view('subadmin.faqs.create', compact('categories'));
}

/**
 * Store new FAQ
 */
   public function storeFaq(Request $request)
{
    $validated = $request->validate([
        'question' => 'required|string|max:500',
        'answer' => 'required|string',
        'category' => 'nullable|string|max:100',
        'order' => 'nullable|integer|min:0',
    ]);

    $validated['created_by'] = Auth::id();
    $validated['is_active'] = $request->has('is_active') ? 1 : 0; // FIXED
    $validated['order'] = $validated['order'] ?? 0;

    Faq::create($validated);

    return redirect()
        ->route('subadmin.faqs.index')
        ->with('success', 'FAQ created successfully.');
}
/**
 * Show FAQ details
 */
public function showFaq(Faq $faq)
{
    $faq->load('creator');
    return view('subadmin.faqs.show', compact('faq'));
}

/**
 * Show edit FAQ form
 */
public function editFaq(Faq $faq)
{
    $categories = Faq::distinct()->pluck('category')->filter();
    return view('subadmin.faqs.edit', compact('faq', 'categories'));
}

/**
 * Update FAQ
 */
public function updateFaq(Request $request, Faq $faq)
{
    $validated = $request->validate([
        'question' => 'required|string|max:500',
        'answer' => 'required|string',
        'category' => 'nullable|string|max:100',
        'order' => 'nullable|integer|min:0',
    ]);

    $validated['is_active'] = $request->has('is_active') ? 1 : 0; // FIXED
    $validated['order'] = $validated['order'] ?? 0;

    $faq->update($validated);

    return redirect()
        ->route('subadmin.faqs.index')
        ->with('success', 'FAQ updated successfully.');
}
/**
 * Toggle FAQ status
 */
public function toggleFaqStatus(Faq $faq)
{
    $faq->update(['is_active' => !$faq->is_active]);

    $status = $faq->is_active ? 'activated' : 'deactivated';

    return back()->with('success', "FAQ {$status} successfully.");
}

/**
 * Delete FAQ
 */
public function deleteFaq(Faq $faq)
{
    $faq->delete();

    return redirect()
        ->route('subadmin.faqs.index')
        ->with('success', 'FAQ deleted successfully.');
}

/**
 * Reorder FAQs
 */
public function reorderFaqs(Request $request)
{
    $validated = $request->validate([
        'faqs' => 'required|array',
        'faqs.*.id' => 'required|exists:faqs,id',
        'faqs.*.order' => 'required|integer|min:0',
    ]);

    foreach ($validated['faqs'] as $faqData) {
        Faq::where('id', $faqData['id'])->update(['order' => $faqData['order']]);
    }

    return response()->json([
        'success' => true,
        'message' => 'FAQs reordered successfully.'
    ]);
}

/**
 * Bulk actions for FAQs
 */
public function bulkFaqActions(Request $request)
{
    $validated = $request->validate([
        'action' => 'required|in:activate,deactivate,delete',
        'faq_ids' => 'required|array',
        'faq_ids.*' => 'exists:faqs,id'
    ]);

    $faqs = Faq::whereIn('id', $validated['faq_ids']);

    switch ($validated['action']) {
        case 'activate':
            $faqs->update(['is_active' => true]);
            $message = count($validated['faq_ids']) . ' FAQs activated successfully.';
            break;

        case 'deactivate':
            $faqs->update(['is_active' => false]);
            $message = count($validated['faq_ids']) . ' FAQs deactivated successfully.';
            break;

        case 'delete':
            $faqs->delete();
            $message = count($validated['faq_ids']) . ' FAQs deleted successfully.';
            break;
    }

    return response()->json([
        'success' => true,
        'message' => $message
    ]);
}




/**
 * ANNOUNCEMENT MANAGEMENT SECTION
 */

/**
 * List all announcements
 */
public function announcementManagement(Request $request)
{
    $query = Announcement::with('creator');

    // Search
    if ($request->has('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('content', 'like', "%{$search}%");
        });
    }

    // Filter by status
    if ($request->has('status')) {
        if ($request->status === 'active') {
            $query->where('is_active', true);
        } elseif ($request->status === 'inactive') {
            $query->where('is_active', false);
        }
    }

    // Filter by type
    if ($request->has('type') && $request->type !== 'all') {
        $query->where('type', $request->type);
    }

    // Filter by target audience
    if ($request->has('audience') && $request->audience !== 'all') {
        $query->where('target_audience', $request->audience);
    }

    $announcements = $query->latest()->paginate(15);

    // Statistics
    $totalAnnouncements = Announcement::count();
    $activeAnnouncements = Announcement::active()->count();
    $pinnedAnnouncements = Announcement::pinned()->count();

    return view('subadmin.announcements.index', compact(
        'announcements',
        'totalAnnouncements',
        'activeAnnouncements',
        'pinnedAnnouncements'
    ));
}

/**
 * Show create announcement form
 */
public function createAnnouncement()
{
    return view('subadmin.announcements.create');
}

/**
 * Store new announcement
 */
public function storeAnnouncement(Request $request)
{
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'content' => 'required|string',
        'type' => 'required|in:info,warning,success,danger',
        'target_audience' => 'required|in:all,working,cbma_student,guest,sub_admin',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'is_active' => 'nullable|boolean',
        'is_pinned' => 'nullable|boolean',
    ]);

    $validated['created_by'] = Auth::id();
    $validated['is_active'] = $request->input('is_active', 0);
    $validated['is_pinned'] = $request->input('is_pinned', 0);

    Announcement::create($validated);

    return redirect()
        ->route('subadmin.announcements.index')
        ->with('success', 'Announcement created successfully.');
}

/**
 * Show announcement details
 */
public function showAnnouncement(Announcement $announcement)
{
    $announcement->load('creator');
    return view('subadmin.announcements.show', compact('announcement'));
}

/**
 * Show edit announcement form
 */
public function editAnnouncement(Announcement $announcement)
{
    return view('subadmin.announcements.edit', compact('announcement'));
}

/**
 * Update announcement
 */
public function updateAnnouncement(Request $request, Announcement $announcement)
{
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'content' => 'required|string',
        'type' => 'required|in:info,warning,success,danger',
        'target_audience' => 'required|in:all,working,cbma_student,guest,sub_admin',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'is_active' => 'nullable|boolean',
        'is_pinned' => 'nullable|boolean',
    ]);

    $validated['is_active'] = $request->input('is_active', 0);
    $validated['is_pinned'] = $request->input('is_pinned', 0);

    $announcement->update($validated);

    return redirect()
        ->route('subadmin.announcements.index')
        ->with('success', 'Announcement updated successfully.');
}

/**
 * Toggle announcement status
 */
public function toggleAnnouncementStatus(Announcement $announcement)
{
    $announcement->update(['is_active' => !$announcement->is_active]);

    $status = $announcement->is_active ? 'activated' : 'deactivated';

    return back()->with('success', "Announcement {$status} successfully.");
}

/**
 * Toggle pin status
 */
public function toggleAnnouncementPin(Announcement $announcement)
{
    $announcement->update(['is_pinned' => !$announcement->is_pinned]);

    $status = $announcement->is_pinned ? 'pinned' : 'unpinned';

    return back()->with('success', "Announcement {$status} successfully.");
}

/**
 * Delete announcement
 */
public function deleteAnnouncement(Announcement $announcement)
{
    $announcement->delete();

    return redirect()
        ->route('subadmin.announcements.index')
        ->with('success', 'Announcement deleted successfully.');
}

/**
 * Bulk actions for announcements
 */
public function bulkAnnouncementActions(Request $request)
{
    $validated = $request->validate([
        'action' => 'required|in:activate,deactivate,pin,unpin,delete',
        'announcement_ids' => 'required|array',
        'announcement_ids.*' => 'exists:announcements,id'
    ]);

    $announcements = Announcement::whereIn('id', $validated['announcement_ids']);

    switch ($validated['action']) {
        case 'activate':
            $announcements->update(['is_active' => true]);
            $message = count($validated['announcement_ids']) . ' announcements activated.';
            break;

        case 'deactivate':
            $announcements->update(['is_active' => false]);
            $message = count($validated['announcement_ids']) . ' announcements deactivated.';
            break;

        case 'pin':
            $announcements->update(['is_pinned' => true]);
            $message = count($validated['announcement_ids']) . ' announcements pinned.';
            break;

        case 'unpin':
            $announcements->update(['is_pinned' => false]);
            $message = count($validated['announcement_ids']) . ' announcements unpinned.';
            break;

        case 'delete':
            $announcements->delete();
            $message = count($validated['announcement_ids']) . ' announcements deleted.';
            break;
    }

    return response()->json([
        'success' => true,
        'message' => $message
    ]);
}
   /**
 * List all franchise applications
 */
public function franchiseApplications(Request $request)
{
    // Start the query
    $query = FranchiseApplication::query()->with(['user', 'reviewer']);

    // Search functionality
    if ($request->filled('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('full_name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('business_name', 'like', "%{$search}%")
              ->orWhere('preferred_franchise_name', 'like', "%{$search}%")
              ->orWhere('preferred_locations', 'like', "%{$search}%");
        });
    }

    // Filter by status
    if ($request->filled('status') && $request->status !== 'all') {
        $query->where('status', $request->status);
    }

    // Filter by franchise type
    if ($request->filled('franchise_type') && $request->franchise_type !== 'all') {
        $query->where('franchise_type', $request->franchise_type);
    }

    // Filter by employment status
    if ($request->filled('employment_status') && $request->employment_status !== 'all') {
        $query->where('employment_status', $request->employment_status);
    }

    // Filter by date range
    if ($request->filled('date_from')) {
        $query->whereDate('created_at', '>=', $request->date_from);
    }
    if ($request->filled('date_to')) {
        $query->whereDate('created_at', '<=', $request->date_to);
    }

    // Get paginated results
    $applications = $query->latest()->paginate(15)->withQueryString();

    // Statistics
    $stats = [
        'total_applications' => FranchiseApplication::count(),
        'pending_applications' => FranchiseApplication::where('status', 'pending')->count(),
        'under_review' => FranchiseApplication::where('status', 'under_review')->count(),
        'approved_applications' => FranchiseApplication::where('status', 'approved')->count(),
        'rejected_applications' => FranchiseApplication::where('status', 'rejected')->count(),
        'more_info_required' => FranchiseApplication::where('status', 'more_info_required')->count(),
        'new_today' => FranchiseApplication::whereDate('created_at', today())->count(),
    ];

    // Get unique franchise types for filter
    $franchiseTypes = FranchiseApplication::distinct()
        ->whereNotNull('franchise_type')
        ->pluck('franchise_type')
        ->filter()
        ->values()
        ->toArray();

    // Debug: Check what we're sending to the view
    \Log::info('Franchise applications count: ' . $applications->count());
    \Log::info('Stats: ', $stats);
    \Log::info('Franchise types: ', $franchiseTypes);

    // Return the view with ALL required variables
    return view('subadmin.franchise.applications', [
        'applications' => $applications,
        'stats' => $stats,
        'franchiseTypes' => $franchiseTypes
    ]);
}

    /**
     * Show franchise application details
     */
    public function showFranchiseApplication(FranchiseApplication $application)
    {
        $application->load(['user', 'reviewer']);

        // Load similar applications from same user
        $userApplications = FranchiseApplication::where('user_id', $application->user_id)
            ->where('id', '!=', $application->id)
            ->latest()
            ->get();

        // Get documents
        $documents = $application->documents ?? [];
    $stats = [
        'total_applications' => FranchiseApplication::count(),
        'pending_applications' => FranchiseApplication::where('status', 'pending')->count(),
        'under_review' => FranchiseApplication::where('status', 'under_review')->count(),
        'approved_applications' => FranchiseApplication::where('status', 'approved')->count(),
        'rejected_applications' => FranchiseApplication::where('status', 'rejected')->count(),
        'more_info_required' => FranchiseApplication::where('status', 'more_info_required')->count(),
        'new_today' => FranchiseApplication::whereDate('created_at', today())->count(),
    ];
        return view('subadmin.franchise.show', compact(
            'application',
            'userApplications',
            'documents',
            'stats'
        ));
    }

    /**
     * Start review process
     */
    public function startReview(FranchiseApplication $application)
    {
        // Check if application can be reviewed
        if (!$application->isPending()) {
            return back()->with('error', 'This application cannot be reviewed at this time.');
        }

        $application->update([
            'status' => 'under_review',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Application marked as under review.');
    }

    /**
     * Approve franchise application
     */
    public function approveApplication(Request $request, FranchiseApplication $application)
    {
        $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        // Check if application can be approved
        if (!$application->isPending() && !$application->status == 'under_review') {
            return back()->with('error', 'This application cannot be approved at this time.');
        }

        DB::transaction(function () use ($application, $request) {
            // Update application
            $application->update([
                'status' => 'approved',
                'admin_notes' => $request->admin_notes,
                'approved_at' => now(),
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
            NotificationService::notifyFranchiseApplicationStatus($application, 'approved', $request->admin_notes);

            // MOP unlock waits for Super Admin to provision a business account.
            $this->sendApplicationStatusEmail($application, 'approved');
        });

        return redirect()
            ->route('subadmin.franchise.applications')
            ->with('success', 'Franchise application approved. Super Admin can provision a business account.');
    }

    /**
     * Reject franchise application
     */
    public function rejectApplication(Request $request, FranchiseApplication $application)
    {
        $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        // Check if application can be rejected
        if (!$application->isPending() && !$application->status == 'under_review') {
            return back()->with('error', 'This application cannot be rejected at this time.');
        }

        $application->update([
            'status' => 'rejected',
            'admin_notes' => $request->admin_notes,
            'rejected_at' => now(),
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);
   NotificationService::notifyFranchiseApplicationStatus($application, 'rejected', $request->admin_notes);
        // Send rejection notification
        $this->sendApplicationStatusEmail($application, 'rejected');

        return back()->with('success', 'Franchise application rejected successfully.');
    }

    /**
     * Request more information
     */
    public function requestMoreInfo(Request $request, FranchiseApplication $application)
    {
        $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        $application->update([
            'status' => 'more_info_required',
            'admin_notes' => $request->admin_notes,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        // Send notification
        $this->sendApplicationStatusEmail($application, 'more_info_required');

        return back()->with('success', 'Request for more information sent to applicant.');
    }

    /**
     * Download application documents
     */
    // public function downloadDocument(FranchiseApplication $application, $documentType)
    // {
    //     $documents = $application->documents ?? [];

    //     if (!isset($documents[$documentType])) {
    //         abort(404, 'Document not found.');
    //     }

    //     $path = $documents[$documentType];

    //     if (!Storage::disk('public')->exists($path)) {
    //         abort(404, 'File not found.');
    //     }

    //     return Storage::disk('public')->download($path);
    // }

    /**
     * View application documents
     */
    public function viewDocument(FranchiseApplication $application, $documentType)
    {
        $documents = $application->documents ?? [];

        if (!isset($documents[$documentType])) {
            abort(404, 'Document not found.');
        }

        $path = $documents[$documentType];
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        if (!Storage::disk('public')->exists($path)) {
            abort(404, 'File not found.');
        }

        // For images, show in browser
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
            $file = Storage::disk('public')->get($path);
            return response($file, 200)->header('Content-Type', 'image/' . $extension);
        }

        // For PDFs, show in browser
        if ($extension === 'pdf') {
            $file = Storage::disk('public')->get($path);
            return response($file, 200)->header('Content-Type', 'application/pdf');
        }

        // For other files, force download
        return Storage::disk('public')->download($path);
    }

    /**
     * Send email notification for application status
     */
    private function sendApplicationStatusEmail(FranchiseApplication $application, $status)
    {
        try {
            $user = $application->user;

            $data = [
                'application' => $application,
                'status' => $status,
                'admin_notes' => $application->admin_notes,
            ];

            Mail::to($user->email)->send(new FranchiseApplicationStatus($data));

        } catch (\Exception $e) {
            \Log::error('Failed to send franchise application email: ' . $e->getMessage());
        }
    }

    /**
     * Bulk actions for franchise applications
     */
   public function bulkFranchiseActions(Request $request)
{
    $validated = $request->validate([
        'action' => 'required|in:approve,reject,start_review,delete',
        'application_ids' => 'required|array',
        'application_ids.*' => 'exists:franchise_applications,id',
        'admin_notes' => 'nullable|string|max:1000',
    ]);

    $applications = FranchiseApplication::whereIn('id', $validated['application_ids']);

    $message = '';

    DB::transaction(function () use ($validated, $applications, &$message) {
        switch ($validated['action']) {

            case 'approve':
                $applications->update([
                    'status' => 'approved',
                    'admin_notes' => $validated['admin_notes'] ?? null,
                    'approved_at' => now(),
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ]);

                foreach ($applications->get() as $app) {
                    NotificationService::notifyFranchiseApplicationStatus($app, 'approved', $validated['admin_notes'] ?? null);
                    $this->sendApplicationStatusEmail($app, 'approved');
                }

                $message = count($validated['application_ids']) . ' applications approved. Super Admin can provision business accounts.';
                break;

            case 'reject':
                $applications->update([
                    'status' => 'rejected',
                    'admin_notes' => $validated['admin_notes'] ?? null,
                    'rejected_at' => now(),
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ]);

                foreach ($applications->get() as $app) {
                    $this->sendApplicationStatusEmail($app, 'rejected');
                }

                $message = count($validated['application_ids']) . ' applications rejected.';
                break;

            case 'start_review':
                $applications->update([
                    'status' => 'under_review',
                    'reviewed_by' => Auth::id(),
                    'reviewed_at' => now(),
                ]);

                $message = count($validated['application_ids']) . ' applications marked as under review.';
                break;

            case 'delete':
                $applications->get()->each(function ($app) {
                    if ($app->documents) {
                        foreach ($app->documents as $documentPath) {
                            Storage::disk('public')->delete($documentPath);
                        }
                    }
                });

                $applications->delete();

                $message = count($validated['application_ids']) . ' applications deleted.';
                break;
        }
    });

    return response()->json([
        'success' => true,
        'message' => $message
    ]);
}


    /**
     * Export franchise applications to Excel/CSV
     */
    public function exportFranchiseApplications(Request $request)
    {
        $applications = FranchiseApplication::with('user')
            ->when($request->status && $request->status !== 'all', function($q) use ($request) {
                return $q->where('status', $request->status);
            })
            ->when($request->date_from, function($q) use ($request) {
                return $q->whereDate('created_at', '>=', $request->date_from);
            })
            ->when($request->date_to, function($q) use ($request) {
                return $q->whereDate('created_at', '<=', $request->date_to);
            })
            ->latest()
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=franchise_applications_' . date('Y-m-d') . '.csv',
        ];

        $callback = function() use ($applications) {
            $file = fopen('php://output', 'w');

            // Add UTF-8 BOM for Excel compatibility
            fwrite($file, "\xEF\xBB\xBF");

            // Add CSV headers
            fputcsv($file, [
                'Application ID',
                'Applicant Name',
                'Email',
                'Phone',
                'Business Name',
                'Franchise Name',
                'Franchise Type',
                'Preferred Locations',
                'Investment Capacity',
                'Employment Status',
                'Status',
                'Submitted Date',
                'Reviewed Date',
                'Reviewed By',
                'Admin Notes'
            ]);

            // Add data rows
            foreach ($applications as $app) {
                fputcsv($file, [
                    $app->id,
                    $app->full_name,
                    $app->email,
                    $app->phone,
                    $app->business_name,
                    $app->preferred_franchise_name,
                    ucfirst($app->franchise_type),
                    $app->preferred_locations,
                    '₱' . number_format($app->investment_capacity, 2),
                    ucfirst(str_replace('_', ' ', $app->employment_status)),
                    ucfirst(str_replace('_', ' ', $app->status)),
                    $app->created_at->format('Y-m-d H:i'),
                    $app->reviewed_at ? $app->reviewed_at->format('Y-m-d H:i') : 'N/A',
                    $app->reviewer ? $app->reviewer->name : 'N/A',
                    $app->admin_notes ?: 'N/A'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Franchise Dashboard Statistics
     */
    public function franchiseDashboard()
    {
           $stats = [
        'total_applications' => FranchiseApplication::count(),
        'pending_applications' => FranchiseApplication::where('status', 'pending')->count(),
        'under_review' => FranchiseApplication::where('status', 'under_review')->count(),
        'approved_applications' => FranchiseApplication::where('status', 'approved')->count(),
        'rejected_applications' => FranchiseApplication::where('status', 'rejected')->count(),
        'more_info_required' => FranchiseApplication::where('status', 'more_info_required')->count(),
        'new_today' => FranchiseApplication::whereDate('created_at', today())->count(),
    ];

        // Recent applications (last 5)
        $recentApplications = FranchiseApplication::with('user')
            ->latest()
            ->take(5)
            ->get();

        // Applications needing attention
        $attentionNeeded = FranchiseApplication::whereIn('status', ['pending', 'under_review', 'more_info_required'])
            ->with('user')
            ->latest()
            ->take(5)
            ->get();

        // Status distribution
        $statusDistribution = FranchiseApplication::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status');

        // Monthly applications for current year
        $monthlyApplications = FranchiseApplication::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        // Franchise type distribution
        $franchiseTypeDistribution = FranchiseApplication::selectRaw('franchise_type, COUNT(*) as count')
            ->groupBy('franchise_type')
            ->get()
            ->pluck('count', 'franchise_type');

        $people = User::peopleOverviewCounts();

        return view('subadmin.franchise.dashboard', compact(
            'people',
            'stats',
            'recentApplications',
            'attentionNeeded',
            'statusDistribution',
            'monthlyApplications',
            'franchiseTypeDistribution'
        ));
    }
    /**
 * DOCUMENT MANAGEMENT SECTION
 */

// Add this constant at the top of your SubAdminController class
private const ALL_ROLES = [
    'admin',
    'cbma_student',
    'instructor_admin',
    'super_admin',
    'secretary',
    'guest',
    'working',
    'non_working',
    'sub_admin',
    'all'
];

/**
 * List all documents with enhanced filtering
 */
public function documentManagement(Request $request)
{
    $query = Document::with('uploader');

    // Search functionality
    if ($request->has('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('file_name', 'like', "%{$search}%")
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

    // Filter by status
    if ($request->has('status') && $request->status !== 'all') {
        if ($request->status === 'published') {
            $query->where('is_published', true);
        } elseif ($request->status === 'unpublished') {
            $query->where('is_published', false);
        } elseif ($request->status === 'featured') {
            $query->where('is_featured', true);
        } elseif ($request->status === 'not_featured') {
            $query->where('is_featured', false);
        }
    }

    // Filter by viewable role
    if ($request->has('viewable_role') && $request->viewable_role !== 'all') {
        if ($request->viewable_role === 'all_access') {
            $query->whereJsonContains('viewable_by', 'all');
        } else {
            $query->whereJsonContains('viewable_by', $request->viewable_role);
        }
    }

    // Filter by uploader
    if ($request->has('uploader_id') && $request->uploader_id !== 'all') {
        $query->where('uploaded_by', $request->uploader_id);
    }

    // Filter by date range
    if ($request->filled('date_from')) {
        $query->whereDate('created_at', '>=', $request->date_from);
    }
    if ($request->filled('date_to')) {
        $query->whereDate('created_at', '<=', $request->date_to);
    }

    // Sort options
    $sortOptions = [
        'latest' => ['created_at', 'desc'],
        'oldest' => ['created_at', 'asc'],
        'title_asc' => ['title', 'asc'],
        'title_desc' => ['title', 'desc'],
        'downloads_desc' => ['download_count', 'desc'],
        'downloads_asc' => ['download_count', 'asc'],
        'size_desc' => ['file_size', 'desc'],
        'size_asc' => ['file_size', 'asc'],
    ];

    $sort = $request->get('sort', 'latest');
    if (isset($sortOptions[$sort])) {
        $query->orderBy($sortOptions[$sort][0], $sortOptions[$sort][1]);
    } else {
        $query->latest();
    }

    $documents = $query->paginate(15)->withQueryString();

    // Statistics
    $stats = [
        'total_documents' => Document::count(),
        'published_documents' => Document::where('is_published', true)->count(),
        'unpublished_documents' => Document::where('is_published', false)->count(),
        'featured_documents' => Document::where('is_featured', true)->count(),
        'total_downloads' => Document::sum('download_count'),
        'total_views' => Document::sum('view_count'),
        'avg_downloads' => Document::avg('download_count') ?? 0,
    ];

    // Get unique categories and file types for filters
    $categories = Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category');
    $fileTypes = Document::distinct()->whereNotNull('file_type')->orderBy('file_type')->pluck('file_type');

    // Get all roles for filtering (except 'all')
    $filterRoles = array_diff(self::ALL_ROLES, ['all']);

    // Get uploaders for filtering
    $uploaders = \App\Models\User::whereIn('role', \App\Models\User::expandRoles(['admin', 'sub_admin', 'super_admin']))
        ->orWhereHas('uploadedDocuments')
        ->orderBy('name')
        ->get(['id', 'name', 'role']);

    // Role-based document counts
    $roleCounts = [];
    foreach ($filterRoles as $role) {
        if ($role === 'all_access') continue;
        $roleCounts[$role] = Document::whereJsonContains('viewable_by', $role)->count();
    }

    return view('subadmin.documents.index', compact(
        'documents',
        'stats',
        'categories',
        'fileTypes',
        'filterRoles',
        'uploaders',
        'roleCounts'
    ));
}

/**
 * Show create document form
 */
public function createDocument()
{
    $categories = Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category');
    $userRoles = self::ALL_ROLES;

    return view('subadmin.documents.create', compact('categories', 'userRoles'));
}

/**
 * Store new document
 */
/**
 * Store new document
 */
public function storeDocument(Request $request)
{
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'category' => 'nullable|string|max:100',
        'file' => 'required|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,rar,jpg,jpeg,png,gif,odt,ods|max:51200', // Max 50MB
        'viewable_by' => 'required|array|min:1',
        'viewable_by.*' => 'in:' . implode(',', self::ALL_ROLES),
        'is_published' => 'nullable|boolean',
        'is_featured' => 'nullable|boolean',
        'requires_login' => 'nullable|boolean',
        'password' => 'nullable|string|min:6|max:100',
        'expires_at' => 'nullable|date|after:now',
    ]);

    // Handle file upload
    if ($request->hasFile('file')) {
        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        // Generate unique filename
        $fileName = time() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;

        // Store file
        $path = $file->storeAs('documents', $fileName, 'public');

        // Prepare data
        $documentData = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'file_path' => $path,
            'file_name' => $originalName,
            'file_type' => $extension,
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
            'viewable_by' => json_encode(array_unique($validated['viewable_by'])),
            'is_published' => $request->boolean('is_published'),
            'is_featured' => $request->boolean('is_featured'),
            'requires_login' => $request->boolean('requires_login'),
            'password' => $request->filled('password') ? Hash::make($validated['password']) : null,
            'expires_at' => $validated['expires_at'] ?? null,
            'view_count' => 0,
            'download_count' => 0,
        ];

        // Create the document first
        $document = Document::create($documentData);
NotificationService::notifyDocumentUploaded($document);
        // Log activity - FIXED: Pass the document model instance, not the array
        \Log::info('Document created: ' . $document->title . ' by user: ' . Auth::id());

        return redirect()
            ->route('subadmin.documents.index')
            ->with('success', 'Document uploaded successfully.');
    }

    return back()->with('error', 'File upload failed.');
}

/**
 * Show document details
 */
public function showDocument(Document $document)
{
    $document->load(['uploader', 'views.user', 'downloads.user']);

    // Get view statistics
    $viewStats = [
        'total_views' => $document->views()->count(),
        'unique_views' => $document->views()->distinct('user_id')->count('user_id'),
        'today_views' => $document->views()->whereDate('created_at', today())->count(),
        'downloads_today' => $document->downloads()->whereDate('created_at', today())->count(),
    ];

    // Get recent activity
    $recentActivity = $document->views()
        ->with('user')
        ->orderBy('created_at', 'desc')
        ->take(10)
        ->get()
        ->merge($document->downloads()
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get())
        ->sortByDesc('created_at')
        ->take(10);

    // Get role access statistics
    $roleAccess = [];
    $viewableRoles = json_decode($document->viewable_by, true) ?? [];
    foreach ($viewableRoles as $role) {
        if ($role === 'all') {
            $roleAccess['all'] = 'All Users';
            continue;
        }

        $userCount = \App\Models\User::where('role', $role)->count();
        $accessCount = $document->views()->whereHas('user', function($q) use ($role) {
            $q->where('role', $role);
        })->count();

        $roleAccess[$role] = [
            'name' => ucfirst(str_replace('_', ' ', $role)),
            'user_count' => $userCount,
            'access_count' => $accessCount,
            'access_percentage' => $userCount > 0 ? round(($accessCount / $userCount) * 100, 1) : 0,
        ];
    }

    return view('subadmin.documents.show', compact(
        'document',
        'viewStats',
        'recentActivity',
        'roleAccess'
    ));
}

/**
 * Show edit document form
 */
public function editDocument(Document $document)
{
    $categories = Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category');
    $userRoles = self::ALL_ROLES;

    return view('subadmin.documents.edit', compact('document', 'categories', 'userRoles'));
}

/**
 * Update document
 */
public function updateDocument(Request $request, Document $document)
{
    $validated = $request->validate([
        'title' => 'required|string|max:255',
        'description' => 'nullable|string',
        'category' => 'nullable|string|max:100',
        'file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,csv,txt,zip,rar,jpg,jpeg,png,gif,odt,ods|max:51200',
        'viewable_by' => 'required|array|min:1',
        'viewable_by.*' => 'in:' . implode(',', self::ALL_ROLES),
        'is_published' => 'nullable|boolean',
        'is_featured' => 'nullable|boolean',
        'requires_login' => 'nullable|boolean',
        'password' => 'nullable|string|min:6|max:100',
        'expires_at' => 'nullable|date|after:now',
        'remove_password' => 'nullable|boolean',
    ]);

    // Handle new file upload if provided
    if ($request->hasFile('file')) {
        // Delete old file
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());

        $fileName = time() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
        $path = $file->storeAs('documents', $fileName, 'public');

        $validated['file_path'] = $path;
        $validated['file_name'] = $originalName;
        $validated['file_type'] = $extension;
        $validated['file_size'] = $file->getSize();
    }

    // Handle password
    if ($request->boolean('remove_password')) {
        $validated['password'] = null;
    } elseif ($request->filled('password')) {
        $validated['password'] = Hash::make($validated['password']);
    } else {
        // Keep existing password
        unset($validated['password']);
    }

    $validated['viewable_by'] = json_encode(array_unique($validated['viewable_by']));
    $validated['is_published'] = $request->boolean('is_published');
    $validated['is_featured'] = $request->boolean('is_featured');
    $validated['requires_login'] = $request->boolean('requires_login');

    // Handle expiration
    if (empty($validated['expires_at'])) {
        $validated['expires_at'] = null;
    }

    $document->update($validated);

    // Log activity
    activity()
        ->causedBy(Auth::user())
        ->performedOn($document)
        ->log('updated document: ' . $document->title);

    return redirect()
        ->route('subadmin.documents.index')
        ->with('success', 'Document updated successfully.');
}

/**
 * Delete document
 */
public function deleteDocument(Document $document)
{
    // Store document info for logging
    $documentTitle = $document->title;

    // Delete file from storage
    if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
        Storage::disk('public')->delete($document->file_path);
    }

    $document->delete();

    // Log activity
    activity()
        ->causedBy(Auth::user())
        ->withProperties(['title' => $documentTitle])
        ->log('deleted document');

    return redirect()
        ->route('subadmin.documents.index')
        ->with('success', 'Document deleted successfully.');
}

/**
 * Download document (admin view)
 */
public function downloadDocument(Document $document)
{
    if (!Storage::disk('public')->exists($document->file_path)) {
        abort(404, 'File not found.');
    }

    // Increment download count
    $document->increment('download_count');

    // Log download
    \App\Models\DocumentDownload::create([
        'document_id' => $document->id,
        'user_id' => Auth::id(),
        'ip_address' => request()->ip(),
        'user_agent' => request()->userAgent(),
    ]);

    return Storage::disk('public')->download($document->file_path, $document->file_name);
}

/**
 * View document in browser (admin view)
 */
public function viewDocuments(Document $document)
{
    if (!Storage::disk('public')->exists($document->file_path)) {
        abort(404, 'File not found.');
    }

    $path = $document->file_path;
    $file = Storage::disk('public')->get($path);

    // Increment view count
    $document->increment('view_count');

    // Log view
    \App\Models\DocumentView::create([
        'document_id' => $document->id,
        'user_id' => Auth::id(),
        'ip_address' => request()->ip(),
        'user_agent' => request()->userAgent(),
    ]);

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
 * Toggle document status
 */
public function toggleDocumentStatus(Document $document)
{
    $newStatus = !$document->is_published;
    $document->update(['is_published' => $newStatus]);

    // Log activity
    $status = $newStatus ? 'published' : 'unpublished';
    activity()
        ->causedBy(Auth::user())
        ->performedOn($document)
        ->log("{$status} document: {$document->title}");

    return back()->with('success', "Document {$status} successfully.");
}

/**
 * Toggle featured status
 */
public function toggleDocumentFeatured(Document $document)
{
    $newStatus = !$document->is_featured;
    $document->update(['is_featured' => $newStatus]);

    // Log activity
    $status = $newStatus ? 'featured' : 'unfeatured';
    activity()
        ->causedBy(Auth::user())
        ->performedOn($document)
        ->log("{$status} document: {$document->title}");

    return back()->with('success', "Document {$status} successfully.");
}

/**
 * Bulk actions for documents
 */
public function bulkDocumentActions(Request $request)
{
    $validated = $request->validate([
        'action' => 'required|in:publish,unpublish,feature,unfeature,delete,change_category,change_role',
        'document_ids' => 'required|array',
        'document_ids.*' => 'exists:documents,id',
        'category' => 'required_if:action,change_category|nullable|string|max:100',
        'role' => 'required_if:action,change_role|nullable|in:' . implode(',', array_diff(self::ALL_ROLES, ['all'])),
        'add_remove' => 'required_if:action,change_role|nullable|in:add,remove',
    ]);

    $documents = Document::whereIn('id', $validated['document_ids']);
    $count = count($validated['document_ids']);
    $message = '';

    switch ($validated['action']) {
        case 'publish':
            $documents->update(['is_published' => true]);
            $message = "{$count} document(s) published.";
            break;

        case 'unpublish':
            $documents->update(['is_published' => false]);
            $message = "{$count} document(s) unpublished.";
            break;

        case 'feature':
            $documents->update(['is_featured' => true]);
            $message = "{$count} document(s) featured.";
            break;

        case 'unfeature':
            $documents->update(['is_featured' => false]);
            $message = "{$count} document(s) unfeatured.";
            break;

        case 'change_category':
            $documents->update(['category' => $validated['category']]);
            $message = "{$count} document(s) category updated to '{$validated['category']}'.";
            break;

        case 'change_role':
            $documents->get()->each(function ($doc) use ($validated) {
                $viewableBy = json_decode($doc->viewable_by, true) ?? [];

                if ($validated['add_remove'] === 'add') {
                    if (!in_array($validated['role'], $viewableBy)) {
                        $viewableBy[] = $validated['role'];
                    }
                } else {
                    $viewableBy = array_diff($viewableBy, [$validated['role']]);
                }

                $doc->update(['viewable_by' => json_encode(array_unique($viewableBy))]);
            });
            $action = $validated['add_remove'] === 'add' ? 'added to' : 'removed from';
            $message = "{$count} document(s) {$action} role '{$validated['role']}'.";
            break;

        case 'delete':
            // Delete files from storage
            $documents->get()->each(function ($doc) {
                if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
                    Storage::disk('public')->delete($doc->file_path);
                }
            });

            $documents->delete();
            $message = "{$count} document(s) deleted.";
            break;
    }

    // Log bulk action
    activity()
        ->causedBy(Auth::user())
        ->withProperties([
            'action' => $validated['action'],
            'count' => $count,
            'document_ids' => $validated['document_ids']
        ])
        ->log("bulk document action: {$validated['action']}");

    return response()->json([
        'success' => true,
        'message' => $message
    ]);
}

/**
 * Get document statistics with role-based analytics
 */
public function documentStatistics()
{
    // Basic statistics
    $stats = [
        'total_documents' => Document::count(),
        'published_documents' => Document::where('is_published', true)->count(),
        'unpublished_documents' => Document::where('is_published', false)->count(),
        'featured_documents' => Document::where('is_featured', true)->count(),
        'total_downloads' => Document::sum('download_count'),
        'total_views' => Document::sum('view_count'),
        'avg_downloads_per_doc' => round(Document::avg('download_count') ?? 0, 2),
        'avg_views_per_doc' => round(Document::avg('view_count') ?? 0, 2),
        'documents_with_password' => Document::whereNotNull('password')->count(),
        'expired_documents' => Document::where('expires_at', '<', now())->count(),
    ];

    // File type distribution
    $fileTypeDistribution = Document::selectRaw('file_type, COUNT(*) as count')
        ->groupBy('file_type')
        ->orderByDesc('count')
        ->get()
        ->map(function($item) use ($stats) {
            $item->percentage = $stats['total_documents'] > 0
                ? round(($item->count / $stats['total_documents']) * 100, 1)
                : 0;
            return $item;
        });

    // Category distribution
    $categoryDistribution = Document::selectRaw('category, COUNT(*) as count')
        ->whereNotNull('category')
        ->groupBy('category')
        ->orderByDesc('count')
        ->take(10)
        ->get();

    // Monthly uploads for current year
    $monthlyUploads = Document::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
        ->whereYear('created_at', now()->year)
        ->groupBy('month')
        ->orderBy('month')
        ->get()
        ->map(function($item) {
            $item->month_name = DateTime::createFromFormat('!m', $item->month)->format('F');
            return $item;
        });

    // Monthly downloads for current year
    $monthlyDownloads = Document::selectRaw('MONTH(created_at) as month, SUM(download_count) as total_downloads')
        ->whereYear('created_at', now()->year)
        ->groupBy('month')
        ->orderBy('month')
        ->get();

    // Top downloaded documents
    $topDownloads = Document::with('uploader')
        ->orderBy('download_count', 'desc')
        ->take(10)
        ->get();

    // Top viewed documents
    $topViews = Document::with('uploader')
        ->orderBy('view_count', 'desc')
        ->take(10)
        ->get();

    // Role-based statistics
    $roleStats = [];
    $roles = array_diff(self::ALL_ROLES, ['all']);

    foreach ($roles as $role) {
        $documents = Document::whereJsonContains('viewable_by', $role);
        $total = $documents->count();
        $published = $documents->where('is_published', true)->count();

        $roleStats[$role] = [
            'total' => $total,
            'published' => $published,
            'unpublished' => $total - $published,
            'featured' => $documents->where('is_featured', true)->count(),
            'avg_downloads' => $total > 0 ? round($documents->avg('download_count'), 1) : 0,
            'total_downloads' => $documents->sum('download_count'),
            'percentage_of_total' => $stats['total_documents'] > 0
                ? round(($total / $stats['total_documents']) * 100, 1)
                : 0,
        ];
    }

    // Uploader statistics
    $uploaderStats = \App\Models\User::withCount(['uploadedDocuments as total_documents',
        'uploadedDocuments as published_documents' => function($q) {
            $q->where('is_published', true);
        },
        'uploadedDocuments as total_downloads' => function($q) {
            $q->select(DB::raw('SUM(download_count)'));
        }
    ])
    ->whereHas('uploadedDocuments')
    ->orderByDesc('total_documents')
    ->take(10)
    ->get();

    // Recent activity
    $recentActivity = \App\Models\DocumentView::with(['document', 'user'])
        ->unionAll(
            \App\Models\DocumentDownload::with(['document', 'user'])->select('*')
        )
        ->orderBy('created_at', 'desc')
        ->take(20)
        ->get();

    return view('subadmin.documents.statistics', compact(
        'stats',
        'fileTypeDistribution',
        'categoryDistribution',
        'monthlyUploads',
        'monthlyDownloads',
        'topDownloads',
        'topViews',
        'roleStats',
        'uploaderStats',
        'recentActivity'
    ));
}

/**
 * Export documents to CSV
 */
public function exportDocuments(Request $request)
{
    $query = Document::with('uploader');

    // Apply filters if any
    if ($request->has('status') && $request->status !== 'all') {
        if ($request->status === 'published') {
            $query->where('is_published', true);
        } elseif ($request->status === 'unpublished') {
            $query->where('is_published', false);
        }
    }

    if ($request->has('category') && $request->category !== 'all') {
        $query->where('category', $request->category);
    }

    $documents = $query->get();

    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'attachment; filename=documents_export_' . date('Y-m-d_H-i') . '.csv',
        'Pragma' => 'no-cache',
        'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        'Expires' => '0',
    ];

    $callback = function() use ($documents) {
        $file = fopen('php://output', 'w');

        // Add UTF-8 BOM for Excel compatibility
        fwrite($file, "\xEF\xBB\xBF");

        // Headers
        fputcsv($file, [
            'ID',
            'Title',
            'Description',
            'Category',
            'File Name',
            'File Type',
            'File Size (KB)',
            'Viewable By',
            'Published',
            'Featured',
            'Requires Login',
            'Expires At',
            'Uploaded By',
            'Upload Date',
            'Total Views',
            'Total Downloads',
            'Last Viewed',
            'Last Downloaded',
        ]);

        // Data rows
        foreach ($documents as $doc) {
            $viewableBy = json_decode($doc->viewable_by, true);
            $viewableByStr = is_array($viewableBy) ? implode(', ', $viewableBy) : $viewableBy;

            fputcsv($file, [
                $doc->id,
                $doc->title,
                $doc->description ?? '',
                $doc->category ?? '',
                $doc->file_name,
                strtoupper($doc->file_type),
                round($doc->file_size / 1024, 2),
                $viewableByStr,
                $doc->is_published ? 'Yes' : 'No',
                $doc->is_featured ? 'Yes' : 'No',
                $doc->requires_login ? 'Yes' : 'No',
                $doc->expires_at ? $doc->expires_at->format('Y-m-d H:i:s') : '',
                $doc->uploader->name ?? 'Unknown',
                $doc->created_at->format('Y-m-d H:i:s'),
                $doc->view_count,
                $doc->download_count,
                $doc->last_viewed_at ? $doc->last_viewed_at->format('Y-m-d H:i:s') : 'Never',
                $doc->last_downloaded_at ? $doc->last_downloaded_at->format('Y-m-d H:i:s') : 'Never',
            ]);
        }

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}

/**
 * Clone a document
 */
public function cloneDocument(Document $document)
{
    try {
        $newDocument = $document->replicate();
        $newDocument->title = $document->title . ' (Copy)';
        $newDocument->download_count = 0;
        $newDocument->view_count = 0;
        $newDocument->uploaded_by = Auth::id();
        $newDocument->created_at = now();
        $newDocument->updated_at = now();

        // Generate new filename
        $extension = pathinfo($document->file_name, PATHINFO_EXTENSION);
        $newFileName = time() . '_' . Str::slug(pathinfo($document->file_name, PATHINFO_FILENAME)) . '_copy.' . $extension;

        // Copy the file
        if (Storage::disk('public')->exists($document->file_path)) {
            $newPath = 'documents/' . $newFileName;
            Storage::disk('public')->copy($document->file_path, $newPath);
            $newDocument->file_path = $newPath;
            $newDocument->file_name = $newFileName;
        }

        $newDocument->save();

        // Log activity
        activity()
            ->causedBy(Auth::user())
            ->performedOn($newDocument)
            ->log('cloned document: ' . $document->title . ' to ' . $newDocument->title);

        return redirect()
            ->route('subadmin.documents.index')
            ->with('success', 'Document cloned successfully.');

    } catch (\Exception $e) {
        \Log::error('Document cloning failed: ' . $e->getMessage());
        return back()->with('error', 'Failed to clone document. Please try again.');
    }
}

/**
 * Update document expiration
 */
public function updateExpiration(Request $request, Document $document)
{
    $validated = $request->validate([
        'expires_at' => 'nullable|date|after:now',
        'remove_expiration' => 'nullable|boolean',
    ]);

    if ($request->boolean('remove_expiration')) {
        $document->update(['expires_at' => null]);
        $message = 'Document expiration removed.';
    } else {
        $document->update(['expires_at' => $validated['expires_at']]);
        $message = 'Document expiration updated.';
    }

    return back()->with('success', $message);
}

/**
 * Update document password
 */
public function updatePassword(Request $request, Document $document)
{
    $validated = $request->validate([
        'password' => 'nullable|string|min:6|max:100',
        'remove_password' => 'nullable|boolean',
    ]);

    if ($request->boolean('remove_password')) {
        $document->update(['password' => null]);
        $message = 'Document password removed.';
    } else {
        $document->update(['password' => Hash::make($validated['password'])]);
        $message = 'Document password updated.';
    }

    return back()->with('success', $message);
}

/**
 * NOTIFICATION MANAGEMENT
 */

/**
 * Get user notifications
 */
public function getNotifications(Request $request)
{
    $notifications = Auth::user()->notifications()
        ->when($request->has('type'), function($query) use ($request) {
            return $query->where('type', $request->type);
        })
        ->when($request->has('unread'), function($query) {
            return $query->unread();
        })
        ->paginate(20);

    return response()->json([
        'notifications' => $notifications,
        'unread_count' => Auth::user()->unreadNotificationsCount(),
    ]);
}

/**
 * Mark notification as read
 */
public function markAsRead(Notification $notification)
{
    if ($notification->notifiable_id !== Auth::id()) {
        abort(403, 'Unauthorized');
    }

    $notification->markAsRead();

    return response()->json([
        'success' => true,
        'unread_count' => Auth::user()->unreadNotificationsCount(),
    ]);
}

/**
 * Mark all notifications as read
 */
public function markAllAsRead()
{
    Auth::user()->markAllNotificationsAsRead();

    return response()->json([
        'success' => true,
        'unread_count' => 0,
    ]);
}

/**
 * Delete notification
 */
public function deleteNotification(Notification $notification)
{
    if ($notification->notifiable_id !== Auth::id()) {
        abort(403, 'Unauthorized');
    }

    $notification->delete();

    return response()->json([
        'success' => true,
        'unread_count' => Auth::user()->unreadNotificationsCount(),
    ]);
}

/**
 * Clear all notifications
 */
public function clearAllNotifications()
{
    Auth::user()->clearAllNotifications();

    return response()->json([
        'success' => true,
        'message' => 'All notifications cleared.',
    ]);
}

/**
 * Get notification counts for dashboard
 */
public function getNotificationCounts()
{
    $user = Auth::user();

    $counts = [
        'total' => $user->notifications()->count(),
        'unread' => $user->unreadNotificationsCount(),
        'today' => $user->notifications()->whereDate('created_at', today())->count(),
    ];

    // Count by type
    $typeCounts = $user->notifications()
        ->reorder()
        ->selectRaw('type, COUNT(*) as count')
        ->groupBy('type')
        ->get()
        ->pluck('count', 'type');

    return response()->json([
        'counts' => $counts,
        'type_counts' => $typeCounts,
    ]);
}
public function notificationsPage(Request $request)
{
    $user = Auth::user();

    // Apply filters
    $query = $user->notifications()->with('notifiable');

    if ($request->has('filter')) {
        if ($request->filter === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->filter === 'read') {
            $query->whereNotNull('read_at');
        }
    }

    if ($request->has('type') && $request->type !== 'all') {
        $query->where('type', $request->type);
    }

    if ($request->has('search')) {
        $search = $request->search;
        $query->where(function($q) use ($search) {
            $q->where('type', 'like', "%{$search}%")
              ->orWhere('data', 'like', "%{$search}%");
        });
    }

    // Sort options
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

    // Date filters
    if ($request->has('date')) {
        if ($request->date === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($request->date === 'this_week') {
            $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        } elseif ($request->date === 'this_month') {
            $query->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()]);
        }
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

    // Notification types
    $types = $user->notifications()
        ->reorder()
        ->select('type')
        ->selectRaw('COUNT(*) as count')
        ->groupBy('type')
        ->get()
        ->mapWithKeys(function($item) {
            return [$item->type => $item->count];
        });

    // Icons for different notification types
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
    ];

    // Colors for notification types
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
    ];

    return view('subadmin.notifications.index', compact(
        'notifications',
        'stats',
        'types',
        'typeIcons',
        'typeColors'
    ));
}
public function getRecentNotifications()
{
    $user = Auth::user();

    $notifications = $user->notifications()
        ->with('notifiable')
        ->orderBy('created_at', 'desc')
        ->take(10)
        ->get()
        ->map(function($notification) {
            $data = $notification->data ?? [];

            // Determine icon based on type
            $icon = match($notification->type) {
                'content_approved' => 'check-circle',
                'content_rejected' => 'times-circle',
                'user_account_created' => 'user-plus',
                'event_created' => 'calendar-plus',
                'franchise_application_approved' => 'check-circle',
                'franchise_application_rejected' => 'times-circle',
                'document_uploaded' => 'file-upload',
                default => 'bell'
            };

            // Determine color based on type
            $color = match($notification->type) {
                'content_approved', 'franchise_application_approved' => 'success',
                'content_rejected', 'franchise_application_rejected' => 'danger',
                'user_account_created', 'event_created' => 'info',
                'document_uploaded' => 'primary',
                default => 'secondary'
            };

            return [
                'id' => $notification->id,
                'type' => $notification->type,
                'title' => $data['title'] ?? ucfirst(str_replace('_', ' ', $notification->type)),
                'message' => $data['message'] ?? 'No message',
                'icon' => $icon,
                'color' => $color,
                'time' => $notification->created_at->diffForHumans(),
                'is_read' => !is_null($notification->read_at),
                'data' => $data
            ];
        });

    return response()->json([
        'notifications' => $notifications,
        'unread_count' => $user->notifications()->whereNull('read_at')->count()
    ]);
}


//for chat Controller
// Add to SubAdminController
public function chat()
{
    $user = Auth::user();
    $contacts = ChatService::contactsFor($user);
    $groups = ChatService::groupsFor($user);

    return view('subadmin.chat.index', compact('contacts', 'groups'));
}

public function chatWithUser(User $user)
{
    $currentUser = Auth::user();

    if (!ChatService::canMessage($currentUser, $user)) {
        abort(403, 'You are not allowed to message this user.');
    }

    $messages = Message::where(function($query) use ($currentUser, $user) {
            $query->where('sender_id', $currentUser->id)
                  ->where('receiver_id', $user->id);
        })
        ->orWhere(function($query) use ($currentUser, $user) {
            $query->where('sender_id', $user->id)
                  ->where('receiver_id', $currentUser->id);
        })
        ->with(['sender', 'receiver'])
        ->orderBy('created_at', 'asc')
        ->get();

    // Mark messages as read
    Message::where('sender_id', $user->id)
        ->where('receiver_id', $currentUser->id)
        ->where('is_read', false)
        ->update([
            'is_read' => true,
            'read_at' => now()
        ]);

    return view('subadmin.chat.conversation', compact('user', 'messages'));
}

    public function androidApp()
    {
        $suggestedPaths = AndroidApp::suggestedSourcePaths();

        return view('subadmin.settings.android-app', [
            'apkReady' => AndroidApp::isAvailable(),
            'apkVersion' => AndroidApp::version(),
            'apkSize' => AndroidApp::size(),
            'apkMinOs' => AndroidApp::minAndroid(),
            'apkUpdatedAt' => AndroidApp::updatedAt(),
            'downloadName' => AndroidApp::downloadName(),
            'suggestedApkPath' => $suggestedPaths[0] ?? null,
            'phpUploadLimits' => AndroidApp::uploadLimitLabel(),
        ]);
    }

    public function publishAndroidApp(Request $request)
    {
        $request->validate([
            'apk' => ['required', 'file', 'max:256000', function ($attribute, $value, $fail) {
                $extension = strtolower((string) $value->getClientOriginalExtension());
                if ($extension !== 'apk') {
                    $fail('Upload a .apk file. Play Store listings are not used.');
                }
            }],
        ], [
            'apk.required' => 'Choose an APK file to publish on the landing page.',
            'apk.max' => 'The APK must be 250 MB or smaller.',
        ]);

        AndroidApp::publish($request->file('apk'));

        return redirect()
            ->route('subadmin.settings.android-app')
            ->with('success', 'APK published. Visitors can now download it from the landing page.');
    }

    public function publishAndroidAppFromPath(Request $request)
    {
        $validated = $request->validate([
            'apk_path' => ['required', 'string', 'max:1024'],
        ], [
            'apk_path.required' => 'Paste the full path to the APK on this computer.',
        ]);

        try {
            AndroidApp::publishFromPath($validated['apk_path']);
        } catch (\InvalidArgumentException $e) {
            return redirect()
                ->route('subadmin.settings.android-app')
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('subadmin.settings.android-app')
            ->with('success', 'APK published from this computer. Visitors can now download it from the landing page.');
    }

    public function removeAndroidApp()
    {
        AndroidApp::unpublish();

        return redirect()
            ->route('subadmin.settings.android-app')
            ->with('success', 'The APK was removed. The landing page will hide the download until you publish another file.');
    }
}

