<?php

namespace App\Http\Controllers\Api\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\InstructorFileReport;
use App\Models\User;
use App\Services\InstructorAttendanceScanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecretaryDashboardController extends Controller
{
    public function __construct(private InstructorAttendanceScanService $attendance)
    {
        $this->middleware(['auth:sanctum', 'role:secretary']);
    }

    /**
     * GET /api/secretary/dashboard
     */
    public function index(): JsonResponse
    {
        $roster = $this->attendance->todayRoster(
            InstructorAttendanceScanService::FACULTY_GROUPS['instructors']['roles'],
            'instructors'
        );

        $recent = Attendance::with(['instructor:id,name,email,role', 'scannedBy:id,name'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Attendance $row) => $this->formatAttendance($row));

        $pendingReports = InstructorFileReport::query()
            ->where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
            ->where('status', InstructorFileReport::STATUS_PENDING)
            ->count();

        return response()->json([
            'success' => true,
            'data' => [
                'roster' => $roster,
                'recent_attendance' => $recent,
                'people' => User::peopleOverviewCounts(),
                'charts' => $this->chartPayload($roster),
                'pending_file_reports' => $pendingReports,
            ],
        ]);
    }

    /**
     * GET /api/secretary/attendance/logs?date=YYYY-MM-DD&per_page=20
     */
    public function logs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $date = $validated['date'] ?? null;
        $perPage = (int) ($validated['per_page'] ?? 20);

        $logs = Attendance::with(['instructor:id,name,email,role', 'scannedBy:id,name'])
            ->when($date, fn ($query) => $query->whereDate('date', $date))
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'filters' => ['date' => $date],
            'data' => collect($logs->items())->map(fn (Attendance $row) => $this->formatAttendance($row)),
            'meta' => $this->paginationMeta($logs),
        ]);
    }

    /**
     * @param  array<string, mixed>  $roster
     * @return array<string, mixed>
     */
    private function chartPayload(array $roster): array
    {
        $instructorRoles = InstructorAttendanceScanService::FACULTY_GROUPS['instructors']['roles'];
        $instructorIds = User::notArchived()
            ->where('is_active', true)
            ->whereIn('role', $instructorRoles)
            ->pluck('id');

        $start = Carbon::today()->subDays(6);
        $rawRows = Attendance::query()
            ->whereIn('instructor_id', $instructorIds)
            ->whereDate('date', '>=', $start->toDateString())
            ->selectRaw('DATE(date) as day, COUNT(DISTINCT instructor_id) as total')
            ->groupBy(DB::raw('DATE(date)'))
            ->get();

        $raw = [];
        foreach ($rawRows as $row) {
            $raw[Carbon::parse($row->day)->toDateString()] = (int) $row->total;
        }

        $weekLabels = [];
        $weekLogged = [];
        $weekMissing = [];
        $activeInstructors = max(0, (int) $roster['total']);

        for ($i = 0; $i < 7; $i++) {
            $day = $start->copy()->addDays($i);
            $key = $day->toDateString();
            $logged = (int) ($raw[$key] ?? 0);
            $weekLabels[] = $day->format('D');
            $weekLogged[] = $logged;
            $weekMissing[] = max(0, $activeInstructors - $logged);
        }

        return [
            'attendance_today' => [
                'labels' => ['Logged today', 'Not logged'],
                'values' => [(int) $roster['present'], (int) $roster['missing']],
            ],
            'week' => [
                'labels' => $weekLabels,
                'logged' => $weekLogged,
                'missing' => $weekMissing,
            ],
        ];
    }

    private function formatAttendance(Attendance $row): array
    {
        return [
            'id' => $row->id,
            'date' => $row->date,
            'time' => $row->time,
            'status' => $row->status ?? null,
            'instructor' => $row->instructor ? [
                'id' => $row->instructor->id,
                'name' => $row->instructor->name,
                'email' => $row->instructor->email,
                'role' => $row->instructor->role,
            ] : null,
            'scanned_by' => $row->scannedBy ? [
                'id' => $row->scannedBy->id,
                'name' => $row->scannedBy->name,
            ] : null,
            'created_at' => optional($row->created_at)?->toISOString(),
        ];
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
