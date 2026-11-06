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
            'time'    => $record ? Carbon::parse($record->time)->format('g:i A') : null,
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

    public function logs()
    {
        $logs = Attendance::with(['instructor', 'scannedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('attendance.logs', compact('logs'));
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
