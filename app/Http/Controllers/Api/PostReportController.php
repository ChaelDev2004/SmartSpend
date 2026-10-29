<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\ContentReport;
use App\Models\Event;
use App\Models\EventReport;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PostReportController extends Controller
{
    /**
     * GET .../reports/mine
     * Reports filed by the signed-in member (shown on their profile).
     */
    public function mine(Request $request): JsonResponse
    {
        $contentReports = ContentReport::query()
            ->with(['content:id,title,status,created_by'])
            ->where('reporter_id', Auth::id())
            ->latest()
            ->get()
            ->map(fn (ContentReport $report) => $this->contentPayload($report));

        $eventReports = EventReport::query()
            ->with(['event:id,title,status,created_by,posted_at,cancelled_at'])
            ->where('reporter_id', Auth::id())
            ->latest()
            ->get()
            ->map(fn (EventReport $report) => $this->eventPayload($report));

        return response()->json([
            'success' => true,
            'data' => [
                'contents' => $contentReports->values(),
                'events' => $eventReports->values(),
                'counts' => [
                    'contents' => $contentReports->count(),
                    'events' => $eventReports->count(),
                    'pending' => $contentReports->where('status', ContentReport::STATUS_PENDING)->count()
                        + $eventReports->where('status', EventReport::STATUS_PENDING)->count(),
                ],
            ],
        ]);
    }

    /**
     * POST .../contents/{content}/report  (or posts/contents/{content}/report)
     */
    public function store(Request $request, Content $content): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|in:' . implode(',', ContentReport::REASONS),
            'details' => 'nullable|string|max:500',
        ]);

        if ($content->status !== 'approved') {
            return response()->json([
                'success' => false,
                'message' => 'Only published posts can be reported.',
            ], 422);
        }

        if ((int) $content->created_by === (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot report your own post.',
            ], 422);
        }

        $existing = ContentReport::where('content_id', $content->id)
            ->where('reporter_id', Auth::id())
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'You already reported this post. Admins will review it.',
                'data' => $this->contentPayload($existing),
            ]);
        }

        $report = ContentReport::create([
            'content_id' => $content->id,
            'reporter_id' => Auth::id(),
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => ContentReport::STATUS_PENDING,
        ]);

        try {
            NotificationService::notifyAdmins('post_reported', [
                'title' => 'Post reported',
                'message' => Auth::user()->name . ' reported "' . $content->title . '" (' . $validated['reason'] . ').',
                'content_id' => $content->id,
                'report_id' => $report->id,
                'reason' => $validated['reason'],
                'icon' => 'flag',
                'color' => 'danger',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to notify admins of post report: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Report submitted. Admins can suspend or remove this post.',
            'data' => $this->contentPayload($report),
        ], 201);
    }

    /**
     * POST .../events/{event}/report  (or posts/events/{event}/report)
     */
    public function storeEvent(Request $request, Event $event): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|in:' . implode(',', EventReport::REASONS),
            'details' => 'nullable|string|max:500',
        ]);

        if (! $event->isVisible()) {
            return response()->json([
                'success' => false,
                'message' => 'Only published events can be reported.',
            ], 422);
        }

        if ((int) $event->created_by === (int) Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot report your own event.',
            ], 422);
        }

        $existing = EventReport::where('event_id', $event->id)
            ->where('reporter_id', Auth::id())
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => 'You already reported this event. Admins will review it.',
                'data' => $this->eventPayload($existing),
            ]);
        }

        $report = EventReport::create([
            'event_id' => $event->id,
            'reporter_id' => Auth::id(),
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => EventReport::STATUS_PENDING,
        ]);

        try {
            NotificationService::notifyAdmins('event_reported', [
                'title' => 'Event reported',
                'message' => Auth::user()->name . ' reported event "' . $event->title . '" (' . $validated['reason'] . ').',
                'event_id' => $event->id,
                'report_id' => $report->id,
                'reason' => $validated['reason'],
                'icon' => 'flag',
                'color' => 'danger',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to notify admins of event report: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Report submitted. Admins will review this event.',
            'data' => $this->eventPayload($report),
        ], 201);
    }

    private function contentPayload(ContentReport $report): array
    {
        $report->loadMissing('content:id,title,status,created_by');

        return [
            'id' => $report->id,
            'type' => 'content',
            'content_id' => $report->content_id,
            'title' => optional($report->content)->title,
            'target_status' => optional($report->content)->status,
            'reason' => $report->reason,
            'details' => $report->details,
            'status' => $report->status,
            'created_at' => optional($report->created_at)->toISOString(),
        ];
    }

    private function eventPayload(EventReport $report): array
    {
        $report->loadMissing('event:id,title,status,created_by');

        return [
            'id' => $report->id,
            'type' => 'event',
            'event_id' => $report->event_id,
            'title' => optional($report->event)->title,
            'target_status' => optional($report->event)->status,
            'reason' => $report->reason,
            'details' => $report->details,
            'status' => $report->status,
            'created_at' => optional($report->created_at)->toISOString(),
        ];
    }
}
