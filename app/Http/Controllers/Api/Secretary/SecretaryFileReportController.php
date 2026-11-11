<?php

namespace App\Http\Controllers\Api\Secretary;

use App\Http\Controllers\Controller;
use App\Models\InstructorFileReport;
use App\Models\User;
use App\Services\DocumentManagementService;
use App\Services\InstructorFileReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecretaryFileReportController extends Controller
{
    public function __construct(private InstructorFileReportService $reports)
    {
        $this->middleware(['auth:sanctum', 'role:secretary']);
    }

    /**
     * GET /api/secretary/file-reports?status=pending|handled&per_page=15
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->get('status');
        $perPage = min((int) $request->get('per_page', 15), 100);

        $incoming = InstructorFileReport::with(['instructor:id,name,email', 'sender:id,name', 'handler:id,name'])
            ->where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'filters' => ['status' => $status],
            'data' => collect($incoming->items())->map(fn (InstructorFileReport $r) => $this->formatReport($r)),
            'meta' => $this->paginationMeta($incoming),
            'stats' => [
                'pending' => InstructorFileReport::where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
                    ->where('status', InstructorFileReport::STATUS_PENDING)
                    ->count(),
                'handled' => InstructorFileReport::where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
                    ->where('status', InstructorFileReport::STATUS_HANDLED)
                    ->count(),
                'sent' => InstructorFileReport::where('direction', InstructorFileReport::DIRECTION_TO_INSTRUCTOR)
                    ->where('sender_id', Auth::id())
                    ->count(),
            ],
        ]);
    }

    /**
     * GET /api/secretary/file-reports/instructors
     * List active instructors for "send file" form.
     */
    public function instructors(): JsonResponse
    {
        $instructors = User::notArchived()
            ->where('is_active', true)
            ->whereIn('role', ['instructor_admin', 'instructor'])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return response()->json([
            'success' => true,
            'data' => $instructors,
        ]);
    }

    /**
     * POST /api/secretary/file-reports
     * multipart/form-data — send file to an instructor
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'instructor_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($q) {
                    $q->whereIn('role', ['instructor_admin', 'instructor']);
                }),
            ],
            'title' => 'required|string|max:255',
            'message' => 'nullable|string|max:5000',
            'file' => 'required|file|'.DocumentManagementService::mimeRule(),
            'parent_id' => 'nullable|exists:instructor_file_reports,id',
        ]);

        $instructor = User::findOrFail($validated['instructor_id']);
        $parent = ! empty($validated['parent_id'])
            ? InstructorFileReport::findOrFail($validated['parent_id'])
            : null;

        if ($parent && (int) $parent->instructor_id !== (int) $instructor->id) {
            return response()->json([
                'success' => false,
                'message' => 'Reply must belong to the same instructor.',
            ], 422);
        }

        $report = $this->reports->sendToInstructor(
            Auth::user(),
            $instructor,
            $validated,
            $request->file('file'),
            $parent
        );

        $report->load(['instructor:id,name,email', 'sender:id,name', 'handler:id,name', 'parent']);

        return response()->json([
            'success' => true,
            'message' => 'File sent to '.$instructor->name.'.',
            'data' => $this->formatReport($report),
        ], 201);
    }

    /**
     * GET /api/secretary/file-reports/{fileReport}
     */
    public function show(InstructorFileReport $fileReport): JsonResponse
    {
        $fileReport->load([
            'instructor:id,name,email',
            'sender:id,name',
            'handler:id,name',
            'replies.sender:id,name',
            'parent',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->formatReport($fileReport, true),
        ]);
    }

    /**
     * POST /api/secretary/file-reports/{fileReport}/handle
     */
    public function handle(Request $request, InstructorFileReport $fileReport): JsonResponse
    {
        abort_unless($fileReport->isToSecretary(), 403);

        $validated = $request->validate([
            'handled_note' => 'nullable|string|max:2000',
        ]);

        $report = $this->reports->markHandled($fileReport, Auth::user(), $validated['handled_note'] ?? null);

        return response()->json([
            'success' => true,
            'message' => 'Report marked as handled.',
            'data' => $this->formatReport($report, true),
        ]);
    }

    /**
     * POST /api/secretary/file-reports/{fileReport}/reply
     * multipart/form-data
     */
    public function reply(Request $request, InstructorFileReport $fileReport): JsonResponse
    {
        abort_unless($fileReport->isToSecretary(), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'nullable|string|max:5000',
            'file' => 'required|file|'.DocumentManagementService::mimeRule(),
        ]);

        $reply = $this->reports->sendToInstructor(
            Auth::user(),
            $fileReport->instructor,
            $validated,
            $request->file('file'),
            $fileReport
        );

        $reply->load(['instructor:id,name,email', 'sender:id,name', 'handler:id,name', 'parent']);

        return response()->json([
            'success' => true,
            'message' => 'File sent back to the instructor.',
            'data' => $this->formatReport($reply),
        ], 201);
    }

    /**
     * GET /api/secretary/file-reports/{fileReport}/download
     */
    public function download(InstructorFileReport $fileReport): StreamedResponse
    {
        return $this->reports->download($fileReport);
    }

    /**
     * GET /api/secretary/file-reports/{fileReport}/view
     */
    public function view(InstructorFileReport $fileReport)
    {
        return $this->reports->viewInline($fileReport);
    }

    private function formatReport(InstructorFileReport $report, bool $withReplies = false): array
    {
        $data = [
            'id' => $report->id,
            'instructor_id' => $report->instructor_id,
            'sender_id' => $report->sender_id,
            'direction' => $report->direction,
            'title' => $report->title,
            'message' => $report->message,
            'file_name' => $report->file_name,
            'file_type' => $report->file_type,
            'file_size' => $report->file_size,
            'file_size_formatted' => $report->file_size_formatted,
            'file_url' => $report->file_path
                ? Storage::disk('public')->url($report->file_path)
                : null,
            'status' => $report->status,
            'status_label' => $report->status_label,
            'parent_id' => $report->parent_id,
            'handled_by' => $report->handled_by,
            'handled_at' => optional($report->handled_at)?->toISOString(),
            'handled_note' => $report->handled_note,
            'created_at' => optional($report->created_at)?->toISOString(),
            'instructor' => $report->instructor ? [
                'id' => $report->instructor->id,
                'name' => $report->instructor->name,
                'email' => $report->instructor->email,
            ] : null,
            'sender' => $report->sender ? [
                'id' => $report->sender->id,
                'name' => $report->sender->name,
            ] : null,
            'handler' => $report->handler ? [
                'id' => $report->handler->id,
                'name' => $report->handler->name,
            ] : null,
        ];

        if ($withReplies) {
            $data['replies'] = $report->relationLoaded('replies')
                ? $report->replies->map(fn (InstructorFileReport $r) => $this->formatReport($r))->values()
                : [];
            $data['parent'] = $report->relationLoaded('parent') && $report->parent
                ? $this->formatReport($report->parent)
                : null;
        }

        return $data;
    }

    private function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
        ];
    }
}
