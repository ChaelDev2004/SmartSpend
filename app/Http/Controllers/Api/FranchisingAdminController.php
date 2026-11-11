<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventRegistrationResource;
use App\Models\Content;
use App\Models\ContentComment;
use App\Models\ContentLike;
use App\Models\Document;
use App\Models\DocumentComment;
use App\Models\DocumentLike;
use App\Models\Event;
use App\Models\EventComment;
use App\Models\EventLike;
use App\Models\EventRegistration;
use App\Models\FranchiseApplication;
use App\Models\User;
use App\Services\BusinessAccountProvisionService;
use App\Services\ContentEngagementService;
use App\Services\DocumentEngagementService;
use App\Services\EventEngagementService;
use App\Services\EventRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FranchisingAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:exact:super_admin']);
    }

    /**
     * Dashboard with Statistics
     */
    public function dashboard()
    {
        // Content Statistics
        $pendingContent = Content::where('status', 'pending')->count();
        $approvedContent = Content::where('status', 'approved')->count();
        $rejectedContent = Content::where('status', 'rejected')->count();
        $totalContent = Content::count();

        // Event Statistics
        $totalEvents = Event::count();
        $upcomingEvents = Event::where('event_date', '>=', now())->count();
        $pastEvents = Event::where('event_date', '<', now())->count();

        // Recent Pending Content
        $recentPendingContent = Content::with('user')
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get();

        // Recent Events
        $recentEvents = Event::with('creator')
            ->latest()
            ->take(5)
            ->get();

        // Weekly Activity
        $weeklyActivity = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $contentCount = Content::whereDate('created_at', $date)->count();
            $eventCount = Event::whereDate('created_at', $date)->count();
            $weeklyActivity[$date] = [
                'content' => $contentCount,
                'events' => $eventCount,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'content_stats' => [
                    'pending' => $pendingContent,
                    'approved' => $approvedContent,
                    'rejected' => $rejectedContent,
                    'total' => $totalContent,
                ],
                'event_stats' => [
                    'total' => $totalEvents,
                    'upcoming' => $upcomingEvents,
                    'past' => $pastEvents,
                ],
                'recent_pending_content' => $recentPendingContent,
                'recent_events' => $recentEvents,
                'weekly_activity' => $weeklyActivity,
            ]
        ]);
    }

    /**
     * Content Management - Index
     */
    public function contentIndex(Request $request)
    {
        $query = Content::with('user', 'approver', 'rejector')->latest();

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $perPage = $request->get('per_page', 15);
        $contents = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $contents
        ]);
    }

    /**
     * Show single content
     */
    public function showContent(Content $content, ContentEngagementService $engagement)
    {
        $content->load('user', 'approver', 'rejector');
        $admin = Auth::user();

        return response()->json([
            'success' => true,
            'data' => array_merge($this->formatContentPayload($content), [
                'engagement' => [
                    'summary' => $engagement->summary($content, $admin),
                    'likes' => $engagement->likers($content)->values(),
                    'comments' => $engagement->comments($content, $admin)->values(),
                ],
            ]),
        ]);
    }

    /**
     * Create content / ad
     */
    public function storeContent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
            'file' => 'nullable|file|max:10240',
            'video_url' => 'nullable|url',
            'status' => 'nullable|in:pending,approved',
        ]);

        $filePath = null;
        $fileType = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $filePath = $request->type === 'video'
                ? $file->store('contents/videos', 'public')
                : $file->store('contents', 'public');
            $fileType = $file->getClientOriginalExtension();
        }

        $status = $validated['status'] ?? 'approved';
        $payload = [
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? 'general',
            'created_by' => Auth::id(),
            'status' => $status,
            'file_path' => $filePath,
            'file_type' => $fileType,
            'video_url' => $request->filled('video_url') ? $request->video_url : null,
            'view_count' => 0,
        ];

        if ($status === 'approved') {
            $payload['approved_by'] = Auth::id();
            $payload['approved_at'] = now();
        }

        $content = Content::create($payload);
        $content->load('user', 'approver', 'rejector');

        return response()->json([
            'success' => true,
            'message' => 'Content created successfully.',
            'data' => $this->formatContentPayload($content),
        ], 201);
    }

    /**
     * Update content / ad
     */
    public function updateContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
            'file' => 'nullable|file|max:10240',
            'video_url' => 'nullable|url',
            'status' => 'required|in:pending,approved,rejected',
            'remove_file' => 'nullable|boolean',
        ]);

        $payload = [
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? 'general',
            'status' => $validated['status'],
        ];

        if ($request->filled('video_url')) {
            $payload['video_url'] = $request->video_url;
        }

        if ($request->boolean('remove_file') && $content->file_path) {
            if (Storage::disk('public')->exists($content->file_path)) {
                Storage::disk('public')->delete($content->file_path);
            }
            $payload['file_path'] = null;
            $payload['file_type'] = null;
        }

        if ($request->hasFile('file')) {
            if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
                Storage::disk('public')->delete($content->file_path);
            }
            $file = $request->file('file');
            $payload['file_path'] = $request->type === 'video'
                ? $file->store('contents/videos', 'public')
                : $file->store('contents', 'public');
            $payload['file_type'] = $file->getClientOriginalExtension();
        }

        if ($validated['status'] === 'approved' && $content->status !== 'approved') {
            $payload['approved_by'] = Auth::id();
            $payload['approved_at'] = now();
            $payload['rejected_by'] = null;
            $payload['rejected_at'] = null;
            $payload['rejection_reason'] = null;
        }

        $content->update($payload);
        $content->load('user', 'approver', 'rejector');

        return response()->json([
            'success' => true,
            'message' => 'Content updated successfully.',
            'data' => $this->formatContentPayload($content),
        ]);
    }

    /**
     * Delete content / ad
     */
    public function destroyContent(Content $content)
    {
        if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
            Storage::disk('public')->delete($content->file_path);
        }

        $contentId = $content->id;
        $content->delete();

        return response()->json([
            'success' => true,
            'message' => 'Content deleted successfully.',
            'data' => [
                'id' => $contentId,
            ],
        ]);
    }

    protected function formatContentPayload(Content $content): array
    {
        $data = $content->toArray();
        $data['description'] = $content->body;

        return $data;
    }

    /**
     * Approve content
     */
    public function approveContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'remarks' => 'nullable|string|max:500'
        ]);

        $content->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'remarks' => $validated['remarks'] ?? null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Content approved successfully.',
            'data' => $content
        ]);
    }

    /**
     * Reject content
     */
    public function rejectContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500'
        ]);

        $content->update([
            'status' => 'rejected',
            'rejected_by' => Auth::id(),
            'rejected_at' => now(),
            'rejection_reason' => $validated['rejection_reason']
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Content rejected successfully.',
            'data' => $content
        ]);
    }

    /**
     * Event Management - Index
     */
    public function eventsIndex(Request $request)
    {
        $query = Event::with('creator')->latest();

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            if ($request->status === 'upcoming') {
                $query->where('event_date', '>=', now());
            } elseif ($request->status === 'past') {
                $query->where('event_date', '<', now());
            }
        }

        $perPage = $request->get('per_page', 15);
        $events = $query->paginate($perPage);

        // Event statistics
        $totalEvents = Event::count();
        $upcomingEvents = Event::where('event_date', '>=', now())->count();
        $pastEvents = Event::where('event_date', '<', now())->count();

        return response()->json([
            'success' => true,
            'data' => $events,
            'stats' => [
                'total' => $totalEvents,
                'upcoming' => $upcomingEvents,
                'past' => $pastEvents,
            ]
        ]);
    }

    /**
     * Show single event
     */
    public function showEvent(Event $event, EventEngagementService $engagement)
    {
        $event->load('creator');
        $admin = Auth::user();

        return response()->json([
            'success' => true,
            'data' => $event,
            'payment' => [
                'payment_enabled' => (bool) $event->payment_enabled,
                'is_paid' => $event->isPaid(),
                'payment_amount' => $event->payment_amount !== null ? (float) $event->payment_amount : null,
                'paid_slots' => $event->paid_slots,
                'paid_slots_remaining' => $event->isPaid() ? $event->paidSlotsRemaining() : null,
                'payment_method' => $event->payment_method,
                'payment_account_name' => $event->payment_account_name,
                'payment_account_number' => $event->payment_account_number,
                'payment_qr_url' => $event->payment_qr_url,
            ],
            'registration_counts' => [
                'pending' => $event->registrations()->where('status', 'pending')->count(),
                'approved' => $event->registrations()->where('status', 'approved')->count(),
                'rejected' => $event->registrations()->where('status', 'rejected')->count(),
            ],
            'engagement' => [
                'summary' => $engagement->summary($event, $admin),
                'likes' => $engagement->likers($event)->values(),
                'comments' => $engagement->comments($event, $admin)->values(),
            ],
        ]);
    }

    /**
     * Store new event
     */
    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'required|date|after_or_equal:today',
            'location' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'nullable|in:pending,approved',
            'payment_enabled' => 'nullable|boolean',
            'payment_amount' => 'nullable|required_if:payment_enabled,1|numeric|min:1',
            'paid_slots' => 'nullable|integer|min:1|max:10000',
            'payment_method' => 'nullable|string|max:50',
            'payment_account_name' => 'nullable|string|max:255',
            'payment_account_number' => 'nullable|string|max:255',
            'payment_qr' => 'nullable|required_if:payment_enabled,1|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
        ]);

        $eventData = collect($validated)->except(['payment_qr', 'payment_enabled'])->all();
        $eventData['created_by'] = Auth::id();
        $eventData['status'] = 'pending';
        $eventData['posted_by'] = null;
        $eventData['posted_at'] = null;
        $eventData['payment_enabled'] = $request->boolean('payment_enabled');
        $eventData['paid_slots'] = (int) ($validated['paid_slots'] ?? 50);
        $eventData['payment_method'] = $validated['payment_method'] ?? 'gcash';

        if (! $eventData['payment_enabled']) {
            $eventData['payment_amount'] = null;
            $eventData['payment_account_name'] = null;
            $eventData['payment_account_number'] = null;
            $eventData['payment_qr_path'] = null;
        }

        if ($request->hasFile('image')) {
            $eventData['image'] = $request->file('image')->store('events', 'public');
        }

        if ($eventData['payment_enabled'] && $request->hasFile('payment_qr')) {
            $eventData['payment_qr_path'] = $request->file('payment_qr')->store('events/payment_qr', 'public');
        }

        $event = Event::create($eventData);

        return response()->json([
            'success' => true,
            'message' => 'Event saved. It stays hidden until Super Admin posts it.',
            'data' => $event
        ], 201);
    }

    /**
     * Update event
     */
    public function updateEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'status' => 'required|in:pending,approved,cancelled',
            'remove_image' => 'nullable|boolean',
            'payment_enabled' => 'nullable|boolean',
            'payment_amount' => 'nullable|required_if:payment_enabled,1|numeric|min:1',
            'paid_slots' => 'nullable|integer|min:1|max:10000',
            'payment_method' => 'nullable|string|max:50',
            'payment_account_name' => 'nullable|string|max:255',
            'payment_account_number' => 'nullable|string|max:255',
            'payment_qr' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'remove_payment_qr' => 'nullable|boolean',
        ]);

        if ($request->boolean('payment_enabled') && ! $request->hasFile('payment_qr') && ! $event->payment_qr_path) {
            return response()->json([
                'success' => false,
                'message' => 'Please upload a GCash QR image for paid events.',
                'errors' => ['payment_qr' => ['Please upload a GCash QR image for paid events.']],
            ], 422);
        }

        $eventData = collect($validated)->except([
            'payment_qr',
            'payment_enabled',
            'remove_image',
            'remove_payment_qr',
        ])->all();

        $eventData['payment_enabled'] = $request->boolean('payment_enabled');
        $eventData['paid_slots'] = (int) ($validated['paid_slots'] ?? $event->paid_slots ?? 50);
        $eventData['payment_method'] = $validated['payment_method'] ?? 'gcash';

        if ($request->boolean('remove_image')) {
            if ($event->image) {
                Storage::disk('public')->delete($event->image);
            }
            $eventData['image'] = null;
        }

        if ($request->hasFile('image')) {
            if ($event->image) {
                Storage::disk('public')->delete($event->image);
            }
            $eventData['image'] = $request->file('image')->store('events', 'public');
        }

        if (! $eventData['payment_enabled']) {
            if ($event->payment_qr_path) {
                Storage::disk('public')->delete($event->payment_qr_path);
            }
            $eventData['payment_amount'] = null;
            $eventData['payment_account_name'] = null;
            $eventData['payment_account_number'] = null;
            $eventData['payment_qr_path'] = null;
        } else {
            if ($request->boolean('remove_payment_qr') && $event->payment_qr_path) {
                Storage::disk('public')->delete($event->payment_qr_path);
                $eventData['payment_qr_path'] = null;
            }
            if ($request->hasFile('payment_qr')) {
                if ($event->payment_qr_path) {
                    Storage::disk('public')->delete($event->payment_qr_path);
                }
                $eventData['payment_qr_path'] = $request->file('payment_qr')->store('events/payment_qr', 'public');
            }
        }

        $event->update($eventData);

        return response()->json([
            'success' => true,
            'message' => 'Event updated successfully.',
            'data' => $event->fresh()
        ]);
    }

    /**
     * Delete event
     */
    public function deleteEvent(Event $event)
    {
        if ($event->image && Storage::disk('public')->exists($event->image)) {
            Storage::disk('public')->delete($event->image);
        }
        if ($event->payment_qr_path && Storage::disk('public')->exists($event->payment_qr_path)) {
            Storage::disk('public')->delete($event->payment_qr_path);
        }

        $event->loadMissing('registrations');
        foreach ($event->registrations as $registration) {
            if ($registration->ticket_qr_path && File::exists(public_path($registration->ticket_qr_path))) {
                File::delete(public_path($registration->ticket_qr_path));
            }
        }

        $eventId = $event->id;
        $event->delete();

        return response()->json([
            'success' => true,
            'message' => 'Event deleted successfully.',
            'data' => [
                'id' => $eventId,
            ],
        ]);
    }

    /**
     * Approve event
     */
    public function approveEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'approval_remarks' => 'nullable|string|max:500'
        ]);

        $event->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_remarks' => $validated['approval_remarks'] ?? null
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Event approved successfully.',
            'data' => $event
        ]);
    }

    /**
     * Cancel event
     */
    public function cancelEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'cancellation_reason' => 'required|string|max:500'
        ]);

        $event->update([
            'status' => 'cancelled',
            'cancellation_reason' => $validated['cancellation_reason'],
            'cancelled_by' => Auth::id(),
            'cancelled_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Event cancelled successfully.',
            'data' => $event
        ]);
    }

    /**
     * Bulk content approval
     */
    public function bulkApproveContent(Request $request)
    {
        $validated = $request->validate([
            'content_ids' => 'required|array',
            'content_ids.*' => 'exists:contents,id'
        ]);

        $updated = Content::whereIn('id', $validated['content_ids'])->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now()
        ]);

        return response()->json([
            'success' => true,
            'message' => $updated . ' content items approved successfully.'
        ]);
    }

    /**
     * Bulk content rejection
     */
    public function bulkRejectContent(Request $request)
    {
        $validated = $request->validate([
            'content_ids' => 'required|array',
            'content_ids.*' => 'exists:contents,id',
            'rejection_reason' => 'required|string|max:500'
        ]);

        $updated = Content::whereIn('id', $validated['content_ids'])->update([
            'status' => 'rejected',
            'rejected_by' => Auth::id(),
            'rejected_at' => now(),
            'rejection_reason' => $validated['rejection_reason']
        ]);

        return response()->json([
            'success' => true,
            'message' => $updated . ' content items rejected successfully.'
        ]);
    }

    /**
     * Pending content
     */
    public function pendingContent(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $contents = Content::with('user')
            ->where('status', 'pending')
            ->latest()
            ->paginate($perPage);

        $pendingCount = Content::where('status', 'pending')->count();

        return response()->json([
            'success' => true,
            'data' => $contents,
            'pending_count' => $pendingCount
        ]);
    }

    /**
     * Reports and Analytics
     */
    public function reports()
    {
        // Content reports
        $contentStats = [
            'total' => Content::count(),
            'pending' => Content::where('status', 'pending')->count(),
            'approved' => Content::where('status', 'approved')->count(),
            'rejected' => Content::where('status', 'rejected')->count(),
        ];

        // Event reports
        $eventStats = [
            'total' => Event::count(),
            'upcoming' => Event::where('event_date', '>=', now())->count(),
            'past' => Event::where('event_date', '<', now())->count(),
            'published' => Event::where('status', 'published')->count(),
            'cancelled' => Event::where('status', 'cancelled')->count(),
        ];

        // Monthly content creation
        $monthlyContent = Content::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', date('Y'))
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        // Monthly event creation
        $monthlyEvents = Event::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', date('Y'))
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        return response()->json([
            'success' => true,
            'data' => [
                'content_stats' => $contentStats,
                'event_stats' => $eventStats,
                'monthly_content' => $monthlyContent,
                'monthly_events' => $monthlyEvents,
            ]
        ]);
    }

    /**
     * Export content to CSV
     */
    public function exportContent()
    {
        $contents = Content::with('user', 'approver', 'rejector')->latest()->get();

        $csvData = [];
        $csvData[] = [
            'ID', 'Title', 'Type', 'Status', 'Submitted By',
            'Submitted At', 'Approved By', 'Approved At',
            'Rejected By', 'Rejected At'
        ];

        foreach ($contents as $content) {
            $csvData[] = [
                $content->id,
                $content->title,
                $content->type,
                $content->status,
                $content->user->name ?? 'N/A',
                $content->created_at,
                $content->approver->name ?? 'N/A',
                $content->approved_at,
                $content->rejector->name ?? 'N/A',
                $content->rejected_at
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $csvData,
            'filename' => 'contents_' . date('Y-m-d') . '.csv'
        ]);
    }

    /**
     * Export events to CSV
     */
    public function exportEvents()
    {
        $events = Event::with('creator')->latest()->get();

        $csvData = [];
        $csvData[] = [
            'ID', 'Title', 'Date', 'Location', 'Status',
            'Created By', 'Created At', 'Approved By', 'Approved At'
        ];

        foreach ($events as $event) {
            $csvData[] = [
                $event->id,
                $event->title,
                $event->event_date,
                $event->location,
                $event->status,
                $event->creator->name ?? 'N/A',
                $event->created_at,
                $event->approver->name ?? 'N/A',
                $event->approved_at
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $csvData,
            'filename' => 'events_' . date('Y-m-d') . '.csv'
        ]);
    }

    // Helper methods that might be needed for form data
    public function createEvent()
    {
        return response()->json([
            'success' => true,
            'message' => 'Event creation form data',
            'data' => [
                'status_options' => ['pending', 'approved'],
                'allowed_image_types' => ['jpeg', 'png', 'jpg', 'gif'],
                'max_image_size' => 2048, // KB
                'payment_fields' => [
                    'payment_enabled' => 'boolean',
                    'payment_amount' => 'number (required if payment_enabled)',
                    'paid_slots' => 'integer (default 50)',
                    'payment_method' => 'string (default gcash)',
                    'payment_account_name' => 'string',
                    'payment_account_number' => 'string',
                    'payment_qr' => 'image file (required if payment_enabled)',
                ],
            ]
        ]);
    }

    public function editEvent(Event $event)
    {
        return response()->json([
            'success' => true,
            'data' => $event,
            'message' => 'Event edit form data',
            'status_options' => ['pending', 'approved', 'cancelled'],
            'payment_qr_url' => $event->payment_qr_url,
        ]);
    }

    public function eventAttendance(Event $event)
    {
        $registrations = $event->registrations()
            ->with(['user', 'reviewer'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => [
                'event' => $event->load('creator'),
                'registrations' => EventRegistrationResource::collection($registrations),
                'meta' => [
                    'current_page' => $registrations->currentPage(),
                    'last_page' => $registrations->lastPage(),
                    'per_page' => $registrations->perPage(),
                    'total' => $registrations->total(),
                ],
                'slots' => [
                    'paid_slots' => $event->paid_slots,
                    'occupied' => $event->occupiedPaidSlots(),
                    'remaining' => $event->isPaid() ? $event->paidSlotsRemaining() : null,
                ],
            ],
        ]);
    }

    public function approveEventRegistration(Event $event, EventRegistration $registration, EventRegistrationService $service)
    {
        if ((int) $registration->event_id !== (int) $event->id) {
            return response()->json(['success' => false, 'message' => 'Registration not found for this event.'], 404);
        }

        try {
            $registration = $service->approve($registration, Auth::user());
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registration approved. Ticket issued.',
            'data' => new EventRegistrationResource($registration),
        ]);
    }

    public function rejectEventRegistration(Request $request, Event $event, EventRegistration $registration, EventRegistrationService $service)
    {
        if ((int) $registration->event_id !== (int) $event->id) {
            return response()->json(['success' => false, 'message' => 'Registration not found for this event.'], 404);
        }

        $validated = $request->validate([
            'reject_reason' => 'nullable|string|max:500',
        ]);

        try {
            $registration = $service->reject($registration, Auth::user(), $validated['reject_reason'] ?? null);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors' => $e->errors(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Registration rejected.',
            'data' => new EventRegistrationResource($registration),
        ]);
    }

    /**
     * Engagement overview (content / events / documents with like & comment counts).
     */
    public function engagementIndex(Request $request)
    {
        $tab = $request->get('tab', 'contents');
        if (! in_array($tab, ['contents', 'events', 'documents'], true)) {
            $tab = 'contents';
        }

        $contents = Content::with('user')
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate(15, ['*'], 'contents_page');

        $events = Event::with('creator')
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate(15, ['*'], 'events_page');

        $documents = Document::query()
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate(15, ['*'], 'documents_page');

        return response()->json([
            'success' => true,
            'data' => [
                'tab' => $tab,
                'contents' => $contents,
                'events' => $events,
                'documents' => $documents,
                'totals' => [
                    'content_likes' => ContentLike::count(),
                    'content_comments' => ContentComment::count(),
                    'event_likes' => EventLike::count(),
                    'event_comments' => EventComment::count(),
                    'document_likes' => DocumentLike::count(),
                    'document_comments' => DocumentComment::count(),
                ],
            ],
        ]);
    }

    public function contentComments(Content $content, ContentEngagementService $engagement)
    {
        $admin = Auth::user();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $engagement->summary($content, $admin),
                'likes' => $engagement->likers($content)->values(),
                'comments' => $engagement->comments($content, $admin)->values(),
            ],
        ]);
    }

    public function contentLikes(Content $content, ContentEngagementService $engagement)
    {
        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $engagement->summary($content, Auth::user()),
                'likes' => $engagement->likers($content)->values(),
            ],
        ]);
    }

    public function destroyContentComment(ContentComment $comment, ContentEngagementService $engagement)
    {
        $summary = $engagement->destroyComment(Auth::user(), $comment);

        return response()->json([
            'success' => true,
            'message' => 'Comment removed.',
            'data' => $summary,
        ]);
    }

    public function destroyContentLike(ContentLike $like, ContentEngagementService $engagement)
    {
        $summary = $engagement->destroyLike(Auth::user(), $like);

        return response()->json([
            'success' => true,
            'message' => 'Like removed.',
            'data' => $summary,
        ]);
    }

    public function eventComments(Event $event, EventEngagementService $engagement)
    {
        $admin = Auth::user();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $engagement->summary($event, $admin),
                'likes' => $engagement->likers($event)->values(),
                'comments' => $engagement->comments($event, $admin)->values(),
            ],
        ]);
    }

    public function eventLikes(Event $event, EventEngagementService $engagement)
    {
        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $engagement->summary($event, Auth::user()),
                'likes' => $engagement->likers($event)->values(),
            ],
        ]);
    }

    public function destroyEventComment(EventComment $comment, EventEngagementService $engagement)
    {
        $summary = $engagement->destroyComment(Auth::user(), $comment);

        return response()->json([
            'success' => true,
            'message' => 'Comment removed.',
            'data' => $summary,
        ]);
    }

    public function destroyEventLike(EventLike $like, EventEngagementService $engagement)
    {
        $summary = $engagement->destroyLike(Auth::user(), $like);

        return response()->json([
            'success' => true,
            'message' => 'Like removed.',
            'data' => $summary,
        ]);
    }

    public function documentComments(Document $document, DocumentEngagementService $engagement)
    {
        $admin = Auth::user();

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $engagement->summary($document, $admin),
                'likes' => $engagement->likers($document)->values(),
                'comments' => $engagement->comments($document, $admin)->values(),
            ],
        ]);
    }

    public function documentLikes(Document $document, DocumentEngagementService $engagement)
    {
        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $engagement->summary($document, Auth::user()),
                'likes' => $engagement->likers($document)->values(),
            ],
        ]);
    }

    public function destroyDocumentComment(DocumentComment $comment, DocumentEngagementService $engagement)
    {
        $summary = $engagement->destroyComment(Auth::user(), $comment);

        return response()->json([
            'success' => true,
            'message' => 'Comment removed.',
            'data' => $summary,
        ]);
    }

    public function destroyDocumentLike(DocumentLike $like, DocumentEngagementService $engagement)
    {
        $summary = $engagement->destroyLike(Auth::user(), $like);

        return response()->json([
            'success' => true,
            'message' => 'Like removed.',
            'data' => $summary,
        ]);
    }

    /**
     * GET /api/franchising-admin/franchise/applications?filter=pending|...&role=guest|working|non_working|business|all
     */
    public function franchiseApplications(Request $request)
    {
        $filter = $request->query('filter', 'pending');
        $allowed = ['pending', 'under_review', 'more_info_required', 'approved', 'rejected', 'awaiting_activation', 'all'];
        if (! in_array($filter, $allowed, true)) {
            $filter = 'pending';
        }

        $roleFilter = $request->query('role', 'all');
        $allowedRoles = ['all', 'guest', 'working', 'non_working', 'business'];
        if (! in_array($roleFilter, $allowedRoles, true)) {
            $roleFilter = 'all';
        }

        $base = FranchiseApplication::query()
            ->when($roleFilter !== 'all', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $roleFilter)));

        $applications = FranchiseApplication::with(['user', 'businessUser', 'reviewer', 'provisioner'])
            ->when($roleFilter !== 'all', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $roleFilter)))
            ->when($filter === 'awaiting_activation', fn ($q) => $q->where('status', 'approved')->whereNull('business_user_id'))
            ->when(in_array($filter, ['pending', 'under_review', 'more_info_required', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $filter))
            ->latest()
            ->paginate(min((int) $request->query('per_page', 12), 50));

        return response()->json([
            'success' => true,
            'filter' => $filter,
            'role' => $roleFilter,
            'counts' => [
                'all' => (clone $base)->count(),
                'pending' => (clone $base)->where('status', 'pending')->count(),
                'under_review' => (clone $base)->where('status', 'under_review')->count(),
                'more_info_required' => (clone $base)->where('status', 'more_info_required')->count(),
                'approved' => (clone $base)->where('status', 'approved')->count(),
                'rejected' => (clone $base)->where('status', 'rejected')->count(),
                'awaiting_activation' => (clone $base)->where('status', 'approved')->whereNull('business_user_id')->count(),
            ],
            'role_counts' => [
                'all' => FranchiseApplication::count(),
                'guest' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'guest'))->count(),
                'working' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'working'))->count(),
                'non_working' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'non_working'))->count(),
                'business' => FranchiseApplication::whereHas('user', fn ($u) => $u->where('role', 'business'))->count(),
            ],
            'data' => collect($applications->items())->map(fn ($application) => $this->franchiseReviewPayload($application))->values(),
            'meta' => [
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
                'per_page' => $applications->perPage(),
                'total' => $applications->total(),
            ],
        ]);
    }

    /**
     * GET /api/franchising-admin/franchise/applications/{application}
     */
    public function showFranchiseApplication(FranchiseApplication $application)
    {
        $application->load(['user', 'businessUser', 'reviewer', 'provisioner']);

        return response()->json([
            'success' => true,
            'data' => $this->franchiseReviewPayload($application),
        ]);
    }

    public function startFranchiseReview(FranchiseApplication $application)
    {
        if (! $application->isPending()) {
            return response()->json([
                'success' => false,
                'message' => 'This application cannot be reviewed at this time.',
            ], 422);
        }

        $application->update([
            'status' => 'under_review',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Application marked as under review.',
            'data' => $this->franchiseReviewPayload($application->fresh(['user', 'businessUser', 'reviewer', 'provisioner'])),
        ]);
    }

    public function approveFranchiseApplication(
        Request $request,
        FranchiseApplication $application,
        BusinessAccountProvisionService $provisioner
    ) {
        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        try {
            $result = $provisioner->approveAndConvert(
                $application,
                $request->user(),
                $validated['admin_notes'] ?? null
            );
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'This application cannot be approved.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Franchise approve-and-convert failed: ' . $e->getMessage(), [
                'application_id' => $application->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Could not approve and activate the business account.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $this->franchiseReviewPayload($result['application']),
        ]);
    }

    public function activateBusinessAccount(
        FranchiseApplication $application,
        BusinessAccountProvisionService $provisioner
    ) {
        try {
            $result = $provisioner->activateBusiness($application, Auth::user());
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'This application cannot be activated.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Business activate failed: ' . $e->getMessage(), [
                'application_id' => $application->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Could not activate the business account.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'data' => $this->franchiseReviewPayload($result['application']),
        ]);
    }

    public function rejectFranchiseApplication(Request $request, FranchiseApplication $application)
    {
        $validated = $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        if (! in_array($application->status, ['pending', 'under_review', 'more_info_required'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This application cannot be rejected at this time.',
            ], 422);
        }

        $application->update([
            'status' => 'rejected',
            'admin_notes' => $validated['admin_notes'],
            'rejected_at' => now(),
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        try {
            \App\Services\NotificationService::notifyFranchiseApplicationStatus(
                $application,
                'rejected',
                $validated['admin_notes']
            );
        } catch (\Throwable $e) {
            Log::warning('Franchise rejection notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Franchise application rejected.',
            'data' => $this->franchiseReviewPayload($application->fresh(['user', 'businessUser', 'reviewer', 'provisioner'])),
        ]);
    }

    public function requestFranchiseMoreInfo(Request $request, FranchiseApplication $application)
    {
        $validated = $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        $application->update([
            'status' => 'more_info_required',
            'admin_notes' => $validated['admin_notes'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        try {
            \App\Services\NotificationService::notifyFranchiseApplicationStatus(
                $application,
                'more_info_required',
                $validated['admin_notes']
            );
        } catch (\Throwable $e) {
            Log::warning('Franchise more-info notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Request for more information sent to applicant.',
            'data' => $this->franchiseReviewPayload($application->fresh(['user', 'businessUser', 'reviewer', 'provisioner'])),
        ]);
    }

    /**
     * GET /api/franchising-admin/franchise/applications/{application}/documents/{documentType}
     */
    public function viewFranchiseDocument(FranchiseApplication $application, string $documentType)
    {
        return $this->serveFranchiseDocument($application, $documentType, false);
    }

    /**
     * GET /api/franchising-admin/franchise/applications/{application}/documents/{documentType}/download
     */
    public function downloadFranchiseDocument(FranchiseApplication $application, string $documentType)
    {
        return $this->serveFranchiseDocument($application, $documentType, true);
    }

    private function serveFranchiseDocument(
        FranchiseApplication $application,
        string $documentType,
        bool $forceDownload
    ) {
        $documents = $application->documents ?? [];

        if (! isset($documents[$documentType]) || blank($documents[$documentType])) {
            return response()->json([
                'success' => false,
                'message' => 'Document not uploaded.',
            ], 404);
        }

        $path = $documents[$documentType];
        $filename = basename($path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! Storage::disk('public')->exists($path)) {
            return response()->json([
                'success' => false,
                'message' => 'File not found.',
            ], 404);
        }

        if ($forceDownload) {
            return Storage::disk('public')->download($path, $filename);
        }

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            $mime = $extension === 'jpg' ? 'jpeg' : $extension;

            return response(Storage::disk('public')->get($path), 200)
                ->header('Content-Type', 'image/' . $mime);
        }

        if ($extension === 'pdf') {
            return response(Storage::disk('public')->get($path), 200)
                ->header('Content-Type', 'application/pdf');
        }

        return Storage::disk('public')->download($path, $filename);
    }

    private function franchiseReviewPayload(FranchiseApplication $application): array
    {
        $business = $application->businessUser ?: $application->user;
        $rawDocuments = is_array($application->documents) ? $application->documents : [];
        $documentTypes = ['id_proof', 'resume', 'business_plan', 'financial_statement'];
        $documents = [];

        foreach ($documentTypes as $type) {
            $path = $rawDocuments[$type] ?? null;
            $documents[$type] = [
                'key' => $type,
                'label' => match ($type) {
                    'id_proof' => 'ID proof',
                    'resume' => 'Resume',
                    'business_plan' => 'Business plan',
                    'financial_statement' => 'Financial statement',
                    default => str_replace('_', ' ', $type),
                },
                'uploaded' => filled($path),
                'path' => $path,
                'filename' => $path ? basename($path) : null,
                'url' => $path ? \App\Support\FilePreview::storageUrl($path) : null,
            ];
        }

        foreach ($rawDocuments as $type => $path) {
            if (! isset($documents[$type]) && filled($path)) {
                $documents[$type] = [
                    'key' => $type,
                    'label' => str_replace('_', ' ', (string) $type),
                    'uploaded' => true,
                    'path' => $path,
                    'filename' => basename($path),
                    'url' => \App\Support\FilePreview::storageUrl($path),
                ];
            }
        }

        return [
            'id' => $application->id,
            'status' => $application->status,
            'applicant_role' => $application->user?->role,
            'applicant_role_label' => $application->user?->role
                ? User::formatRoleLabel($application->user->role)
                : null,
            'business_name' => $application->business_name,
            'business_type' => $application->business_type,
            'applicant_name' => $application->full_name,
            'full_name' => $application->full_name,
            'application_email' => $application->email,
            'email' => $application->email,
            'phone' => $application->phone,
            'address' => $application->address,
            'occupation' => $application->occupation,
            'employment_status' => $application->employment_status,
            'current_employer' => $application->current_employer,
            'current_position' => $application->current_position,
            'years_of_experience' => $application->years_of_experience,
            'monthly_income' => $application->monthly_income,
            'investment_capacity' => $application->investment_capacity,
            'preferred_franchise_name' => $application->preferred_franchise_name,
            'preferred_locations' => $application->preferred_locations,
            'additional_locations' => $application->additional_locations,
            'franchise_type' => $application->franchise_type,
            'other_franchise_type' => $application->other_franchise_type,
            'meeting_type' => $application->meeting_type,
            'availability_schedule' => $application->availability_schedule,
            'additional_notes' => $application->additional_notes,
            'documents' => array_values(array_map(function (array $doc) use ($application) {
                $key = $doc['key'];
                $uploaded = (bool) ($doc['uploaded'] ?? false);

                return array_merge($doc, [
                    'url' => $uploaded && ! empty($doc['path'])
                        ? \App\Support\FilePreview::storageUrl($doc['path'])
                        : null,
                    'view_url' => $uploaded
                        ? url("/api/franchising-admin/franchise/applications/{$application->id}/documents/{$key}")
                        : null,
                    'download_url' => $uploaded
                        ? url("/api/franchising-admin/franchise/applications/{$application->id}/documents/{$key}/download")
                        : null,
                ]);
            }, $documents)),
            'documents_raw' => $rawDocuments,
            'proof_count' => collect($documentTypes)
                ->filter(fn ($type) => filled($rawDocuments[$type] ?? null))
                ->count(),
            'admin_notes' => $application->admin_notes,
            'member_id' => $application->user?->id,
            'member_name' => $application->user?->name,
            'member_email' => $application->user?->email,
            'approved_at' => optional($application->approved_at)->toIso8601String(),
            'created_at' => optional($application->created_at)->toIso8601String(),
            'is_activated' => $application->isProvisioned(),
            'activated_at' => optional($application->provisioned_at)->toIso8601String(),
            'activated_by' => $application->provisioner ? [
                'id' => $application->provisioner->id,
                'name' => $application->provisioner->name,
            ] : null,
            'reviewer' => $application->reviewer ? [
                'id' => $application->reviewer->id,
                'name' => $application->reviewer->name,
            ] : null,
            'business_user' => $business && $application->isProvisioned() ? [
                'id' => $business->id,
                'name' => $business->name,
                'email' => $business->email,
                'role' => $business->role,
                'has_approved_franchise' => $business->hasApprovedFranchiseApplication(),
                'can_post' => $business->canCreateMemberPosts(),
                'can_post_mop' => $business->hasApprovedFranchiseApplication(),
            ] : null,
        ];
    }
}
