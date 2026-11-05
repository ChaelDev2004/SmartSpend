<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\InstructorFileReport;
use App\Services\DocumentManagementService;
use App\Services\InstructorFileReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InstructorFileReportController extends Controller
{
    public function __construct(private InstructorFileReportService $reports)
    {
        $this->middleware(['auth', 'role:instructor_admin,instructor']);
    }

    public function index(Request $request)
    {
        $tab = $request->get('tab', 'submitted');
        $userId = Auth::id();

        $submitted = InstructorFileReport::with(['handler', 'replies'])
            ->where('instructor_id', $userId)
            ->where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
            ->latest()
            ->paginate(12, ['*'], 'submitted_page')
            ->withQueryString();

        $received = InstructorFileReport::with(['sender', 'parent'])
            ->where('instructor_id', $userId)
            ->where('direction', InstructorFileReport::DIRECTION_TO_INSTRUCTOR)
            ->latest()
            ->paginate(12, ['*'], 'received_page')
            ->withQueryString();

        $stats = [
            'submitted' => InstructorFileReport::where('instructor_id', $userId)
                ->where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
                ->count(),
            'pending' => InstructorFileReport::where('instructor_id', $userId)
                ->where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
                ->where('status', InstructorFileReport::STATUS_PENDING)
                ->count(),
            'received' => InstructorFileReport::where('instructor_id', $userId)
                ->where('direction', InstructorFileReport::DIRECTION_TO_INSTRUCTOR)
                ->count(),
        ];

        return view('instructor.file-reports.index', compact('submitted', 'received', 'stats', 'tab'));
    }

    public function create()
    {
        return view('instructor.file-reports.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'nullable|string|max:5000',
            'file' => 'required|file|'.DocumentManagementService::mimeRule(),
        ]);

        $report = $this->reports->submitFromInstructor(Auth::user(), $validated, $request->file('file'));

        return redirect()
            ->route('instructor.file-reports.show', $report)
            ->with('success', 'Report filed with the secretary.');
    }

    public function show(InstructorFileReport $fileReport)
    {
        $this->ensureOwner($fileReport);
        $fileReport->load(['sender', 'handler', 'replies.sender', 'parent']);

        return view('instructor.file-reports.show', ['report' => $fileReport]);
    }

    public function download(InstructorFileReport $fileReport)
    {
        $this->ensureOwner($fileReport);

        return $this->reports->download($fileReport);
    }

    public function view(InstructorFileReport $fileReport)
    {
        $this->ensureOwner($fileReport);

        return $this->reports->viewInline($fileReport);
    }

    private function ensureOwner(InstructorFileReport $fileReport): void
    {
        if ((int) $fileReport->instructor_id !== (int) Auth::id()) {
            abort(403);
        }
    }
}
