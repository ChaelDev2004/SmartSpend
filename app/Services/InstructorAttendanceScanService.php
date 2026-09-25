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
