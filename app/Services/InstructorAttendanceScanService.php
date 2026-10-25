<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class InstructorAttendanceScanService
{
    private const INSTRUCTOR_ROLES = ['instructor', 'instructor_admin', 'admin'];

    /**
     * Record instructor attendance from a scanned QR payload.
     *
     * @return array{ok: bool, code: string, message: string, instructor: ?User, attendance: ?Attendance, time: ?string, time_formatted: ?string, date: ?string}
     */
    public function scan(string $scannedText, int $scannedByUserId): array
    {
        $token = $this->extractTokenFromUrl($scannedText);

        Log::info('Instructor attendance scan', [
            'raw' => $scannedText,
            'extracted_token' => $token,
            'scanned_by' => $scannedByUserId,
        ]);

        $instructor = User::where('qr_token', $token)->first();

        if (!$instructor) {
            $token = $this->alternativeExtraction($scannedText);
            $instructor = User::where('qr_token', $token)->first();
        }

        if (!$instructor) {
            return [
                'ok' => false,
                'code' => 'invalid_token',
                'message' => 'Invalid instructor QR token.',
                'instructor' => null,
                'attendance' => null,
                'time' => null,
                'time_formatted' => null,
                'date' => null,
            ];
        }

        if (!in_array($instructor->role, self::INSTRUCTOR_ROLES, true)) {
            return [
                'ok' => false,
                'code' => 'not_instructor',
                'message' => 'User is not an instructor. Role: ' . $instructor->role,
                'instructor' => $instructor,
                'attendance' => null,
                'time' => null,
                'time_formatted' => null,
                'date' => null,
            ];
        }

        $existing = Attendance::where('instructor_id', $instructor->id)
            ->whereDate('date', today())
            ->first();

        if ($existing) {
            return [
                'ok' => false,
                'code' => 'already_recorded',
                'message' => 'Attendance already recorded today for ' . $instructor->name,
                'instructor' => $instructor,
                'attendance' => $existing,
                'time' => $existing->time ? Carbon::parse($existing->time)->format('H:i:s') : null,
                'time_formatted' => $existing->time ? Carbon::parse($existing->time)->format('g:i A') : null,
                'date' => optional($existing->date)->toDateString() ?? today()->toDateString(),
            ];
        }

        $now = now();
        $attendance = Attendance::create([
            'instructor_id' => $instructor->id,
            'scanned_by' => $scannedByUserId,
            'date' => $now->toDateString(),
            'time' => $now->toTimeString(),
            'token_used' => $token,
        ]);

        return [
            'ok' => true,
            'code' => 'recorded',
            'message' => 'Attendance recorded for ' . $instructor->name,
            'instructor' => $instructor,
            'attendance' => $attendance,
            'time' => $now->format('H:i:s'),
            'time_formatted' => $now->format('g:i A'),
            'date' => $now->toDateString(),
        ];
    }

    /**
     * Instructors expected today, with who has already been scanned in.
     *
     * @return array{date: string, date_label: string, total: int, present: int, missing: int, rows: array<int, array<string, mixed>>}
     */
    public function todayRoster(): array
    {
        $instructors = User::notArchived()
            ->where('is_active', true)
            ->whereIn('role', ['instructor_admin', 'instructor'])
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        $records = Attendance::with('scannedBy')
            ->whereDate('date', today())
            ->whereIn('instructor_id', $instructors->pluck('id'))
            ->get()
            ->keyBy('instructor_id');

        $rows = $instructors->map(function (User $instructor) use ($records) {
            $record = $records->get($instructor->id);

            return [
                'id' => $instructor->id,
                'name' => $instructor->name,
                'email' => $instructor->email,
                'present' => (bool) $record,
                'time' => $record && $record->time ? Carbon::parse($record->time)->format('H:i:s') : null,
                'time_formatted' => $record && $record->time ? Carbon::parse($record->time)->format('g:i A') : null,
                'scanned_by' => $record?->scannedBy?->name,
            ];
        })->sortBy([
            ['present', 'asc'],
            ['name', 'asc'],
        ])->values();

        $present = $rows->where('present', true)->count();

        return [
            'date' => today()->toDateString(),
            'date_label' => today()->format('l, F j, Y'),
            'total' => $rows->count(),
            'present' => $present,
            'missing' => $rows->count() - $present,
            'rows' => $rows->all(),
        ];
    }

    public function extractTokenFromUrl(string $url): string
    {
        if (strpos($url, '&') !== false) {
            $parts = explode('&', $url);
            return trim(end($parts));
        }

        $queryString = parse_url($url, PHP_URL_QUERY);
        if ($queryString) {
            $params = explode('&', $queryString);
            foreach ($params as $param) {
                if (strpos($param, '=') === false && strlen($param) > 20) {
                    return trim($param);
                }
            }
        }

        $path = parse_url($url, PHP_URL_PATH);
        if ($path) {
            $segments = explode('/', trim($path, '/'));
            $token = end($segments);
            $token = strtok($token, '?');

            return trim($token);
        }

        return trim($url);
    }

    public function alternativeExtraction(string $url): string
    {
        if (preg_match('/[a-f0-9]{32}/i', $url, $matches)) {
            return $matches[0];
        }

        if (preg_match('/[a-z0-9]{20,}/i', $url, $matches)) {
            return $matches[0];
        }

        return $url;
    }
}
