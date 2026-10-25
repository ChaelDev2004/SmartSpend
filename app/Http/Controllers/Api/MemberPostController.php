<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Event;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MemberPostController extends Controller
{
    /**
     * GET /api/posts
     * Content and events posted by the signed-in member, with status.
     */
    public function index(): JsonResponse
    {
        $contents = Content::query()->where('created_by', Auth::id())->latest()->get();
        $events = Event::query()->where('created_by', Auth::id())->latest()->get();

        return response()->json([
            'success' => true,
            'data' => [
                'contents' => $contents->map(fn (Content $content) => $this->contentPayload($content))->values(),
                'events' => $events->map(fn (Event $event) => $this->eventPayload($event))->values(),
                'counts' => [
                    'contents' => [
                        'pending' => $contents->where('status', 'pending')->count(),
                        'approved' => $contents->where('status', 'approved')->count(),
                        'rejected' => $contents->where('status', 'rejected')->count(),
                    ],
                    'events' => [
                        'pending' => $events->filter(fn (Event $event) => ! $event->posted_at && $event->status === 'pending' && ! $event->cancelled_at)->count(),
                        'posted' => $events->filter(fn (Event $event) => $event->isPosted())->count(),
                        'rejected' => $events->where('status', 'rejected')->count(),
                    ],
                ],
            ],
        ]);
    }

    /**
     * GET /api/posts/contents
     */
    public function contents(Request $request): JsonResponse
    {
        $contents = $this->contentQuery($request)->get();

        return response()->json([
            'success' => true,
            'data' => $contents->map(fn (Content $content) => $this->contentPayload($content))->values(),
        ]);
    }

    /**
     * POST /api/posts/contents
     */
    public function storeContent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
        ]);

        $content = Content::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? 'general',
            'created_by' => Auth::id(),
            'status' => 'pending',
            'view_count' => 0,
        ]);

        try {
            NotificationService::notifySuperAdmins('content_pending', [
                'title' => 'Content waiting for approval',
                'message' => Auth::user()->name . ' posted content "' . $content->title . '". It stays hidden until you approve it.',
                'icon' => 'file-lines',
                'color' => 'warning',
                'link' => route('superadmin.content.pending'),
                'action_url' => route('superadmin.content.pending'),
                'action_text' => 'Review content',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to notify super admins of pending content: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Content submitted. It stays pending until Super Admin approves it.',
            'data' => $this->contentPayload($content),
        ], 201);
    }

    /**
     * GET /api/posts/contents/{content}
     */
    public function showContent(Content $content): JsonResponse
    {
        $this->assertOwner($content->created_by);

        return response()->json([
            'success' => true,
            'data' => $this->contentPayload($content),
        ]);
    }

    /**
     * GET /api/posts/events
     */
    public function events(Request $request): JsonResponse
    {
        $events = $this->eventQuery($request)->get();

        return response()->json([
            'success' => true,
            'data' => $events->map(fn (Event $event) => $this->eventPayload($event))->values(),
        ]);
    }

    /**
     * POST /api/posts/events
     */
    public function storeEvent(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'event_date' => 'required|date|after_or_equal:today',
            'location' => 'nullable|string|max:255',
        ]);

        $event = Event::create([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'event_date' => $validated['event_date'],
            'location' => $validated['location'] ?? null,
            'created_by' => Auth::id(),
            'status' => 'pending',
            'posted_by' => null,
            'posted_at' => null,
        ]);

        try {
            NotificationService::notifySuperAdmins('event_pending_post', [
                'title' => 'Event waiting to be posted',
                'message' => Auth::user()->name . ' posted event "' . $event->title . '". It stays hidden until you post it.',
                'icon' => 'calendar',
                'color' => 'warning',
                'link' => route('superadmin.events.post'),
                'action_url' => route('superadmin.events.post'),
                'action_text' => 'Review event',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to notify super admins of pending event: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Event submitted. It stays hidden until Super Admin posts it.',
            'data' => $this->eventPayload($event),
        ], 201);
    }

    /**
     * GET /api/posts/events/{event}
     */
    public function showEvent(Event $event): JsonResponse
    {
        $this->assertOwner($event->created_by);

        return response()->json([
            'success' => true,
            'data' => $this->eventPayload($event),
        ]);
    }

    private function contentQuery(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,approved,rejected',
        ]);

        return Content::query()
            ->where('created_by', Auth::id())
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest();
    }

    private function eventQuery(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,posted,rejected,cancelled',
        ]);

        return Event::query()
            ->where('created_by', Auth::id())
            ->when($validated['status'] ?? null, function ($query, $status) {
                if ($status === 'posted') {
                    $query->posted();

                    return;
                }

                if ($status === 'cancelled') {
                    $query->whereNotNull('cancelled_at');

                    return;
                }

                if ($status === 'pending') {
                    $query->where('status', 'pending')->whereNull('posted_at')->whereNull('cancelled_at');

                    return;
                }

                $query->where('status', $status);
            })
            ->latest();
    }

    private function contentPayload(Content $content): array
    {
        return [
            'id' => $content->id,
            'title' => $content->title,
            'body' => $content->body,
            'type' => $content->type,
            'category' => $content->category,
            'status' => $content->status,
            'status_label' => match ($content->status) {
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                default => 'Pending',
            },
            'rejection_reason' => $content->rejection_reason,
            'approved_at' => optional($content->approved_at)->toISOString(),
            'rejected_at' => optional($content->rejected_at)->toISOString(),
            'created_at' => optional($content->created_at)->toISOString(),
            'updated_at' => optional($content->updated_at)->toISOString(),
        ];
    }

    private function eventPayload(Event $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'description' => $event->description,
            'event_date' => optional($event->event_date)->toISOString(),
            'event_date_formatted' => optional($event->event_date)->format('M d, Y'),
            'location' => $event->location,
            'status' => $event->status,
            'status_label' => $this->eventStatusLabel($event),
            'is_posted' => $event->isPosted(),
            'posted_at' => optional($event->posted_at)->toISOString(),
            'cancelled_at' => optional($event->cancelled_at)->toISOString(),
            'created_at' => optional($event->created_at)->toISOString(),
            'updated_at' => optional($event->updated_at)->toISOString(),
        ];
    }

    private function eventStatusLabel(Event $event): string
    {
        if ($event->cancelled_at) {
            return 'Cancelled';
        }

        if ($event->posted_at) {
            return 'Posted';
        }

        return match ($event->status) {
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            default => 'Pending',
        };
    }

    private function assertOwner($createdBy): void
    {
        if ((int) $createdBy !== (int) Auth::id()) {
            abort(404);
        }
    }
}
