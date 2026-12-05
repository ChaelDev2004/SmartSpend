<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Attendance;
use App\Services\InstructorAttendanceScanService;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function __construct(private InstructorAttendanceScanService $scanService)
    {
    }

    // Open scanner page
    public function scannerPage()
    {
        return view('attendance.scan');
    }

    /**
     * ─────────────────────────────────────────────────────────
     *  GET ATTENDANCE OF THE AUTHENTICATED INSTRUCTOR
     *  Route example:  GET /instructor/my-attendance
     * ─────────────────────────────────────────────────────────
     */
    public function myAttendance(Request $request)
    {
        $instructorId = auth()->id();

        // ── Optional filters from query string ──────────────────
        $month = $request->input('month', now()->month);
        $year  = $request->input('year',  now()->year);

        // ── All attendance records for this instructor ───────────
        $attendances = Attendance::where('instructor_id', $instructorId)
            ->whereYear('date',  $year)
            ->whereMonth('date', $month)
            ->orderBy('date', 'desc')
            ->get();

        // ── Summary stats ────────────────────────────────────────
        $totalDays     = $attendances->count();
        $presentToday  = Attendance::where('instructor_id', $instructorId)
                            ->whereDate('date', today())
                            ->exists();

        // Days present this month
        $daysThisMonth = $attendances->count();

        // Total working days in selected month (Mon–Fri)
        $workingDays = $this->countWorkingDays($year, $month);

        // ── Paginated version for table display ──────────────────
        $attendancesPaginated = Attendance::where('instructor_id', $instructorId)
            ->whereYear('date',  $year)
            ->whereMonth('date', $month)
            ->orderBy('date', 'desc')
            ->paginate(15);

        return view('instructor.my-attendance', compact(
            'attendances',
            'attendancesPaginated',
            'totalDays',
            'presentToday',
            'daysThisMonth',
            'workingDays',
            'month',
            'year',
        ));
    }

    /**
     * ─────────────────────────────────────────────────────────
     *  QUICK CHECK — is the auth instructor present today?
     *  Returns JSON — useful for dashboard widgets / AJAX calls
     *  Route example:  GET /instructor/attendance/today
     * ─────────────────────────────────────────────────────────
     */
    public function todayStatus()
    {
        $record = Attendance::where('instructor_id', auth()->id())
            ->whereDate('date', today())
            ->first();

        return response()->json([
            'present' => (bool) $record,
            'time'    => $record?->timeFormatted(),
            'date'    => today()->toDateString(),
        ]);
    }

    // ── Existing methods below ───────────────────────────────────────

    public function scanQr(Request $request)
    {
        $token = $request->input('qr_token');

        if (! is_string($token) || trim($token) === '') {
            return response()->json([
                'status' => 'error',
                'message' => 'No QR code was received. Hold the code steady and scan again.',
            ]);
        }

        try {
            $result = $this->scanService->scan($token, (int) auth()->id());
        } catch (\Throwable $e) {
            \Log::error('Attendance scan failed: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Could not record this scan. Refresh the page and try again.',
            ]);
        }

        if (! $result['ok']) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message'],
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => $result['message'],
            'instructor_name' => $result['instructor']->name,
            'instructor_id' => $result['instructor']->id,
            'time' => $result['time_formatted'],
        ]);
    }

    public function logs(Request $request)
    {
        $groups = InstructorAttendanceScanService::FACULTY_GROUPS;
        $groupKeys = array_keys($groups);

        $validated = $request->validate([
            'group' => ['nullable', 'string', 'in:'.implode(',', array_merge(['all'], $groupKeys))],
            'role' => ['nullable', 'string', 'in:'.implode(',', InstructorAttendanceScanService::CHECK_IN_ROLES)],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'q' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $group = $validated['group'] ?? 'all';
        $role = $validated['role'] ?? null;
        $userId = isset($validated['user_id']) ? (int) $validated['user_id'] : null;
        $search = trim((string) ($validated['q'] ?? ''));
        $date = $validated['date'] ?? null;
        $dateFrom = $validated['date_from'] ?? null;
        $dateTo = $validated['date_to'] ?? null;

        $roleFilter = [];
        if ($role) {
            $roleFilter = [$role];
        } elseif ($group !== 'all' && isset($groups[$group])) {
            $roleFilter = $groups[$group]['roles'];
        }

        $logs = Attendance::query()
            ->with(['instructor', 'scannedBy'])
            ->when(! empty($roleFilter), function ($query) use ($roleFilter) {
                $query->whereHas('instructor', fn ($q) => $q->whereIn('role', $roleFilter));
            })
            ->when($userId, fn ($query) => $query->where('instructor_id', $userId))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->whereHas('instructor', function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($date, fn ($query) => $query->whereDate('date', $date))
            ->when(! $date && $dateFrom, fn ($query) => $query->whereDate('date', '>=', $dateFrom))
            ->when(! $date && $dateTo, fn ($query) => $query->whereDate('date', '<=', $dateTo))
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $peopleQuery = \App\Models\User::query()
            ->notArchived()
            ->whereIn('role', InstructorAttendanceScanService::CHECK_IN_ROLES)
            ->when(! empty($roleFilter), fn ($q) => $q->whereIn('role', $roleFilter))
            ->orderBy('name');

        $people = $peopleQuery->get(['id', 'name', 'role']);

        $baseCount = Attendance::query()
            ->when($userId, fn ($query) => $query->where('instructor_id', $userId))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';
                $query->whereHas('instructor', function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like);
                });
            })
            ->when($date, fn ($query) => $query->whereDate('date', $date))
            ->when(! $date && $dateFrom, fn ($query) => $query->whereDate('date', '>=', $dateFrom))
            ->when(! $date && $dateTo, fn ($query) => $query->whereDate('date', '<=', $dateTo));

        $summary = [
            'total' => (clone $baseCount)->count(),
            'groups' => collect($groups)->map(function ($meta, $key) use ($baseCount) {
                return [
                    'key' => $key,
                    'label' => $meta['label'],
                    'icon' => $meta['icon'],
                    'count' => (clone $baseCount)
                        ->whereHas('instructor', fn ($q) => $q->whereIn('role', $meta['roles']))
                        ->count(),
                ];
            })->values(),
        ];

        $filters = [
            'group' => $group,
            'role' => $role,
            'user_id' => $userId,
            'q' => $search,
            'date' => $date,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
        ];

        return view('attendance.logs', compact('logs', 'groups', 'people', 'filters', 'summary'));
    }

    /**
     * Count Mon–Fri working days in a given month/year.
     */
    private function countWorkingDays(int $year, int $month): int
    {
        $start   = Carbon::create($year, $month, 1);
        $end     = $start->copy()->endOfMonth();
        $count   = 0;
        $current = $start->copy();

        while ($current->lte($end)) {
            if ($current->isWeekday()) {
                $count++;
            }
            $current->addDay();
        }

        return $count;
    }
}
