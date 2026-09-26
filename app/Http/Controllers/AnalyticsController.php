<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AnalyticsController extends Controller
{
    /**
     * Display attendance analytics dashboard
     */
    public function index(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $totalInstructors = User::where('role', 'instructor_admin')->count();
        $totalStudents = User::where('role', 'cbma_student')->count();
        $todayAttendance = Attendance::query()
            ->where(function ($query) {
                $query->whereDate('date', Carbon::today())
                    ->orWhere(function ($q) {
                        $q->whereNull('date')
                            ->whereDate('created_at', Carbon::today());
                    });
            })
            ->count();
        $totalScans = $this->attendanceInRange($startDate, $endDate)->count();

        $dailyAttendance = $this->buildDailyAttendance($startDate, $endDate);

        $topInstructors = $this->attendanceInRange($startDate, $endDate)
            ->select('instructor_id')
            ->selectRaw('COUNT(*) as scan_count')
            ->with('instructor')
            ->groupBy('instructor_id')
            ->orderByDesc('scan_count')
            ->limit(5)
            ->get();

        $recentActivity = $this->attendanceInRange($startDate, $endDate)
            ->with(['instructor', 'scannedBy'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $monthlyData = $this->buildMonthlyData($startDate, $endDate);

        $dayOfWeekData = [];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        foreach ($days as $day) {
            $dayOfWeekData[$day] = $this->attendanceInRange($startDate, $endDate)
                ->whereRaw('DAYNAME(COALESCE(date, DATE(created_at))) = ?', [$day])
                ->count();
        }

        $scannerPerformance = $this->attendanceInRange($startDate, $endDate)
            ->select('scanned_by')
            ->selectRaw('COUNT(*) as scan_count')
            ->selectRaw('MAX(created_at) as last_scan_at')
            ->with('scannedBy')
            ->groupBy('scanned_by')
            ->orderByDesc('scan_count')
            ->limit(5)
            ->get();

        $attendanceRate = $totalInstructors > 0
            ? round(($todayAttendance / $totalInstructors) * 100)
            : 0;

        $peakHours = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $hourFormatted = sprintf('%02d:00', $hour);
            $peakHours[$hourFormatted] = $this->attendanceInRange($startDate, $endDate)
                ->whereTime('time', '>=', $hourFormatted)
                ->whereTime('time', '<', sprintf('%02d:00', $hour + 1))
                ->count();
        }

        return view('analytics.dashboard', compact(
            'totalInstructors',
            'totalStudents',
            'todayAttendance',
            'totalScans',
            'dailyAttendance',
            'topInstructors',
            'recentActivity',
            'monthlyData',
            'dayOfWeekData',
            'scannerPerformance',
            'attendanceRate',
            'peakHours',
            'startDate',
            'endDate'
        ));
    }

    /**
     * Export analytics data as JSON
     */
    public function export(Request $request)
    {
        $data = $this->getAnalyticsData($request);

        return response()->json($data);
    }

    /**
     * Get analytics data (reusable method)
     */
    private function getAnalyticsData(Request $request)
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $totalInstructors = User::where('role', 'instructor_admin')->count();
        $totalStudents = User::where('role', 'cbma_student')->count();
        $todayAttendance = Attendance::query()
            ->where(function ($query) {
                $query->whereDate('date', Carbon::today())
                    ->orWhere(function ($q) {
                        $q->whereNull('date')
                            ->whereDate('created_at', Carbon::today());
                    });
            })
            ->count();
        $totalScans = $this->attendanceInRange($startDate, $endDate)->count();

        return [
            'total_instructors' => $totalInstructors,
            'total_students' => $totalStudents,
            'today_attendance' => $todayAttendance,
            'total_scans' => $totalScans,
            'date_range' => [
                'start' => $startDate->toDateString(),
                'end' => $endDate->toDateString(),
            ],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveDateRange(Request $request): array
    {
        try {
            $startDate = Carbon::parse(
                $request->get('start_date', Carbon::today()->subDays(30)->toDateString())
            )->startOfDay();
        } catch (\Throwable $e) {
            $startDate = Carbon::today()->subDays(30)->startOfDay();
        }

        try {
            $endDate = Carbon::parse(
                $request->get('end_date', Carbon::today()->toDateString())
            )->endOfDay();
        } catch (\Throwable $e) {
            $endDate = Carbon::today()->endOfDay();
        }

        if ($startDate->gt($endDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        return [$startDate, $endDate];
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
        $chartStart = $spanDays > 31
            ? $end->copy()->startOfDay()->subDays(30)
            : $start->copy()->startOfDay();

        if ($chartStart->lt($start)) {
            $chartStart = $start->copy()->startOfDay();
        }

        foreach (CarbonPeriod::create($chartStart, $end->copy()->startOfDay()) as $day) {
            $label = $spanDays > 6 ? $day->format('M j') : $day->format('D');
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

            $monthlyData[$cursor->format('M Y')] = $this->attendanceInRange($rangeStart, $rangeEnd)->count();
            $cursor->addMonth();
        }

        if (empty($monthlyData)) {
            $monthlyData[$start->format('M Y')] = 0;
        }

        return $monthlyData;
    }
}
