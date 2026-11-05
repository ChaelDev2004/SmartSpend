<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Services\DailyStationQrService;
use App\Services\InstructorAttendanceScanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

/**
 * API mirror of the web staff attendance scanner.
 * Instructors and secretaries scan the admin daily station QR to check themselves in.
 */
class AttendanceScanController extends Controller
{
    public function __construct(
        private InstructorAttendanceScanService $scanService,
        private DailyStationQrService $stationQr,
    ) {
    }

    /**
     * POST /api/sub-admin/attendance/scan
     * POST /api/admin/attendance/scan
     *
     * Body: { "qr_token": "<raw QR string or URL containing token>" }
     */
    public function scan(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'qr_token' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->scanService->scan(
            $request->input('qr_token'),
            Auth::id()
        );

        if (!$result['ok']) {
            $status = match ($result['code']) {
                'invalid_token' => 404,
                'not_allowed', 'not_instructor' => 422,
                'already_recorded' => 409,
                default => 400,
            };

            return response()->json([
                'success' => false,
                'code' => $result['code'],
                'message' => $result['message'],
                'data' => $result['instructor'] ? [
                    'instructor_id' => $result['instructor']->id,
                    'instructor_name' => $result['instructor']->name,
                    'date' => $result['date'],
                    'time' => $result['time'],
                    'time_formatted' => $result['time_formatted'],
                ] : null,
            ], $status);
        }

        $instructor = $result['instructor'];
        $attendance = $result['attendance'];

        return response()->json([
            'success' => true,
            'code' => $result['code'],
            'message' => $result['message'],
            'data' => [
                'id' => $attendance->id,
                'instructor_id' => $instructor->id,
                'instructor_name' => $instructor->name,
                'instructor_email' => $instructor->email,
                'instructor_role' => $instructor->role,
                'scanned_by' => Auth::id(),
                'scanner_name' => Auth::user()->name,
                'date' => $result['date'],
                'time' => $result['time'],
                'time_formatted' => $result['time_formatted'],
                'token_used' => $attendance->token_used,
            ],
        ], 201);
    }

    /**
     * GET /api/sub-admin/attendance/logs
     * GET /api/admin/attendance/logs
     */
    public function logs(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'per_page' => 'nullable|integer|min:1|max:100',
            'date' => 'nullable|date',
            'instructor_id' => 'nullable|integer|exists:users,id',
            'month' => 'nullable|integer|between:1,12',
            'year' => 'nullable|integer|min:2000|max:' . (now()->year + 1),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $perPage = (int) $request->input('per_page', 20);
        $query = Attendance::with(['instructor', 'scannedBy'])
            ->orderByDesc('created_at');

        if ($request->filled('date')) {
            $query->whereDate('date', $request->input('date'));
        }

        if ($request->filled('instructor_id')) {
            $query->where('instructor_id', $request->input('instructor_id'));
        }

        if ($request->filled('month')) {
            $query->whereMonth('date', $request->input('month'));
        }

        if ($request->filled('year')) {
            $query->whereYear('date', $request->input('year'));
        }

        $logs = $query->paginate($perPage);

        $data = collect($logs->items())->map(function (Attendance $attendance) {
            return [
                'id' => $attendance->id,
                'instructor_id' => $attendance->instructor_id,
                'instructor_name' => $attendance->instructor->name ?? null,
                'instructor_email' => $attendance->instructor->email ?? null,
                'scanned_by' => $attendance->scanned_by,
                'scanner_name' => $attendance->scannedBy->name ?? null,
                'date' => $attendance->date ? $attendance->date->format('Y-m-d') : null,
                'date_formatted' => $attendance->date ? $attendance->date->format('F d, Y') : null,
                'time' => $attendance->time ? Carbon::parse($attendance->time)->format('H:i:s') : null,
                'time_formatted' => $attendance->time ? Carbon::parse($attendance->time)->format('g:i A') : null,
                'token_used' => $attendance->token_used,
                'created_at' => $attendance->created_at?->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'from' => $logs->firstItem(),
                'to' => $logs->lastItem(),
            ],
        ]);
    }

    /**
     * GET /api/sub-admin/attendance/today
     * GET /api/admin/attendance/today
     *
     * Summary of who has checked in today (for scanner UI).
     */
    public function today(Request $request): JsonResponse
    {
        $records = Attendance::with(['instructor', 'scannedBy'])
            ->whereDate('date', today())
            ->orderByDesc('time')
            ->get()
            ->map(function (Attendance $attendance) {
                return [
                    'id' => $attendance->id,
                    'instructor_id' => $attendance->instructor_id,
                    'instructor_name' => $attendance->instructor->name ?? null,
                    'scanned_by' => $attendance->scanned_by,
                    'scanner_name' => $attendance->scannedBy->name ?? null,
                    'time' => $attendance->time ? Carbon::parse($attendance->time)->format('H:i:s') : null,
                    'time_formatted' => $attendance->time ? Carbon::parse($attendance->time)->format('g:i A') : null,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'date' => today()->toDateString(),
                'count' => $records->count(),
                'records' => $records,
            ],
        ]);
    }

    /**
     * GET /api/secretary/attendance/roster
     *
     * Active instructors/secretaries and whether each one has checked in today.
     */
    public function roster(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->scanService->todayRoster(),
        ]);
    }

    /**
     * GET /api/admin/attendance/station-qr
     * Show or create today's station QR for admin display.
     */
    public function stationQr(Request $request): JsonResponse
    {
        return $this->stationQrResponse(Auth::user(), $request->boolean('regenerate'));
    }

    /**
     * POST /api/admin/attendance/station-qr/regenerate
     */
    public function regenerateStationQr(): JsonResponse
    {
        return $this->stationQrResponse(Auth::user(), true);
    }

    private function stationQrResponse($admin, bool $force): JsonResponse
    {
        $code = $this->stationQr->ensureToday($admin, $force);
        $path = public_path($code->qr_code_path);
        $base64 = File::exists($path) ? base64_encode(File::get($path)) : null;

        return response()->json([
            'success' => true,
            'data' => [
                'date' => optional($code->date)->toDateString() ?? today()->toDateString(),
                'date_label' => optional($code->date)->format('l, F j, Y') ?? today()->format('l, F j, Y'),
                'qr_code_url' => $code->qr_code_url,
                'qr_code_base64' => $base64,
                'token' => $code->token,
                'regenerated' => $force,
            ],
        ]);
    }
}
