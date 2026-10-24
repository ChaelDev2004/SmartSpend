<?php

namespace App\Http\Controllers;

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
use App\Models\User;
use App\Models\Notification;
use App\Services\ContentEngagementService;
use App\Services\DocumentEngagementService;
use App\Services\EventEngagementService;
use App\Services\EventRegistrationService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;

class FranchisingAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:exact:dean,exact:super_admin']);
    }

    /**
     * Dashboard with Statistics
     */
    public function index(Request $request)
    {
        return $this->contentIndex($request);
    }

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

        // Get unread notifications count for the current admin
        $unreadNotificationsCount = NotificationService::getUnreadCount(Auth::id());

        return view('franchisingAdmin.dashboard', compact(
            'pendingContent',
            'approvedContent',
            'rejectedContent',
            'totalContent',
            'totalEvents',
            'upcomingEvents',
            'pastEvents',
            'recentPendingContent',
            'recentEvents',
            'weeklyActivity',
            'unreadNotificationsCount'
        ));
    }

    /**
     * Content Management
     */
    public function contentIndex(Request $request)
    {
        $query = Content::with('user')
            ->withCount(['likes', 'comments'])
            ->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('body', 'like', "%{$search}%")
                  ->orWhere('type', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $contents = $query->paginate(15)->withQueryString();
        $pendingCount = Content::where('status', 'pending')->count();

        return view('franchisingAdmin.content.index', compact('contents', 'pendingCount'));
    }

    /**
     * Show create content/ad form.
     */
    public function createContent()
    {
        $types = [
            'text' => 'Text / Ad Copy',
            'image' => 'Image Ad',
            'video' => 'Video',
            'pdf' => 'PDF Document',
        ];

        return view('franchisingAdmin.content.create', compact('types'));
    }

    /**
     * Store new content/ad. Franchise admin may publish immediately.
     */
    public function storeContent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
            'file' => 'nullable|file|max:10240',
            'video_url' => 'nullable|url|required_if:type,video',
            'status' => 'nullable|in:pending,approved',
        ]);

        try {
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
                'created_by' => Auth::id(),
                'status' => $status,
            ];

            if (\Schema::hasColumn('contents', 'category')) {
                $payload['category'] = $validated['category'] ?? 'general';
            }
            if (\Schema::hasColumn('contents', 'file_path')) {
                $payload['file_path'] = $filePath;
            }
            if (\Schema::hasColumn('contents', 'file_type')) {
                $payload['file_type'] = $fileType;
            }
            if (\Schema::hasColumn('contents', 'video_url')) {
                $payload['video_url'] = $request->type === 'video' ? ($request->video_url ?: null) : null;
            }
            if (\Schema::hasColumn('contents', 'view_count')) {
                $payload['view_count'] = 0;
            }

            if ($status === 'approved') {
                if (\Schema::hasColumn('contents', 'approved_by')) {
                    $payload['approved_by'] = Auth::id();
                }
                if (\Schema::hasColumn('contents', 'approved_at')) {
                    $payload['approved_at'] = now();
                }
            }

            $content = Content::create($payload);
            $content->load('user', 'approver', 'rejector');

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Content created successfully.',
                    'data' => $this->formatContentPayload($content),
                ], 201);
            }

            return redirect()->route('franchising.content.show', $content)
                ->with('success', 'Content & ad created successfully.');
        } catch (\Exception $e) {
            \Log::error('Franchise content creation failed: ' . $e->getMessage());

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create content.',
                ], 500);
            }

            return redirect()->back()->withInput()
                ->with('error', 'Failed to create content. Please try again.');
        }
    }

    /**
     * Edit content/ad form.
     */
    public function editContent(Content $content)
    {
        $types = [
            'text' => 'Text / Ad Copy',
            'image' => 'Image Ad',
            'video' => 'Video',
            'pdf' => 'PDF Document',
        ];

        return view('franchisingAdmin.content.edit', compact('content', 'types'));
    }

    /**
     * Update content/ad.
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

        try {
            $payload = [
                'title' => $validated['title'],
                'body' => $validated['body'],
                'type' => $validated['type'],
                'category' => $validated['category'] ?? 'general',
                'status' => $validated['status'],
            ];

            if ($request->type === 'video' && $request->filled('video_url')) {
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

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Content updated successfully.',
                    'data' => $this->formatContentPayload($content),
                ]);
            }

            return redirect()->route('franchising.content.show', $content)
                ->with('success', 'Content & ad updated successfully.');
        } catch (\Exception $e) {
            \Log::error('Franchise content update failed: ' . $e->getMessage());

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update content.',
                ], 500);
            }

            return redirect()->back()->withInput()
                ->with('error', 'Failed to update content.');
        }
    }

    /**
     * Delete content/ad.
     */
    public function destroyContent(Content $content)
    {
        if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
            Storage::disk('public')->delete($content->file_path);
        }

        $content->delete();

        if (request()->expectsJson() || request()->is('api/*')) {
            return response()->json([
                'success' => true,
                'message' => 'Content deleted successfully.',
            ]);
        }

        return redirect()->route('franchisingAdmin.content.index')
            ->with('success', 'Content & ad deleted successfully.');
    }

    /**
     * Normalize content payload for mobile (maps body → description).
     */
    protected function formatContentPayload(Content $content): array
    {
        $data = $content->toArray();
        $data['description'] = $content->body;

        return $data;
    }

    /**
     * Show single content with approval options and engagement moderation.
     */
    public function showContent(Content $content, ContentEngagementService $engagement)
    {
        $content->load([
            'user',
            'likes' => fn ($q) => $q->with('user')->latest(),
            'comments' => fn ($q) => $q->with('user')->latest(),
        ]);

        $admin = Auth::user();
        $likers = $engagement->likers($content);
        $comments = $engagement->comments($content, $admin);
        $summary = $engagement->summary($content, $admin);

        return view('franchisingAdmin.content.show', compact(
            'content',
            'likers',
            'comments',
            'summary'
        ));
    }

    /** @see showContent */
    public function show(Content $content, ContentEngagementService $engagement)
    {
        return $this->showContent($content, $engagement);
    }

    public function destroyContentComment(ContentComment $comment, ContentEngagementService $engagement)
    {
        $content = $comment->content;
        $engagement->destroyComment(Auth::user(), $comment);

        return back()->with('success', 'Comment removed.');
    }

    public function destroyContentLike(ContentLike $like, ContentEngagementService $engagement)
    {
        $engagement->destroyLike(Auth::user(), $like);

        return back()->with('success', 'Like removed.');
    }

    public function destroyEventComment(EventComment $comment, EventEngagementService $engagement)
    {
        $engagement->destroyComment(Auth::user(), $comment);

        return back()->with('success', 'Comment removed.');
    }

    public function destroyEventLike(EventLike $like, EventEngagementService $engagement)
    {
        $engagement->destroyLike(Auth::user(), $like);

        return back()->with('success', 'Like removed.');
    }

    public function destroyDocumentComment(DocumentComment $comment, DocumentEngagementService $engagement)
    {
        $engagement->destroyComment(Auth::user(), $comment);

        return back()->with('success', 'Comment removed.');
    }

    public function destroyDocumentLike(DocumentLike $like, DocumentEngagementService $engagement)
    {
        $engagement->destroyLike(Auth::user(), $like);

        return back()->with('success', 'Like removed.');
    }

    public function engagementIndex(Request $request)
    {
        $tab = $request->get('tab', 'contents');
        if (! in_array($tab, ['contents', 'events', 'documents'], true)) {
            $tab = 'contents';
        }

        $contents = Content::with('user')
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate(12, ['*'], 'contents_page')
            ->withQueryString();

        $events = Event::with('creator')
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate(12, ['*'], 'events_page')
            ->withQueryString();

        $documents = Document::with('uploader')
            ->withCount(['likes', 'comments'])
            ->latest()
            ->paginate(12, ['*'], 'documents_page')
            ->withQueryString();

        $stats = [
            'contents' => [
                'likes' => ContentLike::count(),
                'comments' => ContentComment::count(),
                'items' => Content::count(),
            ],
            'events' => [
                'likes' => EventLike::count(),
                'comments' => EventComment::count(),
                'items' => Event::count(),
            ],
            'documents' => [
                'likes' => DocumentLike::count(),
                'comments' => DocumentComment::count(),
                'items' => Document::count(),
            ],
        ];

        return view('franchisingAdmin.engagement.index', compact(
            'tab',
            'contents',
            'events',
            'documents',
            'stats'
        ));
    }

    public function engagementShowEvent(Event $event, EventEngagementService $engagement)
    {
        $event->load([
            'creator',
            'likes' => fn ($q) => $q->with('user')->latest(),
            'comments' => fn ($q) => $q->with('user')->latest(),
        ]);

        $admin = Auth::user();
        $likers = $engagement->likers($event);
        $comments = $engagement->comments($event, $admin);
        $summary = $engagement->summary($event, $admin);

        return view('franchisingAdmin.engagement.event-show', compact(
            'event',
            'likers',
            'comments',
            'summary'
        ));
    }

    public function engagementShowDocument(Document $document, DocumentEngagementService $engagement)
    {
        $document->load([
            'uploader',
            'likes' => fn ($q) => $q->with('user')->latest(),
            'comments' => fn ($q) => $q->with('user')->latest(),
        ]);

        $admin = Auth::user();
        $likers = $engagement->likers($document);
        $comments = $engagement->comments($document, $admin);
        $summary = $engagement->summary($document, $admin);

        return view('franchisingAdmin.engagement.document-show', compact(
            'document',
            'likers',
            'comments',
            'summary'
        ));
    }

    /**
     * Approve content with remarks
     */
    public function approveContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'remarks' => 'nullable|string|max:500'
        ]);

        $updateData = [
            'status' => 'approved',
        ];

        // Only update these fields if they exist in the table
        if (Schema::hasColumn('contents', 'approved_by')) {
            $updateData['approved_by'] = Auth::id();
        }
        if (Schema::hasColumn('contents', 'approved_at')) {
            $updateData['approved_at'] = now();
        }
        if (Schema::hasColumn('contents', 'remarks')) {
            $updateData['remarks'] = $validated['remarks'] ?? null;
        }

        $content->update($updateData);

        // Send notification to content creator
        if ($content->user) {
            NotificationService::notifyContentApproved($content, $content->user);

            // Also notify other admins about the approval
            NotificationService::notifyAdmins('content_approved', [
                'title' => 'Content Approved',
                'message' => "Content \"{$content->title}\" was approved by " . Auth::user()->name,
                'content_id' => $content->id,
                'content_title' => $content->title,
                'approved_by' => Auth::user()->name,
                'action_url' => fn (User $recipient) => NotificationService::contentShowUrl($content, $recipient),
                'metadata' => [
                    'action' => 'content_approved',
                    'content_type' => $content->type
                ]
            ]);
        }

        return redirect()->route('franchisingAdmin.content.index')
            ->with('success', 'Content approved successfully.');
    }

    /** @see approveContent */
    public function approve(Request $request, Content $content)
    {
        return $this->approveContent($request, $content);
    }

    /**
     * Reject content with reason
     */
    public function rejectContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500'
        ]);

        $updateData = [
            'status' => 'rejected',
        ];

        // Only update these fields if they exist in the table
        if (Schema::hasColumn('contents', 'rejected_by')) {
            $updateData['rejected_by'] = Auth::id();
        }
        if (Schema::hasColumn('contents', 'rejected_at')) {
            $updateData['rejected_at'] = now();
        }
        if (Schema::hasColumn('contents', 'rejection_reason')) {
            $updateData['rejection_reason'] = $validated['rejection_reason'];
        }

        $content->update($updateData);

        // Send rejection notification to content creator
        if ($content->user) {
            NotificationService::notifyContentRejected($content, $content->user, $validated['rejection_reason']);

            // Notify other admins about the rejection
            NotificationService::notifyAdmins('content_rejected', [
                'title' => 'Content Rejected',
                'message' => "Content \"{$content->title}\" was rejected by " . Auth::user()->name . ". Reason: {$validated['rejection_reason']}",
                'content_id' => $content->id,
                'content_title' => $content->title,
                'rejected_by' => Auth::user()->name,
                'reason' => $validated['rejection_reason'],
                'action_url' => fn (User $recipient) => NotificationService::contentShowUrl($content, $recipient),
                'metadata' => [
                    'action' => 'content_rejected',
                    'content_type' => $content->type
                ]
            ]);
        }

        return redirect()->route('franchisingAdmin.content.index')
            ->with('success', 'Content rejected successfully.');
    }

    /** @see rejectContent */
    public function reject(Request $request, Content $content)
    {
        return $this->rejectContent($request, $content);
    }

    /**
     * Event Management
     */
    public function eventsIndex(Request $request)
    {
        $query = Event::with('creator')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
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
            } elseif ($request->status === 'cancelled') {
                $query->where('status', 'cancelled');
            }
        }

        $events = $query->paginate(15)->withQueryString();

        // Event statistics
        $totalEvents = Event::count();
        $upcomingEvents = Event::where('event_date', '>=', now())->count();
        $pastEvents = Event::where('event_date', '<', now())->count();
        $cancelledEvents = Event::where('status', 'cancelled')->count();

        return view('franchisingAdmin.events.index', compact(
            'events',
            'totalEvents',
            'upcomingEvents',
            'pastEvents',
            'cancelledEvents'
        ));
    }

    /**
     * Show single event
     */
    public function showEvent(Event $event)
    {
        $event->load('creator', 'attendees');
        return view('franchisingAdmin.events.show', compact('event'));
    }

    /**
     * Create event
     */
    public function createEvent()
    {
        return view('franchisingAdmin.events.create');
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
            $imagePath = $request->file('image')->store('events', 'public');
            $eventData['image'] = $imagePath;
        }

        if ($eventData['payment_enabled'] && $request->hasFile('payment_qr')) {
            $eventData['payment_qr_path'] = $request->file('payment_qr')->store('events/payment_qr', 'public');
        }

        $event = Event::create($eventData);

        NotificationService::notifyEventCreated($event, Auth::user());

        return redirect()->route('franchisingAdmin.events.index')
            ->with('success', 'Event saved. Guest, working, and non-working users can see it on franchise status only after Super Admin posts it.');
    }

    /**
     * Edit event
     */
    public function editEvent(Event $event)
    {
        return view('franchisingAdmin.events.edit', compact('event'));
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
            return back()->withInput()->withErrors([
                'payment_qr' => 'Please upload a GCash QR image for paid events.',
            ]);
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

        // Notify admins about event update
        NotificationService::notifyAdmins('system_notification', [
            'title' => 'Event Updated',
            'message' => "Event \"{$event->title}\" has been updated by " . Auth::user()->name,
            'event_id' => $event->id,
            'event_title' => $event->title,
            'action_url' => fn (User $recipient) => NotificationService::eventShowUrl($event, $recipient),
            'metadata' => [
                'action' => 'event_updated',
                'updated_by' => Auth::id()
            ]
        ]);

        return redirect()->route('franchisingAdmin.events.index')
            ->with('success', 'Event updated successfully.');
    }

    /**
     * Delete event
     */
    public function deleteEvent(Event $event)
    {
        // Delete associated image if exists
        if ($event->image) {
            Storage::disk('public')->delete($event->image);
        }
        if ($event->payment_qr_path) {
            Storage::disk('public')->delete($event->payment_qr_path);
        }

        $eventTitle = $event->title;
        $event->delete();

        // Notify admins about event deletion
        NotificationService::notifyAdmins('system_notification', [
            'title' => 'Event Deleted',
            'message' => "Event \"{$eventTitle}\" has been deleted by " . Auth::user()->name,
            'metadata' => [
                'action' => 'event_deleted',
                'deleted_by' => Auth::id(),
                'event_title' => $eventTitle
            ]
        ]);

        return redirect()->route('franchisingAdmin.events.index')
            ->with('success', 'Event deleted successfully.');
    }

    /**
     * Approve event
     */
    public function approveEvent(Request $request, Event $event)
    {
        $updateData = [
            'status' => 'approved',
        ];

        if (Schema::hasColumn('events', 'approved_by')) {
            $updateData['approved_by'] = auth()->id();
        }
        if (Schema::hasColumn('events', 'approved_at')) {
            $updateData['approved_at'] = now();
        }
        if (Schema::hasColumn('events', 'approval_remarks')) {
            $updateData['approval_remarks'] = $request->approval_remarks;
        }

        $event->update($updateData);

        // Send notification about event approval
        NotificationService::notifyAdmins('event_created', [
            'title' => 'Event Approved',
            'message' => "Event \"{$event->title}\" has been approved by " . Auth::user()->name,
            'event_id' => $event->id,
            'event_title' => $event->title,
            'event_date' => $event->event_date,
            'event_location' => $event->location,
            'approved_by' => Auth::user()->name,
            'action_url' => fn (User $recipient) => NotificationService::eventShowUrl($event, $recipient),
            'metadata' => [
                'action' => 'event_approved',
                'approved_by' => Auth::id()
            ]
        ]);

        // If event has a creator, notify them specifically
        if ($event->created_by) {
            $creator = User::find($event->created_by);
            if ($creator) {
                NotificationService::send($creator, 'system_notification', [
                    'title' => 'Your Event Has Been Approved',
                    'message' => "Your event \"{$event->title}\" has been approved and is now published.",
                    'event_id' => $event->id,
                    'event_title' => $event->title,
                    'action_url' => fn (User $recipient) => NotificationService::eventShowUrl($event, $recipient),
                    'icon' => 'check-circle',
                    'color' => 'success'
                ]);
            }
        }

        return redirect()->route('franchisingAdmin.events.show', $event->id)
            ->with('success', 'Event approved successfully.');
    }

    /**
     * Cancel event
     */
    public function cancelEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'cancel_reason' => 'required|string|max:500'
        ]);

        $updateData = [
            'status' => 'cancelled',
            'cancel_reason' => $validated['cancel_reason'],
        ];

        if (Schema::hasColumn('events', 'cancelled_by')) {
            $updateData['cancelled_by'] = Auth::id();
        }
        if (Schema::hasColumn('events', 'cancelled_at')) {
            $updateData['cancelled_at'] = now();
        }

        $event->update($updateData);

        // Send cancellation notifications
        NotificationService::notifyEventCancelled($event, $validated['cancel_reason']);

        return back()->with('success', 'Event cancelled successfully.');
    }

    /**
     * Event Attendance / Paid Registrations Management
     */
    public function eventAttendance(Event $event)
    {
        $event->load('creator', 'attendees');
        $registrations = $event->registrations()
            ->with(['user', 'reviewer'])
            ->latest()
            ->paginate(20);

        return view('franchisingAdmin.events.registrations', compact('event', 'registrations'));
    }

    public function approveEventRegistration(Event $event, EventRegistration $registration, EventRegistrationService $service)
    {
        if ($registration->event_id !== $event->id) {
            abort(404);
        }

        $service->approve($registration, Auth::user());

        return back()->with('success', 'Registration approved. Ticket code: ' . $registration->fresh()->ticket_code);
    }

    public function rejectEventRegistration(Request $request, Event $event, EventRegistration $registration, EventRegistrationService $service)
    {
        if ($registration->event_id !== $event->id) {
            abort(404);
        }

        $validated = $request->validate([
            'reject_reason' => 'nullable|string|max:500',
        ]);

        $service->reject($registration, Auth::user(), $validated['reject_reason'] ?? null);

        return back()->with('success', 'Registration rejected.');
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

        $contents = Content::whereIn('id', $validated['content_ids'])->get();

        foreach ($contents as $content) {
            $updateData = ['status' => 'approved'];

            if (Schema::hasColumn('contents', 'approved_by')) {
                $updateData['approved_by'] = Auth::id();
            }
            if (Schema::hasColumn('contents', 'approved_at')) {
                $updateData['approved_at'] = now();
            }

            $content->update($updateData);

            // Send notification to each content creator
            if ($content->user) {
                NotificationService::notifyContentApproved($content, $content->user);
            }
        }

        // Notify admins about bulk approval
        NotificationService::notifyAdmins('system_notification', [
            'title' => 'Bulk Content Approval',
            'message' => count($validated['content_ids']) . " content items were approved by " . Auth::user()->name,
            'metadata' => [
                'action' => 'bulk_content_approval',
                'count' => count($validated['content_ids']),
                'approved_by' => Auth::id()
            ]
        ]);

        return back()->with('success', count($validated['content_ids']) . ' content items approved successfully.');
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

        $contents = Content::whereIn('id', $validated['content_ids'])->get();

        foreach ($contents as $content) {
            $updateData = [
                'status' => 'rejected',
            ];

            if (Schema::hasColumn('contents', 'rejected_by')) {
                $updateData['rejected_by'] = Auth::id();
            }
            if (Schema::hasColumn('contents', 'rejected_at')) {
                $updateData['rejected_at'] = now();
            }
            if (Schema::hasColumn('contents', 'rejection_reason')) {
                $updateData['rejection_reason'] = $validated['rejection_reason'];
            }

            $content->update($updateData);

            // Send rejection notification to each content creator
            if ($content->user) {
                NotificationService::notifyContentRejected($content, $content->user, $validated['rejection_reason']);
            }
        }

        // Notify admins about bulk rejection
        NotificationService::notifyAdmins('system_notification', [
            'title' => 'Bulk Content Rejection',
            'message' => count($validated['content_ids']) . " content items were rejected by " . Auth::user()->name,
            'reason' => $validated['rejection_reason'],
            'metadata' => [
                'action' => 'bulk_content_rejection',
                'count' => count($validated['content_ids']),
                'rejected_by' => Auth::id(),
                'rejection_reason' => $validated['rejection_reason']
            ]
        ]);

        return back()->with('success', count($validated['content_ids']) . ' content items rejected successfully.');
    }

    /**
     * Pending content for approval
     */
    public function pendingContent()
    {
        $contents = Content::with('user')
            ->where('status', 'pending')
            ->latest()
            ->paginate(15);

        $pendingCount = Content::where('status', 'pending')->count();

        return view('franchisingAdmin.content.pending', compact('contents', 'pendingCount'));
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
            'published' => Event::where('status', 'approved')->count(),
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

        return view('franchisingAdmin.reports.index', compact(
            'contentStats',
            'eventStats',
            'monthlyContent',
            'monthlyEvents'
        ));
    }

    /**
     * Export content to CSV
     */
    public function exportContent()
    {
        $contents = Content::with('user')->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=contents_' . date('Y-m-d') . '.csv',
        ];

        $callback = function() use ($contents) {
            $file = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($file, [
                'ID',
                'Title',
                'Type',
                'Status',
                'Submitted By',
                'Submitted At',
            ]);

            // Add data rows
            foreach ($contents as $content) {
                fputcsv($file, [
                    $content->id,
                    $content->title,
                    $content->type,
                    $content->status,
                    $content->user->name ?? 'N/A',
                    $content->created_at,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export events to CSV
     */
    public function exportEvents()
    {
        $events = Event::with('creator')->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename=events_' . date('Y-m-d') . '.csv',
        ];

        $callback = function() use ($events) {
            $file = fopen('php://output', 'w');

            // Add CSV headers
            fputcsv($file, [
                'ID',
                'Title',
                'Date',
                'Location',
                'Status',
                'Created By',
                'Created At',
            ]);

            // Add data rows
            foreach ($events as $event) {
                fputcsv($file, [
                    $event->id,
                    $event->title,
                    $event->event_date,
                    $event->location,
                    $event->status,
                    $event->creator->name ?? 'N/A',
                    $event->created_at,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Notification Methods for Franchising Admin
     */

    /**
     * Get all notifications for the current admin
     */
    public function notifications()
    {
        $notifications = Notification::where('notifiable_type', User::class)
            ->where('notifiable_id', Auth::id())
            ->latest()
            ->paginate(20)
            ->through(function ($notification) {
                $data = is_array($notification->data)
                    ? $notification->data
                    : (json_decode($notification->data ?? '', true) ?? []);

                $notification->title = $data['title'] ?? 'Notification';
                $notification->message = $data['message'] ?? '';
                $notification->created_at_diff = optional($notification->created_at)->diffForHumans();
                $notification->is_unread = is_null($notification->read_at);

                return $notification;
            });

        $unreadCount = NotificationService::getUnreadCount(Auth::id());

        return view('franchisingAdmin.notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark a specific notification as read
     */
    public function markNotificationAsRead($notificationId)
    {
        $success = NotificationService::markAsRead($notificationId, Auth::id());

        if ($success) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 404);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllNotificationsAsRead()
    {
        $count = NotificationService::markAllAsRead(Auth::id());

        if (request()->ajax()) {
            return response()->json(['success' => true, 'count' => $count]);
        }

        return redirect()->back()->with('success', "{$count} notifications marked as read.");
    }

    /**
     * Delete a notification
     */
    public function deleteNotification($notificationId)
    {
        $success = NotificationService::delete($notificationId, Auth::id());

        if ($success) {
            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false], 404);
    }

    /**
     * Get unread notifications count (for AJAX polling)
     */
    public function getUnreadCount()
    {
        $count = NotificationService::getUnreadCount(Auth::id());

        return response()->json(['count' => $count]);
    }

    /**
     * Get recent notifications (for AJAX)
     */
    public function getRecentNotifications()
    {
        $notifications = NotificationService::getRecent(Auth::id(), 10);

        return response()->json(['notifications' => $notifications]);
    }

    /**
     * Profile Methods
     */
   /**
 * Show profile page
 */
public function profile()
{
    $user = Auth::user();

    // Get user statistics - Fixed for your actual schema
    $stats = [
        'total_content_created' => Content::where('created_by', $user->id)->count(),
        'total_content_approved' => Content::where('created_by', $user->id)
            ->where('status', 'approved')
            ->count(),
        'total_content_pending' => Content::where('created_by', $user->id)
            ->where('status', 'pending')
            ->count(),
        'total_content_rejected' => Content::where('created_by', $user->id)
            ->where('status', 'rejected')
            ->count(),
        'total_events_created' => Event::where('created_by', $user->id)->count(),
        // Fix for notifications - check which column exists
        'total_notifications' => $this->getUserNotificationCount($user->id),
        'unread_notifications' => $this->getUserUnreadNotificationCount($user->id),
    ];

    // Get recent activity
    $recentActivity = collect()
        // Get content created by this user
        ->merge(Content::where('created_by', $user->id)
            ->latest()
            ->take(5)
            ->get()
            ->map(function($item) {
                $statusColor = match($item->status) {
                    'approved' => 'green',
                    'rejected' => 'red',
                    default => 'yellow'
                };
                $statusIcon = match($item->status) {
                    'approved' => 'check-circle',
                    'rejected' => 'times-circle',
                    default => 'clock'
                };

                return [
                    'type' => 'content_' . $item->status,
                    'title' => $item->title,
                    'action' => 'Content ' . ucfirst($item->status),
                    'status' => $item->status,
                    'created_at' => $item->updated_at ?? $item->created_at,
                    'icon' => $statusIcon,
                    'color' => $statusColor
                ];
            }))
        // Get events created by this user
        ->merge(Event::where('created_by', $user->id)
            ->latest()
            ->take(5)
            ->get()
            ->map(function($item) {
                return [
                    'type' => 'event_created',
                    'title' => $item->title,
                    'action' => 'Created event',
                    'created_at' => $item->created_at,
                    'icon' => 'calendar-alt',
                    'color' => 'blue'
                ];
            }))
        ->sortByDesc('created_at')
        ->take(10);

    return view('franchisingAdmin.profile.index', compact('user', 'stats', 'recentActivity'));
}

    /**
     * Get user notification count based on available column
     */
    private function getUserNotificationCount($userId)
    {
        return Notification::where('notifiable_type', User::class)
            ->where('notifiable_id', $userId)
            ->count();
    }

    /**
     * Get user unread notification count based on available column
     */
    private function getUserUnreadNotificationCount($userId)
    {
        return Notification::where('notifiable_type', User::class)
            ->where('notifiable_id', $userId)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Show edit profile form
     */
    public function editProfile()
    {
        $user = Auth::user();
        return view('franchisingAdmin.profile.edit', compact('user'));
    }

    /**
     * Update profile information
     */
    public function updateProfile(Request $request)
{
    $user = Auth::user();

    $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        'phone' => 'nullable|string|max:20',
        'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput();
    }

    // Update user data
    $user->name = $request->name;
    $user->email = $request->email;
    $user->phone = $request->phone;

    // Handle profile image upload
    if ($request->hasFile('profile_image')) {
        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $imagePath = $request->file('profile_image')->store('profile_images', 'public');
        $user->profile_image = $imagePath;
    }

    $user->save();

    // Send notification about profile update - FIXED ROUTE NAME
    NotificationService::send($user, 'system_notification', [
        'title' => 'Profile Updated',
        'message' => 'Your profile information has been successfully updated.',
        'icon' => 'user-edit',
        'color' => 'success',
        'action_url' => route('franchising.profile.index'), // Changed from 'franchisingAdmin.profile'
        'action_text' => 'View Profile'
    ]);

    return redirect()->route('franchising.profile.index') // Changed from 'franchisingAdmin.profile'
        ->with('success', 'Profile updated successfully!');
}

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $user = Auth::user();

        // Check current password
        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()
                ->withErrors(['current_password' => 'Current password is incorrect'])
                ->withInput();
        }

        // Update password
        $user->password = Hash::make($request->password);
        $user->save();

        // Send notification about password change
        NotificationService::send($user, 'system_notification', [
            'title' => 'Password Changed',
            'message' => 'Your password has been successfully changed.',
            'icon' => 'lock',
            'color' => 'warning',
            'action_url' => route('franchisingAdmin.profile'),
            'action_text' => 'View Profile'
        ]);

        return redirect()->route('franchisingAdmin.profile')
            ->with('success', 'Password changed successfully!');
    }

    /**
     * Upload profile image via AJAX
     */
    public function uploadProfileImage(Request $request)
    {
        // Prefer profile_image; accept legacy "avatar" field from older frontends.
        if (! $request->hasFile('profile_image') && $request->hasFile('avatar')) {
            $request->files->set('profile_image', $request->file('avatar'));
        }

        $request->validate([
            'profile_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = Auth::user();

        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
        }

        $imagePath = $request->file('profile_image')->store('profile_images', 'public');
        $user->profile_image = $imagePath;
        $user->save();

        return response()->json([
            'success' => true,
            'profile_image_url' => Storage::url($imagePath),
            'message' => 'Profile image updated successfully',
        ]);
    }

    /**
     * Remove profile image
     */
    public function removeProfileImage()
    {
        $user = Auth::user();

        if ($user->profile_image && Storage::disk('public')->exists($user->profile_image)) {
            Storage::disk('public')->delete($user->profile_image);
            $user->profile_image = null;
            $user->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Profile image removed successfully'
        ]);
    }

    /**
     * Account settings
     */
    public function accountSettings()
    {
        $user = Auth::user();
        return view('franchisingAdmin.profile.settings', compact('user'));
    }

    /**
     * Update account status
     */
    public function updateAccountStatus(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'status' => 'required|in:active,inactive'
        ]);

        $user->status = $request->status;
        $user->is_active = $request->status === 'active' ? 1 : 0;
        $user->save();

        if ($request->status === 'inactive') {
            Auth::logout();
            return redirect()->route('login')->with('success', 'Your account has been deactivated.');
        }

        return redirect()->route('franchisingAdmin.profile')
            ->with('success', 'Account status updated successfully!');
    }
}
