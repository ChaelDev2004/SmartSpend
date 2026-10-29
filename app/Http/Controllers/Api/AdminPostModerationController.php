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
use Illuminate\Support\Facades\Storage;

class AdminPostModerationController extends Controller
{
    /**
     * GET /api/admin/posts/reports
     */
    public function reports(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,reviewed,dismissed',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $reports = ContentReport::query()
            ->with(['content.creator:id,name,email,role', 'reporter:id,name,email,role'])
            ->when($validated['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate((int) ($validated['per_page'] ?? 20));

        return response()->json([
            'success' => true,
            'data' => $reports->getCollection()->map(fn (ContentReport $report) => $this->reportPayload($report))->values(),
            'meta' => [
                'current_page' => $reports->currentPage(),
                'last_page' => $reports->lastPage(),
                'per_page' => $reports->perPage(),
                'total' => $reports->total(),
            ],
        ]);
    }

    /**
     * GET /api/admin/posts/reported
     * Posts that have at least one report (for moderation queue).
     */
    public function reportedPosts(Request $request): JsonResponse
    {
        $posts = Content::query()
            ->with(['creator:id,name,email,role'])
            ->withCount([
                'reports',
                'reports as pending_reports_count' => fn ($q) => $q->where('status', ContentReport::STATUS_PENDING),
            ])
            ->whereHas('reports')
            ->when($request->get('status'), fn ($q, $status) => $q->where('status', $status))
            ->latest('updated_at')
            ->paginate((int) $request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $posts->getCollection()->map(fn (Content $content) => [
                'id' => $content->id,
                'title' => $content->title,
                'body' => $content->body,
                'type' => $content->type,
                'category' => $content->category,
                'status' => $content->status,
                'reports_count' => $content->reports_count,
                'pending_reports_count' => $content->pending_reports_count,
                'suspended_at' => optional($content->suspended_at)->toISOString(),
                'suspension_reason' => $content->suspension_reason,
                'creator' => $content->creator ? [
                    'id' => $content->creator->id,
                    'name' => $content->creator->name,
                    'email' => $content->creator->email,
                    'role' => $content->creator->role,
                ] : null,
                'created_at' => optional($content->created_at)->toISOString(),
            ])->values(),
            'meta' => [
                'current_page' => $posts->currentPage(),
                'last_page' => $posts->lastPage(),
                'per_page' => $posts->perPage(),
                'total' => $posts->total(),
            ],
        ]);
    }

    /**
     * POST /api/admin/posts/contents/{content}/suspend
     */
    public function suspend(Request $request, Content $content): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        if ($content->status === 'suspended') {
            return response()->json([
                'success' => true,
                'message' => 'Post is already suspended.',
                'data' => $this->contentPayload($content),
            ]);
        }

        $content->update([
            'status' => 'suspended',
            'suspended_at' => now(),
            'suspended_by' => Auth::id(),
            'suspension_reason' => $validated['reason'],
        ]);

        ContentReport::where('content_id', $content->id)
            ->where('status', ContentReport::STATUS_PENDING)
            ->update([
                'status' => ContentReport::STATUS_REVIEWED,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'admin_notes' => 'Post suspended: ' . $validated['reason'],
            ]);

        $this->notifyAuthor($content, 'post_suspended', 'Your post was suspended', $validated['reason']);

        return response()->json([
            'success' => true,
            'message' => 'Post suspended. It is hidden from member feeds.',
            'data' => $this->contentPayload($content->fresh('creator')),
        ]);
    }

    /**
     * POST /api/admin/posts/contents/{content}/unsuspend
     */
    public function unsuspend(Content $content): JsonResponse
    {
        if ($content->status !== 'suspended') {
            return response()->json([
                'success' => false,
                'message' => 'Only suspended posts can be restored.',
            ], 422);
        }

        $content->update([
            'status' => 'approved',
            'suspended_at' => null,
            'suspended_by' => null,
            'suspension_reason' => null,
            'approved_at' => $content->approved_at ?? now(),
            'approved_by' => $content->approved_by ?? Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Post restored and visible again.',
            'data' => $this->contentPayload($content->fresh('creator')),
        ]);
    }

    /**
     * DELETE /api/admin/posts/contents/{content}
     */
    public function destroy(Request $request, Content $content): JsonResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000',
        ]);

        $title = $content->title;
        $author = $content->creator;

        ContentReport::where('content_id', $content->id)
            ->where('status', ContentReport::STATUS_PENDING)
            ->update([
                'status' => ContentReport::STATUS_REVIEWED,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'admin_notes' => 'Post removed' . (! empty($validated['reason']) ? ': ' . $validated['reason'] : ''),
            ]);

        if ($content->file_path) {
            Storage::disk('public')->delete($content->file_path);
        }

        $content->delete();

        if ($author) {
            try {
                NotificationService::send($author, 'post_removed', [
                    'title' => 'Your post was removed',
                    'message' => 'Admin removed "' . $title . '"' . (! empty($validated['reason']) ? ': ' . $validated['reason'] : '.'),
                    'icon' => 'trash',
                    'color' => 'danger',
                ]);
            } catch (\Throwable $e) {
                Log::error('Failed to notify author of post removal: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Post removed permanently.',
        ]);
    }

    /**
     * POST /api/admin/posts/reports/{report}/dismiss
     */
    public function dismissReport(Request $request, ContentReport $report): JsonResponse
    {
        $validated = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $report->update([
            'status' => ContentReport::STATUS_DISMISSED,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'admin_notes' => $validated['admin_notes'] ?? 'Dismissed — no action taken.',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Report dismissed.',
            'data' => $this->reportPayload($report->fresh(['content.creator', 'reporter'])),
        ]);
    }

    private function notifyAuthor(Content $content, string $type, string $title, string $reason): void
    {
        $author = $content->creator;
        if (! $author) {
            return;
        }

        try {
            NotificationService::send($author, $type, [
                'title' => $title,
                'message' => '"' . $content->title . '" — ' . $reason,
                'content_id' => $content->id,
                'icon' => 'ban',
                'color' => 'warning',
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to notify author of post moderation: ' . $e->getMessage());
        }
    }

    private function reportPayload(ContentReport $report): array
    {
        return [
            'id' => $report->id,
            'reason' => $report->reason,
            'details' => $report->details,
            'status' => $report->status,
            'admin_notes' => $report->admin_notes,
            'reviewed_at' => optional($report->reviewed_at)->toISOString(),
            'created_at' => optional($report->created_at)->toISOString(),
            'reporter' => $report->reporter ? [
                'id' => $report->reporter->id,
                'name' => $report->reporter->name,
                'email' => $report->reporter->email,
                'role' => $report->reporter->role,
            ] : null,
            'content' => $report->content ? [
                'id' => $report->content->id,
                'title' => $report->content->title,
                'body' => $report->content->body,
                'type' => $report->content->type,
                'status' => $report->content->status,
                'creator' => $report->content->creator ? [
                    'id' => $report->content->creator->id,
                    'name' => $report->content->creator->name,
                    'role' => $report->content->creator->role,
                ] : null,
            ] : null,
        ];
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
            'suspended_at' => optional($content->suspended_at)->toISOString(),
            'suspension_reason' => $content->suspension_reason,
            'created_at' => optional($content->created_at)->toISOString(),
        ];
    }
}
