<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\UserResource;
use App\Mail\FranchiseApplicationStatus;
use App\Mail\SendUserCredentials;
use App\Models\Content;
use App\Models\Document;
use App\Models\Event;
use App\Models\FranchiseApplication;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubAdminController extends Controller
{
    private const DOCUMENT_ROLES = [
        'admin',
        'cbma_student',
        'instructor_admin',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'franchising_admin',
        'sub_admin',
        'all',
    ];

    private const MANAGEABLE_USER_ROLES = [
        'sub_admin',
        'cbma_student',
        'guest',
    ];

    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:sub_admin']);
    }

    /**
     * GET /api/sub-admin/dashboard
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

        return response()->json([
            'success' => true,
            'data' => [
                'period' => [
                    'from' => $fromDate->toDateString(),
                    'to' => $toDate->toDateString(),
                    'days' => $period,
                ],
                'content_stats' => [
                    'pending' => Content::where('status', 'pending')->count(),
                    'approved' => Content::where('status', 'approved')
                        ->whereBetween('updated_at', [$fromDate, $toDate])->count(),
                    'rejected' => Content::where('status', 'rejected')
                        ->whereBetween('updated_at', [$fromDate, $toDate])->count(),
                    'total' => Content::whereBetween('created_at', [$fromDate, $toDate])->count(),
                    'all_time' => Content::count(),
                ],
                'event_stats' => [
                    'total' => Event::whereBetween('created_at', [$fromDate, $toDate])->count(),
                    'upcoming' => Event::where('event_date', '>=', now())->count(),
                    'past' => Event::where('event_date', '<', now())->count(),
                    'all_time' => Event::count(),
                ],
                'user_stats' => [
                    'total' => User::notArchived()->count(),
                    'active' => User::notArchived()->where('is_active', true)->count(),
                    'inactive' => User::notArchived()->where('is_active', false)->count(),
                    'new_in_period' => User::notArchived()
                        ->whereBetween('created_at', [$fromDate, $toDate])->count(),
                ],
                'document_stats' => [
                    'total' => Document::count(),
                    'published' => Document::where('is_published', true)->count(),
                ],
                'franchise_stats' => [
                    'pending' => FranchiseApplication::where('status', 'pending')->count(),
                    'under_review' => FranchiseApplication::where('status', 'under_review')->count(),
                    'approved' => FranchiseApplication::where('status', 'approved')->count(),
                    'rejected' => FranchiseApplication::where('status', 'rejected')->count(),
                    'total' => FranchiseApplication::count(),
                ],
                'recent_pending_content' => Content::with('creator')
                    ->where('status', 'pending')
                    ->latest()
                    ->take(5)
                    ->get()
                    ->map(fn (Content $c) => $this->formatContent($c)),
                'recent_events' => Event::with('creator')->latest()->take(5)->get(),
                'recent_users' => UserResource::collection(
                    User::notArchived()->latest()->take(5)->get()
                ),
                'recent_applications' => FranchiseApplication::with('user')
                    ->latest()
                    ->take(5)
                    ->get(),
            ],
        ]);
    }

    // ─── Content ───────────────────────────────────────────────────────────────

    public function contentIndex(Request $request)
    {
        $query = Content::with(['creator', 'approver', 'rejector'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $contents = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => collect($contents->items())->map(fn (Content $c) => $this->formatContent($c)),
            'meta' => $this->paginationMeta($contents),
            'stats' => [
                'pending' => Content::where('status', 'pending')->count(),
                'approved' => Content::where('status', 'approved')->count(),
                'rejected' => Content::where('status', 'rejected')->count(),
                'total' => Content::count(),
            ],
        ]);
    }

    public function pendingContent(Request $request)
    {
        $request->merge(['status' => 'pending']);

        return $this->contentIndex($request);
    }

    public function showContent(Content $content)
    {
        $content->load(['creator', 'approver', 'rejector']);

        return response()->json([
            'success' => true,
            'data' => $this->formatContent($content),
        ]);
    }

    public function approveContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'remarks' => 'nullable|string|max:500',
        ]);

        $content->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejected_by' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        try {
            NotificationService::notifyContentApproved($content, $content->creator);
        } catch (\Throwable $e) {
            Log::warning('Content approval notification failed: ' . $e->getMessage());
        }

        $content->load(['creator', 'approver', 'rejector']);

        return response()->json([
            'success' => true,
            'message' => 'Content approved successfully.',
            'data' => $this->formatContent($content),
        ]);
    }

    public function rejectContent(Request $request, Content $content)
    {
        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $content->update([
            'status' => 'rejected',
            'rejected_by' => Auth::id(),
            'rejected_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
            'approved_by' => null,
            'approved_at' => null,
        ]);

        try {
            NotificationService::notifyContentRejected(
                $content,
                $content->creator,
                $validated['rejection_reason']
            );
        } catch (\Throwable $e) {
            Log::warning('Content rejection notification failed: ' . $e->getMessage());
        }

        $content->load(['creator', 'approver', 'rejector']);

        return response()->json([
            'success' => true,
            'message' => 'Content rejected successfully.',
            'data' => $this->formatContent($content),
        ]);
    }

    public function bulkApproveContent(Request $request)
    {
        $validated = $request->validate([
            'content_ids' => 'required|array|min:1',
            'content_ids.*' => 'integer|exists:contents,id',
            'remarks' => 'nullable|string|max:500',
        ]);

        $updated = Content::whereIn('id', $validated['content_ids'])->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'rejected_by' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
            'remarks' => $validated['remarks'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$updated} content item(s) approved.",
            'updated_count' => $updated,
        ]);
    }

    public function bulkRejectContent(Request $request)
    {
        $validated = $request->validate([
            'content_ids' => 'required|array|min:1',
            'content_ids.*' => 'integer|exists:contents,id',
            'rejection_reason' => 'required|string|max:500',
        ]);

        $updated = Content::whereIn('id', $validated['content_ids'])->update([
            'status' => 'rejected',
            'rejected_by' => Auth::id(),
            'rejected_at' => now(),
            'rejection_reason' => $validated['rejection_reason'],
            'approved_by' => null,
            'approved_at' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => "{$updated} content item(s) rejected.",
            'updated_count' => $updated,
        ]);
    }

    public function destroyContent(Content $content)
    {
        if (!in_array($content->status, ['pending', 'draft', 'rejected'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Only pending, draft, or rejected content can be deleted.',
            ], 422);
        }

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

    // ─── Events ────────────────────────────────────────────────────────────────

    public function eventsIndex(Request $request)
    {
        $query = Event::with('creator')->latest('event_date');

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

        $perPage = min((int) $request->get('per_page', 15), 100);
        $events = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $events->items(),
            'meta' => $this->paginationMeta($events),
            'stats' => [
                'total' => Event::count(),
                'upcoming' => Event::where('event_date', '>=', now())->count(),
                'past' => Event::where('event_date', '<', now())->count(),
                'pending' => Event::where('status', 'pending')->count(),
                'approved' => Event::where('status', 'approved')->count(),
            ],
        ]);
    }

    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'required|date|after_or_equal:today',
            'location' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,approved,cancelled,completed',
            'image' => 'nullable|image|max:5120',
        ]);

        $payload = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'event_date' => $validated['event_date'],
            'location' => $validated['location'] ?? '',
            'created_by' => Auth::id(),
            'status' => $validated['status'] ?? 'pending',
        ];

        if ($request->hasFile('image')) {
            $payload['image'] = $request->file('image')->store('events', 'public');
        }

        $event = Event::create($payload);

        try {
            NotificationService::notifyEventCreated($event, Auth::user());
        } catch (\Throwable $e) {
            Log::warning('Event creation notification failed: ' . $e->getMessage());
        }

        $event->load('creator');

        return response()->json([
            'success' => true,
            'message' => 'Event created successfully.',
            'data' => $event,
        ], 201);
    }

    public function showEvent(Event $event)
    {
        $event->load('creator');

        return response()->json([
            'success' => true,
            'data' => $event,
        ]);
    }

    public function updateEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'event_date' => 'required|date',
            'location' => 'nullable|string|max:255',
            'status' => 'required|in:pending,approved,cancelled,completed',
            'is_featured' => 'nullable|boolean',
            'image' => 'nullable|image|max:5120',
            'remove_image' => 'nullable|boolean',
        ]);

        $payload = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? '',
            'event_date' => $validated['event_date'],
            'location' => $validated['location'] ?? '',
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
        ];

        if ($request->boolean('remove_image') && $event->image) {
            Storage::disk('public')->delete($event->image);
            $payload['image'] = null;
        }

        if ($request->hasFile('image')) {
            if ($event->image) {
                Storage::disk('public')->delete($event->image);
            }
            $payload['image'] = $request->file('image')->store('events', 'public');
        }

        $event->update($payload);
        $event->load('creator');

        return response()->json([
            'success' => true,
            'message' => 'Event updated successfully.',
            'data' => $event,
        ]);
    }

    public function deleteEvent(Event $event)
    {
        if (Auth::id() !== (int) $event->created_by && !Auth::user()?->hasRole('admin')) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to delete this event.',
            ], 403);
        }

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

    public function approveEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'approval_remarks' => 'nullable|string|max:500',
        ]);

        $event->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'approval_remarks' => $validated['approval_remarks'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Event approved successfully.',
            'data' => $event->fresh('creator'),
        ]);
    }

    public function cancelEvent(Request $request, Event $event)
    {
        $validated = $request->validate([
            'cancel_reason' => 'nullable|string|max:500',
        ]);

        $event->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => Auth::id(),
            'cancel_reason' => $validated['cancel_reason'] ?? null,
        ]);

        try {
            NotificationService::notifyEventCancelled($event, $validated['cancel_reason'] ?? null);
        } catch (\Throwable $e) {
            Log::warning('Event cancel notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Event cancelled successfully.',
            'data' => $event->fresh('creator'),
        ]);
    }

    // ─── Documents ─────────────────────────────────────────────────────────────

    public function documentsIndex(Request $request)
    {
        $query = Document::with('uploader')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('file_name', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->has('is_published')) {
            $query->where('is_published', filter_var($request->is_published, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('is_featured')) {
            $query->where('is_featured', filter_var($request->is_featured, FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $documents = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => collect($documents->items())->map(fn (Document $d) => $this->formatDocument($d)),
            'meta' => $this->paginationMeta($documents),
            'stats' => [
                'total' => Document::count(),
                'published' => Document::where('is_published', true)->count(),
                'featured' => Document::where('is_featured', true)->count(),
            ],
            'categories' => Document::distinct()->whereNotNull('category')->orderBy('category')->pluck('category'),
            'allowed_roles' => self::DOCUMENT_ROLES,
        ]);
    }

    public function storeDocument(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'file' => 'required|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,rar,jpg,jpeg,png,gif|max:51200',
            'viewable_by' => 'required|array|min:1',
            'viewable_by.*' => 'in:' . implode(',', self::DOCUMENT_ROLES),
            'is_published' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'requires_login' => 'nullable|boolean',
            'password' => 'nullable|string|min:6|max:100',
            'expires_at' => 'nullable|date|after:now',
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        $fileName = time() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
        $path = $file->storeAs('documents', $fileName, 'public');

        $document = Document::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'file_path' => $path,
            'file_name' => $originalName,
            'file_type' => $extension,
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
            'viewable_by' => array_values(array_unique($validated['viewable_by'])),
            'is_published' => $request->boolean('is_published'),
            'is_featured' => $request->boolean('is_featured'),
            'requires_login' => $request->boolean('requires_login'),
            'password' => $request->filled('password') ? Hash::make($validated['password']) : null,
            'expires_at' => $validated['expires_at'] ?? null,
            'view_count' => 0,
            'download_count' => 0,
        ]);

        try {
            NotificationService::notifyDocumentUploaded($document);
        } catch (\Throwable $e) {
            Log::warning('Document upload notification failed: ' . $e->getMessage());
        }

        $document->load('uploader');

        return response()->json([
            'success' => true,
            'message' => 'Document uploaded successfully.',
            'data' => $this->formatDocument($document),
        ], 201);
    }

    public function showDocument(Document $document)
    {
        $document->load('uploader');

        return response()->json([
            'success' => true,
            'data' => $this->formatDocument($document),
        ]);
    }

    public function updateDocument(Request $request, Document $document)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:100',
            'file' => 'nullable|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,rar,jpg,jpeg,png,gif|max:51200',
            'viewable_by' => 'required|array|min:1',
            'viewable_by.*' => 'in:' . implode(',', self::DOCUMENT_ROLES),
            'is_published' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'requires_login' => 'nullable|boolean',
            'password' => 'nullable|string|min:6|max:100',
            'remove_password' => 'nullable|boolean',
            'expires_at' => 'nullable|date',
        ]);

        $payload = [
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'viewable_by' => array_values(array_unique($validated['viewable_by'])),
            'is_published' => $request->boolean('is_published'),
            'is_featured' => $request->boolean('is_featured'),
            'requires_login' => $request->boolean('requires_login'),
            'expires_at' => $validated['expires_at'] ?? null,
        ];

        if ($request->hasFile('file')) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $extension = strtolower($file->getClientOriginalExtension());
            $fileName = time() . '_' . Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $extension;
            $payload['file_path'] = $file->storeAs('documents', $fileName, 'public');
            $payload['file_name'] = $originalName;
            $payload['file_type'] = $extension;
            $payload['file_size'] = $file->getSize();
        }

        if ($request->boolean('remove_password')) {
            $payload['password'] = null;
        } elseif ($request->filled('password')) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $document->update($payload);
        $document->load('uploader');

        return response()->json([
            'success' => true,
            'message' => 'Document updated successfully.',
            'data' => $this->formatDocument($document),
        ]);
    }

    public function destroyDocument(Document $document)
    {
        if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
            Storage::disk('public')->delete($document->file_path);
        }

        $document->delete();

        return response()->json([
            'success' => true,
            'message' => 'Document deleted successfully.',
        ]);
    }

    // ─── Users ─────────────────────────────────────────────────────────────────

    public function usersIndex(Request $request)
    {
        $query = User::query()->notArchived();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('student_id', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true)->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', 'active');
                });
            } elseif ($request->status === 'inactive') {
                $query->where(function ($q) {
                    $q->where('is_active', false)->orWhere('status', 'inactive');
                });
            } elseif (in_array($request->status, ['pending', 'suspended'], true)) {
                $query->where('status', $request->status);
            }
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $users = $query->latest()->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($users),
            'meta' => $this->paginationMeta($users),
            'stats' => [
                'total' => User::notArchived()->count(),
                'active' => User::notArchived()->where('is_active', true)->count(),
                'inactive' => User::notArchived()->where('is_active', false)->count(),
                'archived' => User::archived()->count(),
                'role_counts' => [
                    'sub_admin' => User::notArchived()->where('role', 'sub_admin')->count(),
                    'cbma_student' => User::notArchived()->where('role', 'cbma_student')->count(),
                    'guest' => User::notArchived()->where('role', 'guest')->count(),
                ],
            ],
        ]);
    }

    public function storeUser(Request $request)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:' . implode(',', self::MANAGEABLE_USER_ROLES),
            'is_active' => 'nullable|boolean',
            'password' => 'nullable|string|min:8|max:100',
            'send_credentials' => 'nullable|boolean',
        ];

        if ($request->role === 'cbma_student') {
            $rules['student_id'] = 'nullable|unique:users,student_id';
        }

        $validated = $request->validate($rules);
        $password = $validated['password'] ?? Str::random(10);

        if ($request->role === 'cbma_student' && empty($validated['student_id'])) {
            $year = now()->year;
            $lastStudent = User::whereNotNull('student_id')
                ->whereYear('created_at', $year)
                ->orderBy('id', 'desc')
                ->first();
            $next = $lastStudent ? intval(substr($lastStudent->student_id, -4)) + 1 : 1;
            $validated['student_id'] = $year . str_pad($next, 4, '0', STR_PAD_LEFT);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'student_id' => $validated['student_id'] ?? null,
            'password' => Hash::make($password),
            'is_active' => $validated['is_active'] ?? true,
            'status' => ($validated['is_active'] ?? true) ? 'active' : 'inactive',
        ]);

        $emailStatus = null;
        if ($request->boolean('send_credentials', true)) {
            try {
                Mail::to($user->email)->send(new SendUserCredentials($user, $password));
                $emailStatus = 'Login credentials emailed.';
            } catch (\Throwable $e) {
                Log::error('User credentials email failed: ' . $e->getMessage());
                $emailStatus = 'User created but email sending failed.';
            }
        }

        try {
            NotificationService::notifyUserCreated($user, Auth::user());
        } catch (\Throwable $e) {
            Log::warning('User created notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'User created successfully.',
            'email_status' => $emailStatus,
            'temporary_password' => $request->boolean('send_credentials', true) ? null : $password,
            'data' => new UserResource($user),
        ], 201);
    }

    public function showUser(User $user)
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => ['required', 'in:' . implode(',', self::MANAGEABLE_USER_ROLES)],
            'is_active' => ['nullable', 'boolean'],
            'student_id' => [
                'nullable',
                Rule::unique('users', 'student_id')->ignore($user->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'student_id' => $validated['student_id'] ?? $user->student_id,
        ];

        if ($request->has('is_active')) {
            $payload['is_active'] = $request->boolean('is_active');
            $payload['status'] = $request->boolean('is_active') ? 'active' : 'inactive';
        }

        if (!empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully.',
            'data' => new UserResource($user->fresh()),
        ]);
    }

    public function toggleUserStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot change your own status.',
            ], 400);
        }

        $newStatus = !$user->is_active;
        $user->update([
            'is_active' => $newStatus,
            'status' => $newStatus ? 'active' : 'inactive',
        ]);

        try {
            if ($newStatus) {
                NotificationService::notifyUserActivated($user, Auth::user());
            } else {
                NotificationService::notifyUserDeactivated($user, Auth::user());
            }
        } catch (\Throwable $e) {
            Log::warning('User status notification failed: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $newStatus ? 'User activated successfully.' : 'User deactivated successfully.',
            'is_active' => $newStatus,
            'data' => new UserResource($user->fresh()),
        ]);
    }

    // ─── Franchise applications ────────────────────────────────────────────────

    public function franchiseIndex(Request $request)
    {
        $query = FranchiseApplication::with(['user', 'reviewer'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('business_name', 'like', "%{$search}%")
                    ->orWhere('preferred_franchise_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('franchise_type') && $request->franchise_type !== 'all') {
            $query->where('franchise_type', $request->franchise_type);
        }

        $perPage = min((int) $request->get('per_page', 15), 100);
        $applications = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $applications->items(),
            'meta' => $this->paginationMeta($applications),
            'stats' => [
                'total' => FranchiseApplication::count(),
                'pending' => FranchiseApplication::where('status', 'pending')->count(),
                'under_review' => FranchiseApplication::where('status', 'under_review')->count(),
                'approved' => FranchiseApplication::where('status', 'approved')->count(),
                'rejected' => FranchiseApplication::where('status', 'rejected')->count(),
                'more_info_required' => FranchiseApplication::where('status', 'more_info_required')->count(),
                'new_today' => FranchiseApplication::whereDate('created_at', today())->count(),
            ],
        ]);
    }

    public function showFranchiseApplication(FranchiseApplication $application)
    {
        $application->load(['user', 'reviewer']);

        return response()->json([
            'success' => true,
            'data' => $application,
        ]);
    }

    public function startFranchiseReview(FranchiseApplication $application)
    {
        if (!$application->isPending()) {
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
            'data' => $application->fresh(['user', 'reviewer']),
        ]);
    }

    public function approveFranchiseApplication(Request $request, FranchiseApplication $application)
    {
        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        if (!in_array($application->status, ['pending', 'under_review'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'This application cannot be approved at this time.',
            ], 422);
        }

        DB::transaction(function () use ($application, $validated) {
            $application->update([
                'status' => 'approved',
                'admin_notes' => $validated['admin_notes'] ?? null,
                'approved_at' => now(),
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            if ($application->user) {
                $application->user->update([
                    'role' => 'franchising_admin',
                    'franchise_approved_at' => now(),
                ]);
            }

            try {
                NotificationService::notifyFranchiseApplicationStatus(
                    $application,
                    'approved',
                    $validated['admin_notes'] ?? null
                );
            } catch (\Throwable $e) {
                Log::warning('Franchise approval notification failed: ' . $e->getMessage());
            }

            $this->sendFranchiseStatusEmail($application, 'approved');
        });

        return response()->json([
            'success' => true,
            'message' => 'Franchise application approved. User upgraded to franchising admin.',
            'data' => $application->fresh(['user', 'reviewer']),
        ]);
    }

    public function rejectFranchiseApplication(Request $request, FranchiseApplication $application)
    {
        $validated = $request->validate([
            'admin_notes' => 'required|string|max:1000',
        ]);

        if (!in_array($application->status, ['pending', 'under_review'], true)) {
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
            NotificationService::notifyFranchiseApplicationStatus(
                $application,
                'rejected',
                $validated['admin_notes']
            );
        } catch (\Throwable $e) {
            Log::warning('Franchise rejection notification failed: ' . $e->getMessage());
        }

        $this->sendFranchiseStatusEmail($application, 'rejected');

        return response()->json([
            'success' => true,
            'message' => 'Franchise application rejected.',
            'data' => $application->fresh(['user', 'reviewer']),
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

        $this->sendFranchiseStatusEmail($application, 'more_info_required');

        return response()->json([
            'success' => true,
            'message' => 'Request for more information sent to applicant.',
            'data' => $application->fresh(['user', 'reviewer']),
        ]);
    }

    // ─── Notifications ─────────────────────────────────────────────────────────

    public function notifications(Request $request)
    {
        $perPage = min((int) $request->get('per_page', 20), 100);
        $query = Auth::user()->notifications()->latest();

        if ($request->get('filter') === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->get('filter') === 'read') {
            $query->whereNotNull('read_at');
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $notifications = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => NotificationResource::collection($notifications),
            'unread_count' => Auth::user()->unreadNotifications()->count(),
            'meta' => $this->paginationMeta($notifications),
        ]);
    }

    public function markNotificationRead($id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read.',
        ]);
    }

    public function markAllNotificationsRead()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    protected function formatContent(Content $content): array
    {
        $data = $content->toArray();
        $data['description'] = $content->body;
        if ($content->file_path) {
            $data['file_url'] = Storage::disk('public')->url($content->file_path);
        }

        return $data;
    }

    protected function formatDocument(Document $document): array
    {
        $data = $document->toArray();
        if ($document->file_path) {
            $data['file_url'] = Storage::disk('public')->url($document->file_path);
        }
        $data['has_password'] = !empty($document->password);
        unset($data['password']);

        return $data;
    }

    protected function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }

    protected function sendFranchiseStatusEmail(FranchiseApplication $application, string $status): void
    {
        try {
            $user = $application->user;
            if (!$user || !$user->email) {
                return;
            }

            Mail::to($user->email)->send(new FranchiseApplicationStatus([
                'application' => $application,
                'status' => $status,
                'admin_notes' => $application->admin_notes,
                'user' => $user,
            ]));
        } catch (\Throwable $e) {
            Log::warning('Franchise status email failed: ' . $e->getMessage());
        }
    }
}
