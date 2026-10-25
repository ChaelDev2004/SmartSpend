<?php

namespace App\Http\Livewire;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Livewire\Component;

class Dashboard extends Component
{
    public string $startDate;

    public string $endDate;

    public function mount(): void
    {
        $defaults = $this->resolveDateRange(
            request()->query('start_date'),
            request()->query('end_date')
        );

        $this->startDate = $defaults['start']->toDateString();
        $this->endDate = $defaults['end']->toDateString();
    }

    public function applyDateRange(): void
    {
        $range = $this->resolveDateRange($this->startDate, $this->endDate);
        $this->startDate = $range['start']->toDateString();
        $this->endDate = $range['end']->toDateString();
    }

    public function exportData()
    {
        $start = Carbon::parse($this->startDate)->startOfDay();
        $end = Carbon::parse($this->endDate)->endOfDay();

        $totalInstructors = User::where('role', 'instructor_admin')->count();
        $totalStudents = User::where('role', 'cbma_student')->count();
        $totalScans = $this->attendanceInRange($start, $end)->count();
        $todayAttendance = Attendance::query()
            ->where(function ($query) {
                $query->whereDate('date', Carbon::today())
                    ->orWhere(function ($q) {
                        $q->whereNull('date')
                            ->whereDate('created_at', Carbon::today());
                    });
            })
            ->count();

        $dailyAttendance = $this->buildDailyAttendance($start, $end);
        $monthlyData = $this->buildMonthlyData($start, $end);

        $topInstructors = $this->attendanceInRange($start, $end)
            ->select('instructor_id')
            ->selectRaw('COUNT(*) as scan_count')
            ->with('instructor:id,name,role')
            ->groupBy('instructor_id')
            ->orderByDesc('scan_count')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'instructor' => $row->instructor->name ?? 'N/A',
                'role' => $row->instructor->role ?? null,
                'scan_count' => (int) $row->scan_count,
            ])
            ->values()
            ->all();

        $payload = [
            'date_range' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
            ],
            'stats' => [
                'totalScans' => $totalScans,
                'todayAttendance' => $todayAttendance,
                'totalInstructors' => $totalInstructors,
                'totalStudents' => $totalStudents,
            ],
            'monthlyData' => $monthlyData,
            'dailyAttendance' => $dailyAttendance,
            'topInstructors' => $topInstructors,
            'exportedAt' => now()->toIso8601String(),
        ];

        $filename = sprintf(
            'analytics-%s-to-%s.json',
            $start->toDateString(),
            $end->toDateString()
        );

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }

    public function render()
    {
        $start = Carbon::parse($this->startDate)->startOfDay();
        $end = Carbon::parse($this->endDate)->endOfDay();

        $totalInstructors = User::where('role', 'instructor_admin')->count();
        $totalStudents = User::where('role', 'cbma_student')->count();
        $people = User::peopleOverviewCounts();

        $totalScans = $this->attendanceInRange($start, $end)->count();

        $todayAttendance = Attendance::query()
            ->where(function ($query) {
                $query->whereDate('date', Carbon::today())
                    ->orWhere(function ($q) {
                        $q->whereNull('date')
                            ->whereDate('created_at', Carbon::today());
                    });
            })
            ->count();

        $dailyAttendance = $this->buildDailyAttendance($start, $end);
        $monthlyData = $this->buildMonthlyData($start, $end);

        $topInstructors = $this->attendanceInRange($start, $end)
            ->select('instructor_id')
            ->selectRaw('COUNT(*) as scan_count')
            ->with('instructor')
            ->groupBy('instructor_id')
            ->orderByDesc('scan_count')
            ->limit(5)
            ->get();

        $scannerPerformance = $this->attendanceInRange($start, $end)
            ->select('scanned_by')
            ->selectRaw('COUNT(*) as scan_count')
            ->selectRaw('MAX(created_at) as last_scan_at')
            ->with('scannedBy')
            ->groupBy('scanned_by')
            ->orderByDesc('scan_count')
            ->limit(5)
            ->get();

        $recentActivity = $this->attendanceInRange($start, $end)
            ->with(['instructor', 'scannedBy'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $attendanceRate = $totalInstructors > 0
            ? round(($todayAttendance / $totalInstructors) * 100)
            : 0;

        $rangeLabel = $start->format('M j, Y') . ' – ' . $end->format('M j, Y');
        $dailyChartLabel = $start->isSameDay($end)
            ? $start->format('M j, Y')
            : ($start->diffInDays($end) <= 31
                ? 'Daily Attendance'
                : 'Daily Attendance (last 31 days of range)');

        return view('livewire.dashboard', compact(
            'totalInstructors',
            'totalStudents',
            'people',
            'todayAttendance',
            'totalScans',
            'dailyAttendance',
            'topInstructors',
            'recentActivity',
            'monthlyData',
            'scannerPerformance',
            'attendanceRate',
            'rangeLabel',
            'dailyChartLabel',
            'start',
            'end'
        ));
    }

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    private function resolveDateRange(?string $startDate, ?string $endDate): array
    {
        try {
            $start = $startDate
                ? Carbon::parse($startDate)->startOfDay()
                : Carbon::today()->subDays(30)->startOfDay();
        } catch (\Throwable $e) {
            $start = Carbon::today()->subDays(30)->startOfDay();
        }

        try {
            $end = $endDate
                ? Carbon::parse($endDate)->endOfDay()
                : Carbon::today()->endOfDay();
        } catch (\Throwable $e) {
            $end = Carbon::today()->endOfDay();
        }

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return ['start' => $start, 'end' => $end];
    }

    private function attendanceInRange(Carbon $start, Carbon $end)
    {
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        return Attendance::query()->where(function ($query) use ($startDate, $endDate) {
            $query->where(function ($q) use ($startDate, $endDate) {
                $q->whereNotNull('date')
                    ->whereDate('date', '>=', $startDate)
                    ->whereDate('date', '<=', $endDate);
            })->orWhere(function ($q) use ($startDate, $endDate) {
                $q->whereNull('date')
                    ->whereDate('created_at', '>=', $startDate)
                    ->whereDate('created_at', '<=', $endDate);
            });
        });
    }

    private function buildDailyAttendance(Carbon $start, Carbon $end): array
    {
        $dailyAttendance = [];
        $spanDays = $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay());

        // Keep the chart readable for long ranges.
        $chartStart = $spanDays > 31
            ? $end->copy()->startOfDay()->subDays(30)
            : $start->copy()->startOfDay();

        if ($chartStart->lt($start)) {
            $chartStart = $start->copy()->startOfDay();
        }

        $period = CarbonPeriod::create($chartStart, $end->copy()->startOfDay());

        foreach ($period as $day) {
            $label = $spanDays > 6
                ? $day->format('M j')
                : $day->format('D');

            $dailyAttendance[$label] = $this->attendanceInRange(
                $day->copy()->startOfDay(),
                $day->copy()->endOfDay()
            )->count();
        }

        return $dailyAttendance;
    }

    private function buildMonthlyData(Carbon $start, Carbon $end): array
    {
        $monthlyData = [];
        $cursor = $start->copy()->startOfMonth();
        $lastMonth = $end->copy()->startOfMonth();

        while ($cursor->lte($lastMonth)) {
            $monthStart = $cursor->copy()->startOfMonth();
            $monthEnd = $cursor->copy()->endOfMonth();

            $rangeStart = $monthStart->lt($start) ? $start->copy() : $monthStart;
            $rangeEnd = $monthEnd->gt($end) ? $end->copy() : $monthEnd;

            $label = $cursor->format('M Y');
            $monthlyData[$label] = $this->attendanceInRange($rangeStart, $rangeEnd)->count();

            $cursor->addMonth();
        }

        if (empty($monthlyData)) {
            $monthlyData[$start->format('M Y')] = 0;
        }

        return $monthlyData;
    }
}
