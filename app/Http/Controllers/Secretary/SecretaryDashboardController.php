<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\InstructorFileReport;
use App\Models\User;
use App\Services\InstructorAttendanceScanService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SecretaryDashboardController extends Controller
{
    public function __construct(private InstructorAttendanceScanService $attendance)
    {
        $this->middleware(['auth', 'role:secretary']);
    }

    public function index()
    {
        $roster = $this->attendance->todayRoster(
            InstructorAttendanceScanService::FACULTY_GROUPS['instructors']['roles'],
            'instructors'
        );

        $recent = Attendance::with(['instructor', 'scannedBy'])
            ->latest()
            ->limit(8)
            ->get();

        $people = User::peopleOverviewCounts();

        $charts = $this->chartPayload($roster);

        $pendingReports = InstructorFileReport::query()
            ->where('direction', InstructorFileReport::DIRECTION_TO_SECRETARY)
            ->where('status', InstructorFileReport::STATUS_PENDING)
            ->count();

        return view('secretary.dashboard', compact('roster', 'recent', 'people', 'charts', 'pendingReports'));
    }

    public function logs(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = $validated['date'] ?? null;

        $logs = Attendance::with(['instructor', 'scannedBy'])
            ->when($date, fn ($query) => $query->whereDate('date', $date))
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->paginate(20)
            ->withQueryString();

        return view('secretary.logs', compact('logs', 'date'));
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
            'attendanceToday' => [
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
}
