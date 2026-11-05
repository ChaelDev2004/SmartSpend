<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\InstructorFileReport;
use App\Models\User;
use App\Services\DocumentManagementService;
use App\Services\InstructorFileReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class SecretaryFileReportController extends Controller
{
    public function __construct(private InstructorFileReportService $reports)
    {
        $this->middleware(['auth', 'role:secretary']);
    }

    public function index(Request $request)
    {
        $status = $request->get('status');

        $incoming = InstructorFileReport::with(['instructor', 'sender', 'handler'])
            ->where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'pending' => InstructorFileReport::where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
                ->where('status', InstructorFileReport::STATUS_PENDING)
                ->count(),
            'handled' => InstructorFileReport::where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
                ->where('status', InstructorFileReport::STATUS_HANDLED)
                ->count(),
            'sent' => InstructorFileReport::where('direction', InstructorFileReport::DIRECTION_TO_INSTRUCTOR)
                ->where('sender_id', Auth::id())
                ->count(),
        ];

        return view('secretary.file-reports.index', compact('incoming', 'stats', 'status'));
    }

    public function create()
    {
        $instructors = User::notArchived()
            ->where('is_active', true)
            ->whereIn('role', ['instructor_admin', 'instructor'])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('secretary.file-reports.create', compact('instructors'));
    }

    public function store(Request $request)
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
            abort(422, 'Reply must belong to the same instructor.');
        }

        $this->reports->sendToInstructor(Auth::user(), $instructor, $validated, $request->file('file'), $parent);

        return redirect()
            ->route('secretary.file-reports.index')
            ->with('success', 'File sent to '.$instructor->name.'.');
    }

    public function show(InstructorFileReport $fileReport)
    {
        $fileReport->load(['instructor', 'sender', 'handler', 'replies.sender', 'parent']);

        return view('secretary.file-reports.show', ['report' => $fileReport]);
    }

    public function handle(Request $request, InstructorFileReport $fileReport)
    {
        abort_unless($fileReport->isToSecretary(), 403);

        $validated = $request->validate([
            'handled_note' => 'nullable|string|max:2000',
        ]);

        $this->reports->markHandled($fileReport, Auth::user(), $validated['handled_note'] ?? null);

        return redirect()
            ->route('secretary.file-reports.show', $fileReport)
            ->with('success', 'Report marked as handled.');
    }

    public function reply(Request $request, InstructorFileReport $fileReport)
    {
        abort_unless($fileReport->isToSecretary(), 403);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'nullable|string|max:5000',
            'file' => 'required|file|'.DocumentManagementService::mimeRule(),
        ]);

        $this->reports->sendToInstructor(
            Auth::user(),
            $fileReport->instructor,
            $validated,
            $request->file('file'),
            $fileReport
        );

        return redirect()
            ->route('secretary.file-reports.show', $fileReport)
            ->with('success', 'File sent back to the instructor.');
    }

    public function download(InstructorFileReport $fileReport)
    {
        return $this->reports->download($fileReport);
    }

    public function view(InstructorFileReport $fileReport)
    {
        return $this->reports->viewInline($fileReport);
    }
}
