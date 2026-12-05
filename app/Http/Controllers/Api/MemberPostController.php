<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Event;
use App\Services\MemberEventMopService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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

        $canPost = Auth::user()->canCreateMemberPosts();
        $canPostMop = Auth::user()->hasApprovedFranchiseApplication();

        return response()->json([
            'success' => true,
            'data' => [
                'can_post' => $canPost,
                'can_post_content' => $canPost,
                'can_post_events' => $canPost,
                'can_post_mop' => $canPostMop,
                'has_approved_franchise' => $canPostMop,
                'contents' => $contents->map(fn (Content $content) => $this->contentPayload($content))->values(),
                'events' => $events->map(fn (Event $event) => $this->eventPayload($event))->values(),
                'counts' => [
                    'contents' => [
                        'pending' => $contents->where('status', 'pending')->count(),
                        'approved' => $contents->where('status', 'approved')->count(),
                        'rejected' => $contents->where('status', 'rejected')->count(),
                        'suspended' => $contents->where('status', 'suspended')->count(),
                    ],
                    'events' => [
                        'pending' => $events->filter(fn (Event $event) => ! $event->posted_at && $event->status === 'pending' && ! $event->cancelled_at)->count(),
                        'posted' => $events->filter(fn (Event $event) => $event->isPosted())->count(),
                        'rejected' => $events->where('status', 'rejected')->count(),
                        'mop' => $events->filter(fn (Event $event) => $event->isMop())->count(),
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
     * Approved business accounts only.
     */
    public function storeContent(Request $request): JsonResponse
    {
        if ($denied = $this->postingDeniedResponse()) {
            return $denied;
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,mp4,mov,pdf|max:10240',
        ]);

        $filePath = null;
        $fileType = null;
        if ($request->hasFile('file')) {
            $filePath = $request->file('file')->store('member_posts', 'public');
            $fileType = $request->file('file')->getClientOriginalExtension();
        }

        $content = Content::create([
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? 'general',
            'viewable_by' => ['all'],
            'file_path' => $filePath,
            'file_type' => $fileType,
            'created_by' => Auth::id(),
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
            'view_count' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Post published. Other users can see it now. Reports go to admin for review.',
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
     * PUT|POST /api/posts/contents/{content}
     * Owner-only update (guest / working / non-working).
     */
    public function updateContent(Request $request, Content $content): JsonResponse
    {
        $this->assertOwner($content->created_by);

        if ($denied = $this->postingDeniedResponse()) {
            return $denied;
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:text,image,video,pdf',
            'category' => 'nullable|string|max:255',
            'file' => 'nullable|file|mimes:jpg,jpeg,png,gif,webp,mp4,mov,pdf|max:10240',
            'remove_file' => 'nullable|boolean',
        ]);

        $payload = [
            'title' => $validated['title'],
            'body' => $validated['body'],
            'type' => $validated['type'],
            'category' => $validated['category'] ?? $content->category ?? 'general',
        ];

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
            $payload['file_path'] = $request->file('file')->store('member_posts', 'public');
            $payload['file_type'] = $request->file('file')->getClientOriginalExtension();
        }

        $content->update($payload);

        return response()->json([
            'success' => true,
            'message' => 'Post updated.',
            'data' => $this->contentPayload($content->fresh()),
        ]);
    }

    /**
     * DELETE /api/posts/contents/{content}
     */
    public function destroyContent(Content $content): JsonResponse
    {
        $this->assertOwner($content->created_by);

        if ($content->file_path && Storage::disk('public')->exists($content->file_path)) {
            Storage::disk('public')->delete($content->file_path);
        }

        $contentId = $content->id;
        $content->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post deleted.',
            'data' => ['id' => $contentId],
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
     * Approved business accounts only. MOP requires the same unlock.
     */
    public function storeEvent(Request $request, MemberEventMopService $mop): JsonResponse
    {
        if ($denied = $this->postingDeniedResponse()) {
            return $denied;
        }

        $payload = $mop->resolve($request, Auth::user());

        $event = Event::create(array_merge($payload, [
            'created_by' => Auth::id(),
            'status' => Event::STATUS_PENDING,
            'posted_by' => null,
            'posted_at' => null,
        ]));

        NotificationService::notifyEventCreated($event, Auth::user());

        return response()->json([
            'success' => true,
            'message' => $event->isMop()
                ? 'MOP event submitted for Super Admin approval. It will appear after it is posted.'
                : 'Event submitted for Super Admin approval. It will appear after it is posted.',
            'data' => $this->eventPayload($event->fresh()),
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

    /**
     * PUT /api/posts/events/{event}
     * Owner-only update (guest / working / non-working).
     */
    public function updateEvent(Request $request, Event $event, MemberEventMopService $mop): JsonResponse
    {
        $this->assertOwner($event->created_by);

        if ($denied = $this->postingDeniedResponse()) {
            return $denied;
        }

        $payload = $mop->resolve($request, Auth::user(), $event, false);
        $event->update($payload);

        return response()->json([
            'success' => true,
            'message' => $event->fresh()->isMop()
                ? 'MOP event updated.'
                : 'Event updated.',
            'data' => $this->eventPayload($event->fresh()),
        ]);
    }

    /**
     * DELETE /api/posts/events/{event}
     */
    public function destroyEvent(Event $event): JsonResponse
    {
        $this->assertOwner($event->created_by);

        if ($event->image && Storage::disk('public')->exists($event->image)) {
            Storage::disk('public')->delete($event->image);
        }
        if ($event->payment_qr_path && Storage::disk('public')->exists($event->payment_qr_path)) {
            Storage::disk('public')->delete($event->payment_qr_path);
        }

        $eventId = $event->id;
        $event->delete();

        return response()->json([
            'success' => true,
            'message' => 'Event deleted.',
            'data' => ['id' => $eventId],
        ]);
    }

    private function contentQuery(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,approved,rejected,suspended',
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
        $fileUrl = $content->file_url;
        $fileType = $content->file_type
            ?: ($content->file_path
                ? strtolower((string) pathinfo((string) $content->file_path, PATHINFO_EXTENSION))
                : null);

        return [
            'id' => $content->id,
            'title' => $content->title,
            'body' => $content->body,
            'type' => $content->type,
            'category' => $content->category,
            'status' => $content->status,
            'status_label' => match ($content->status) {
                'approved' => 'Published',
                'rejected' => 'Rejected',
                'suspended' => 'Suspended',
                default => 'Pending',
            },
            'file_url' => $fileUrl,
            'file_type' => $fileType ?: null,
            'file_name' => $content->file_path ? basename((string) $content->file_path) : null,
            'mime_type' => $fileType
                ? \App\Support\FilePreview::mime((string) ($content->file_path ?: ('file.'.$fileType)), '')
                : null,
            'kind' => $content->type ?: ($fileType
                ? \App\Support\FilePreview::kind((string) ($content->file_path ?: ('file.'.$fileType)), '')
                : null),
            'image_url' => $content->type === 'image' ? $fileUrl : ($content->first_image ?: null),
            'video_url' => $content->type === 'video'
                ? ($content->video_url ?: $fileUrl)
                : null,
            'rejection_reason' => $content->rejection_reason,
            'suspension_reason' => $content->suspension_reason,
            'approved_at' => optional($content->approved_at)->toISOString(),
            'rejected_at' => optional($content->rejected_at)->toISOString(),
            'suspended_at' => optional($content->suspended_at)->toISOString(),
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
            'image_url' => $event->attachmentIsImage() ? $event->image_url : null,
            'file_url' => $event->image
                ? \App\Support\FilePreview::storageUrl($event->image)
                : null,
            'file_type' => $event->attachmentExtension(),
            'file_name' => $event->image ? basename((string) $event->image) : null,
            'posted_at' => optional($event->posted_at)->toISOString(),
            'cancelled_at' => optional($event->cancelled_at)->toISOString(),
            'purpose' => $event->isMop() ? Event::PURPOSE_MOP : $event->purpose,
            'purpose_label' => $event->purposeLabel(),
            'is_mop' => $event->isMop(),
            'payment_enabled' => (bool) $event->payment_enabled,
            'payment_amount' => $event->payment_amount !== null ? (float) $event->payment_amount : null,
            'paid_slots' => $event->paid_slots,
            'payment_method' => $event->payment_method,
            'payment_account_name' => $event->payment_account_name,
            'payment_account_number' => $event->payment_account_number,
            'payment_qr_url' => $event->payment_qr_url,
            'mop_roles' => $event->mop_roles ?? [],
            'can_post' => Auth::user()?->canCreateMemberPosts() ?? false,
            'can_post_mop' => Auth::user()?->hasApprovedFranchiseApplication() ?? false,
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

    private function postingDeniedResponse(): ?JsonResponse
    {
        if (Auth::user()?->canCreateMemberPosts()) {
            return null;
        }

        return response()->json([
            'success' => false,
            'message' => 'Posting unlocks after Super Admin approves your franchise application.',
            'can_post' => false,
            'can_post_mop' => false,
            'has_approved_franchise' => false,
        ], 403);
    }

    private function assertOwner($createdBy): void
    {
        if ((int) $createdBy !== (int) Auth::id()) {
            abort(404);
        }
    }
}
