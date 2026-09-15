<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;

class AnalyticsController extends Controller
{
    /**
     * Display attendance analytics dashboard
     */
    public function index(Request $request)
    {
        // Get date range from request or use default (last 30 days)
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        // Validate dates
        $startDate = Carbon::parse($startDate);
        $endDate = Carbon::parse($endDate);

        // Total counts
        $totalInstructors = User::where('role', 'instructor_admin')->count();
        $totalStudents = User::where('role', 'cbma_student')->count();
        $todayAttendance = Attendance::whereDate('created_at', Carbon::today())->count();
        // Filtered total scans based on date range
        $totalScans = Attendance::whereBetween('date', [$startDate, $endDate])->count();

        // Get daily attendance for last 7 days
        $dailyAttendance = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dailyAttendance[$date->format('D')] = Attendance::whereDate('date', $date)->count();
        }

        // Get top scanned instructors (filtered by date range)
        $topInstructors = Attendance::select('instructor_id')
            ->selectRaw('COUNT(*) as scan_count')
            ->with('instructor')
            ->whereBetween('date', [$startDate, $endDate])
            ->groupBy('instructor_id')
            ->orderByDesc('scan_count')
            ->limit(5)
            ->get();

        // Get recent activity
        $recentActivity = Attendance::with(['instructor', 'scannedBy'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // Monthly attendance data for chart (last 6 months)
        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthlyData[$month->format('M')] = Attendance::whereYear('date', $month->year)
                ->whereMonth('date', $month->month)
                ->count();
        }

        // Attendance by day of week
        $dayOfWeekData = [];
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        foreach ($days as $day) {
            $dayOfWeekData[$day] = Attendance::whereRaw("DAYNAME(date) = ?", [$day])->count();
        }

        // Get scanner performance
        $scannerPerformance = Attendance::select('scanned_by')
            ->selectRaw('COUNT(*) as scan_count')
            ->with('scannedBy')
            ->whereBetween('date', [$startDate, $endDate])
            ->groupBy('scanned_by')
            ->orderByDesc('scan_count')
            ->limit(5)
            ->get();

        // Calculate attendance rate
        $attendanceRate = $totalInstructors > 0 ? round(($todayAttendance / $totalInstructors) * 100) : 0;

        // Get peak hours
        $peakHours = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $hourFormatted = sprintf('%02d:00', $hour);
            $peakHours[$hourFormatted] = Attendance::whereTime('time', '>=', $hourFormatted)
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
        $startDate = $request->get('start_date', Carbon::today()->subDays(30)->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::today()->format('Y-m-d'));

        $startDate = Carbon::parse($startDate);
        $endDate = Carbon::parse($endDate);

        // Your existing analytics logic here...
        $totalInstructors = User::where('role', 'instructor_admin')->count();
        $totalStudents = User::where('role', 'cbma_student')->count();
        $todayAttendance = Attendance::whereDate('created_at', Carbon::today())->count();
        $totalScans = Attendance::whereBetween('date', [$startDate, $endDate])->count();

        // Return structured data
        return [
            'total_instructors' => $totalInstructors,
            'total_students' => $totalStudents,
            'today_attendance' => $todayAttendance,
            'total_scans' => $totalScans,
            'date_range' => [
                'start' => $startDate->format('Y-m-d'),
                'end' => $endDate->format('Y-m-d')
            ]
        ];
    }
}
