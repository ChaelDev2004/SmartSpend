<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceController extends Controller
{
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
        $request->validate([
            'qr_token' => 'required|string',
        ]);

        $scannedText = $request->qr_token;

        \Log::info('Scanned QR:', ['raw' => $scannedText]);

        $token = $this->extractTokenFromUrl($scannedText);

        \Log::info('Extracted token:', ['token' => $token]);

        $instructor = User::where('qr_token', $token)->first();

        if (!$instructor) {
            \Log::warning('No instructor found with token:', ['token' => $token]);

            $token = $this->alternativeExtraction($scannedText);
            \Log::info('Trying alternative extraction:', ['token' => $token]);

            $instructor = User::where('qr_token', $token)->first();
        }

        if (!$instructor) {
            $availableTokens = User::whereNotNull('qr_token')->pluck('qr_token', 'id')->toArray();
            \Log::warning('Available tokens:', $availableTokens);

            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid instructor QR token.',
                'debug'   => [
                    'scanned'         => $scannedText,
                    'extracted_token' => $token,
                    'available_tokens'=> $availableTokens,
                ],
            ]);
        }

        if (!in_array($instructor->role, ['instructor', 'instructor_admin', 'admin'])) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User is not an instructor. Role: ' . $instructor->role,
            ]);
        }

        $existing = Attendance::where('instructor_id', $instructor->id)
            ->whereDate('created_at', today())
            ->first();

        if ($existing) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Attendance already recorded today for ' . $instructor->name,
            ]);
        }

        Attendance::create([
            'instructor_id' => $instructor->id,
            'scanned_by'    => auth()->id(),
            'date'          => now()->toDateString(),
            'time'          => now()->toTimeString(),
            'token_used'    => $token,
        ]);

        return response()->json([
            'status'          => 'success',
            'message'         => 'Attendance recorded for ' . $instructor->name,
            'instructor_name' => $instructor->name,
            'instructor_id'   => $instructor->id,
            'time'            => now()->format('g:i A'),
        ]);
    }

    public function logs()
    {
        $logs = \App\Models\Attendance::with(['instructor', 'scannedBy'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('attendance.logs', compact('logs'));
    }

    // ── Private helpers ──────────────────────────────────────────────

    private function extractTokenFromUrl($url)
    {
        \Log::info('Extracting from URL:', ['url' => $url]);

        if (strpos($url, '&') !== false) {
            $parts    = explode('&', $url);
            $lastPart = end($parts);
            \Log::info('Extracted after &:', ['token' => $lastPart]);
            return trim($lastPart);
        }

        $queryString = parse_url($url, PHP_URL_QUERY);
        if ($queryString) {
            \Log::info('Query string:', ['query' => $queryString]);
            $params = explode('&', $queryString);
            foreach ($params as $param) {
                if (strpos($param, '=') === false && strlen($param) > 20) {
                    \Log::info('Found token in query:', ['token' => $param]);
                    return trim($param);
                }
            }
        }

        $path = parse_url($url, PHP_URL_PATH);
        if ($path) {
            $segments = explode('/', trim($path, '/'));
            $token    = end($segments);
            $token    = strtok($token, '?');
            \Log::info('Extracted from path:', ['token' => $token]);
            return trim($token);
        }

        return trim($url);
    }

    private function alternativeExtraction($url)
    {
        \Log::info('Trying alternative extraction for:', ['url' => $url]);

        if (preg_match('/[a-f0-9]{32}/i', $url, $matches)) {
            \Log::info('Found 32-char hash:', ['token' => $matches[0]]);
            return $matches[0];
        }

        if (preg_match('/[a-z0-9]{20,}/i', $url, $matches)) {
            \Log::info('Found long alphanumeric:', ['token' => $matches[0]]);
            return $matches[0];
        }

        return $url;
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
