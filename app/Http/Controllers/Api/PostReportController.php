<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\ContentReport;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PostReportController extends Controller
{
    /**
     * POST .../posts/contents/{content}/report
     * Any authenticated role can report another user's live post.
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
                'data' => $this->payload($existing),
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
            'data' => $this->payload($report),
        ], 201);
    }

    private function payload(ContentReport $report): array
    {
        return [
            'id' => $report->id,
            'content_id' => $report->content_id,
            'reason' => $report->reason,
            'details' => $report->details,
            'status' => $report->status,
            'created_at' => optional($report->created_at)->toISOString(),
        ];
    }
}
