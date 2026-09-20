<?php

namespace App\Http\Controllers\Api\Instructor;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AttendanceController extends Controller
{
    /**
     * Constructor to ensure only instructors can access
     */

    /**
     * Get attendance records for the authenticated instructor
     *
     * @param Request $request
     * @return JsonResponse
     *
     * GET /api/instructor/attendance
     */
    public function index(Request $request): JsonResponse
    {
        $instructorId = Auth::id();

        // Validation for filter parameters
        $validator = Validator::make($request->all(), [
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:' . now()->year,
            'per_page' => 'nullable|integer|min:1|max:100',
            'sort_by' => 'nullable|in:date,created_at,time',
            'sort_dir' => 'nullable|in:asc,desc'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Optional filters from query string
        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);
        $perPage = $request->input('per_page', 15);
        $sortBy = $request->input('sort_by', 'date');
        $sortDir = $request->input('sort_dir', 'desc');

        // Build query
        $query = Attendance::where('instructor_id', $instructorId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month);

        // Get paginated results
        $attendances = $query->orderBy($sortBy, $sortDir)
            ->paginate($perPage);

        // Transform the data
        $transformed = collect($attendances->items())->map(function($attendance) {
            return [
                'id' => $attendance->id,
                'date' => $attendance->date->format('Y-m-d'),
                'date_formatted' => $attendance->date->format('F d, Y'),
                'day_name' => $attendance->date->format('l'),
                'time' => $attendance->time ? Carbon::parse($attendance->time)->format('H:i:s') : null,
                'time_formatted' => $attendance->time ? Carbon::parse($attendance->time)->format('g:i A') : null,
                'scanned_by' => $attendance->scanned_by,
                'scanner_name' => $attendance->scannedBy->name ?? null,
                'token_used' => $attendance->token_used,
                'created_at' => $attendance->created_at->toISOString(),
                'created_at_formatted' => $attendance->created_at->format('Y-m-d H:i:s'),
            ];
        });

        // Get summary statistics
        $summary = $this->getAttendanceSummary($instructorId, $year, $month);

        return response()->json([
            'success' => true,
            'data' => $transformed,
            'summary' => $summary,
            'pagination' => [
                'current_page' => $attendances->currentPage(),
                'last_page' => $attendances->lastPage(),
                'per_page' => $attendances->perPage(),
                'total' => $attendances->total(),
                'from' => $attendances->firstItem(),
                'to' => $attendances->lastItem(),
            ],
            'filters' => [
                'month' => (int) $month,
                'month_name' => Carbon::create($year, $month, 1)->format('F'),
                'year' => (int) $year,
                'sort_by' => $sortBy,
                'sort_dir' => $sortDir,
            ]
        ]);
    }

    /**
     * Get today's attendance status for the authenticated instructor
     *
     * @return JsonResponse
     *
     * GET /api/instructor/attendance/today
     */
    public function todayStatus(): JsonResponse
    {
        $instructorId = Auth::id();

        $record = Attendance::where('instructor_id', $instructorId)
            ->whereDate('date', today())
            ->first();

        // Get current time status
        $currentTime = now();
        $cutoffTime = Carbon::today()->setHour(9)->setMinute(0); // 9:00 AM cutoff
        $isLate = $currentTime->gt($cutoffTime);

        return response()->json([
            'success' => true,
            'data' => [
                'present' => (bool) $record,
                'status' => $record ? 'present' : 'absent',
                'time' => $record ? Carbon::parse($record->time)->format('H:i:s') : null,
                'time_formatted' => $record ? Carbon::parse($record->time)->format('g:i A') : null,
                'date' => today()->toDateString(),
                'date_formatted' => today()->format('F d, Y'),
                'day' => today()->format('l'),
                'is_late' => $record ? Carbon::parse($record->time)->gt($cutoffTime) : null,
                'check_in_deadline' => $cutoffTime->format('g:i A'),
            ]
        ]);
    }

    /**
     * Get attendance statistics for the instructor
     *
     * @param Request $request
     * @return JsonResponse
     *
     * GET /api/instructor/attendance/stats
     */
    public function stats(Request $request): JsonResponse
    {
        $instructorId = Auth::id();

        // Validate year parameter
        $validator = Validator::make($request->all(), [
            'year' => 'nullable|integer|min:2000|max:' . now()->year,
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $year = $request->input('year', now()->year);

        // Get monthly breakdown for the year
        $monthlyStats = [];
        for ($month = 1; $month <= 12; $month++) {
            $workingDays = $this->countWorkingDays($year, $month);
            $presentDays = Attendance::where('instructor_id', $instructorId)
                ->whereYear('date', $year)
                ->whereMonth('date', $month)
                ->count();

            $monthlyStats[] = [
                'month' => $month,
                'month_name' => Carbon::create($year, $month, 1)->format('F'),
                'working_days' => $workingDays,
                'present_days' => $presentDays,
                'absent_days' => $workingDays - $presentDays,
                'attendance_rate' => $workingDays > 0 ? round(($presentDays / $workingDays) * 100, 2) : 0,
            ];
        }

        // Yearly totals
        $totalWorkingDays = array_sum(array_column($monthlyStats, 'working_days'));
        $totalPresentDays = array_sum(array_column($monthlyStats, 'present_days'));

        // Get recent attendance trends (last 30 days)
        $trends = Attendance::where('instructor_id', $instructorId)
            ->whereDate('date', '>=', now()->subDays(30))
            ->orderBy('date', 'asc')
            ->get()
            ->groupBy(function($item) {
                return $item->date->format('Y-m-d');
            })
            ->map(function($items, $date) {
                return [
                    'date' => $date,
                    'present' => true,
                    'time' => $items->first()->time ? Carbon::parse($items->first()->time)->format('H:i:s') : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'yearly_summary' => [
                    'year' => $year,
                    'total_working_days' => $totalWorkingDays,
                    'total_present_days' => $totalPresentDays,
                    'total_absent_days' => $totalWorkingDays - $totalPresentDays,
                    'overall_attendance_rate' => $totalWorkingDays > 0 ? round(($totalPresentDays / $totalWorkingDays) * 100, 2) : 0,
                ],
                'monthly_breakdown' => $monthlyStats,
                'recent_trends' => $trends,
                'last_updated' => now()->toISOString(),
            ]
        ]);
    }

    /**
     * Get attendance history with filters
     *
     * @param Request $request
     * @return JsonResponse
     *
     * GET /api/instructor/attendance/history
     */
    public function history(Request $request): JsonResponse
    {
        $instructorId = Auth::id();

        $validator = Validator::make($request->all(), [
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
            'status' => 'nullable|in:all,present,absent',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $fromDate = $request->input('from_date', now()->startOfMonth()->toDateString());
        $toDate = $request->input('to_date', now()->toDateString());
        $status = $request->input('status', 'all');
        $perPage = $request->input('per_page', 20);

        // Generate date range
        $start = Carbon::parse($fromDate);
        $end = Carbon::parse($toDate);
        $dateRange = [];

        while ($start->lte($end)) {
            if ($start->isWeekday()) { // Only include working days (Mon-Fri)
                $dateRange[] = $start->copy()->toDateString();
            }
            $start->addDay();
        }

        // Get actual attendance records
        $attendances = Attendance::where('instructor_id', $instructorId)
            ->whereBetween('date', [$fromDate, $toDate])
            ->get()
            ->keyBy(function($item) {
                return $item->date->toDateString();
            });

        // Build history with all working days
        $history = [];
        foreach ($dateRange as $date) {
            $attendance = $attendances[$date] ?? null;
            $isPresent = (bool) $attendance;

            // Filter by status if requested
            if ($status === 'present' && !$isPresent) continue;
            if ($status === 'absent' && $isPresent) continue;

            $history[] = [
                'date' => $date,
                'date_formatted' => Carbon::parse($date)->format('F d, Y'),
                'day' => Carbon::parse($date)->format('l'),
                'is_working_day' => true,
                'status' => $isPresent ? 'present' : 'absent',
                'present' => $isPresent,
                'time' => $attendance && $attendance->time ? Carbon::parse($attendance->time)->format('H:i:s') : null,
                'time_formatted' => $attendance && $attendance->time ? Carbon::parse($attendance->time)->format('g:i A') : null,
                'scanned_by' => $attendance->scanned_by ?? null,
                'scanner_name' => $attendance->scannedBy->name ?? null,
            ];
        }

        // Manual pagination for the history array
        $page = $request->input('page', 1);
        $offset = ($page - 1) * $perPage;
        $paginatedHistory = array_slice($history, $offset, $perPage);

        return response()->json([
            'success' => true,
            'data' => $paginatedHistory,
            'meta' => [
                'total_days' => count($history),
                'present_days' => count(array_filter($history, fn($item) => $item['present'])),
                'absent_days' => count(array_filter($history, fn($item) => !$item['present'])),
                'from_date' => $fromDate,
                'to_date' => $toDate,
                'current_page' => (int) $page,
                'per_page' => $perPage,
                'total_pages' => ceil(count($history) / $perPage),
            ]
        ]);
    }

    /**
     * Check if instructor is eligible to check in
     *
     * @return JsonResponse
     *
     * GET /api/instructor/attendance/check-eligibility
     */
    public function checkEligibility(): JsonResponse
    {
        $instructorId = Auth::id();
        $instructor = Auth::user();

        // Check if already checked in today
        $alreadyCheckedIn = Attendance::where('instructor_id', $instructorId)
            ->whereDate('date', today())
            ->exists();

        if ($alreadyCheckedIn) {
            return response()->json([
                'success' => true,
                'eligible' => false,
                'reason' => 'already_checked_in',
                'message' => 'You have already checked in today'
            ]);
        }

        // Check if instructor has QR token
        if (!$instructor->qr_token) {
            return response()->json([
                'success' => true,
                'eligible' => false,
                'reason' => 'no_qr_token',
                'message' => 'You do not have a QR token assigned'
            ]);
        }

        // Check if within working hours (optional)
        $currentTime = now();
        $startTime = Carbon::today()->setHour(7)->setMinute(0); // 7:00 AM
        $endTime = Carbon::today()->setHour(10)->setMinute(0); // 10:00 AM

        $withinHours = $currentTime->between($startTime, $endTime);

        return response()->json([
            'success' => true,
            'eligible' => true,
            'within_working_hours' => $withinHours,
            'qr_token' => $instructor->qr_token,
            'current_time' => $currentTime->format('H:i:s'),
            'check_in_window' => [
                'start' => $startTime->format('H:i:s'),
                'end' => $endTime->format('H:i:s'),
            ],
            'message' => $withinHours
                ? 'You are eligible to check in'
                : 'You are outside regular check-in hours (7:00 AM - 10:00 AM)'
        ]);
    }

    /**
     * Get attendance summary helper
     */
    private function getAttendanceSummary(int $instructorId, int $year, int $month): array
    {
        $workingDays = $this->countWorkingDays($year, $month);
        $presentDays = Attendance::where('instructor_id', $instructorId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->count();

        // Get daily breakdown
        $dailyBreakdown = Attendance::where('instructor_id', $instructorId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->orderBy('date')
            ->get()
            ->map(function($attendance) {
                return [
                    'date' => $attendance->date->format('Y-m-d'),
                    'day' => $attendance->date->format('l'),
                    'time' => $attendance->time ? Carbon::parse($attendance->time)->format('H:i:s') : null,
                    'status' => 'present',
                ];
            });

        return [
            'month' => $month,
            'month_name' => Carbon::create($year, $month, 1)->format('F'),
            'year' => $year,
            'working_days' => $workingDays,
            'present_days' => $presentDays,
            'absent_days' => $workingDays - $presentDays,
            'attendance_rate' => $workingDays > 0 ? round(($presentDays / $workingDays) * 100, 2) : 0,
            'daily_breakdown' => $dailyBreakdown,
            'last_updated' => now()->toISOString(),
        ];
    }

    /**
     * Count working days (Monday-Friday) in a given month/year
     */
    private function countWorkingDays(int $year, int $month): int
    {
        $start = Carbon::create($year, $month, 1);
        $end = $start->copy()->endOfMonth();
        $count = 0;
        $current = $start->copy();

        while ($current->lte($end)) {
            if ($current->isWeekday()) {
                $count++;
            }
            $current->addDay();
        }

        return $count;
    }

    /**
     * Get attendance calendar data for the month
     *
     * @param Request $request
     * @return JsonResponse
     *
     * GET /api/instructor/attendance/calendar
     */
    public function calendar(Request $request): JsonResponse
    {
        $instructorId = Auth::id();

        $validator = Validator::make($request->all(), [
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:' . now()->year,
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);

        // Get all attendance records for the month
        $attendances = Attendance::where('instructor_id', $instructorId)
            ->whereYear('date', $year)
            ->whereMonth('date', $month)
            ->get()
            ->keyBy(function($item) {
                return $item->date->format('Y-m-d');
            });

        // Generate calendar data
        $startOfMonth = Carbon::create($year, $month, 1);
        $endOfMonth = $startOfMonth->copy()->endOfMonth();
        $calendar = [];

        $current = $startOfMonth->copy();
        while ($current->lte($endOfMonth)) {
            $dateString = $current->format('Y-m-d');
            $attendance = $attendances[$dateString] ?? null;

            $calendar[] = [
                'date' => $dateString,
                'day' => $current->day,
                'day_name' => $current->format('l'),
                'is_weekend' => $current->isWeekend(),
                'is_today' => $current->isToday(),
                'is_past' => $current->isPast(),
                'is_future' => $current->isFuture(),
                'status' => $attendance ? 'present' : ($current->isWeekend() ? 'weekend' : 'absent'),
                'present' => (bool) $attendance,
                'time' => $attendance && $attendance->time ? Carbon::parse($attendance->time)->format('H:i:s') : null,
                'time_formatted' => $attendance && $attendance->time ? Carbon::parse($attendance->time)->format('g:i A') : null,
            ];

            $current->addDay();
        }

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month,
                'month_name' => $startOfMonth->format('F'),
                'year' => $year,
                'calendar' => $calendar,
                'summary' => $this->getAttendanceSummary($instructorId, $year, $month),
            ]
        ]);
    }
}
