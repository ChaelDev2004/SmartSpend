<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class InstructorAttendanceScanService
{
    public const CHECK_IN_ROLES = [
        'instructor',
        'instructor_admin',
        'secretary',
        'sub_admin',
        'cbma_student',
    ];

    public const FACULTY_GROUPS = [
        'instructors' => [
            'label' => 'Instructors',
            'roles' => ['instructor_admin', 'instructor'],
            'icon' => 'fa-chalkboard-teacher',
        ],
        'students' => [
            'label' => 'CBMA Students',
            'roles' => ['cbma_student'],
            'icon' => 'fa-user-graduate',
        ],
        'sub_admins' => [
            'label' => 'Sub Admins',
            'roles' => ['sub_admin'],
            'icon' => 'fa-user-tie',
        ],
        'secretaries' => [
            'label' => 'Secretaries',
            'roles' => ['secretary'],
            'icon' => 'fa-id-badge',
        ],
    ];

    public function __construct(private DailyStationQrService $stationQr)
    {
    }

    /**
     * Record attendance for the logged-in user after scanning today's admin station QR.
     *
     * @return array{ok: bool, code: string, message: string, instructor: ?User, attendance: ?Attendance, time: ?string, time_formatted: ?string, date: ?string}
     */
    public function scan(string $scannedText, int $scannedByUserId): array
    {
        $token = $this->extractTokenFromUrl($scannedText);

        Log::info('Staff station attendance scan', [
            'raw' => $scannedText,
            'extracted_token' => $token,
            'scanned_by' => $scannedByUserId,
        ]);

        if (! $this->stationQr->isValidToken($token)) {
            $token = $this->alternativeExtraction($scannedText);
        }

        if (! $this->stationQr->todayCode()) {
            return [
                'ok' => false,
                'code' => 'no_code',
                'message' => 'No attendance QR has been generated for today. Ask an admin to generate it, then scan that code.',
                'instructor' => null,
                'attendance' => null,
                'time' => null,
                'time_formatted' => null,
                'date' => null,
            ];
        }

        if (! $this->stationQr->isValidToken($token)) {
            return [
                'ok' => false,
                'code' => 'invalid_token',
                'message' => 'That QR is not today\'s attendance code. Scan the code on the admin Attendance QR page.',
                'instructor' => null,
                'attendance' => null,
                'time' => null,
                'time_formatted' => null,
                'date' => null,
            ];
        }

        $staff = User::find($scannedByUserId);

        if (! $staff || ! in_array($staff->role, self::CHECK_IN_ROLES, true)) {
            return [
                'ok' => false,
                'code' => 'not_allowed',
                'message' => 'Your account role cannot check in with this QR.',
                'instructor' => $staff,
                'attendance' => null,
                'time' => null,
                'time_formatted' => null,
                'date' => null,
            ];
        }

        $existing = Attendance::where('instructor_id', $staff->id)
            ->whereDate('date', today())
            ->first();

        if ($existing) {
            return [
                'ok' => false,
                'code' => 'already_recorded',
                'message' => 'Attendance already recorded today for ' . $staff->name,
                'instructor' => $staff,
                'attendance' => $existing,
                'time' => $existing->time ? Carbon::parse($existing->time)->format('H:i:s') : null,
                'time_formatted' => $existing->time ? Carbon::parse($existing->time)->format('g:i A') : null,
                'date' => optional($existing->date)->toDateString() ?? today()->toDateString(),
            ];
        }

        $now = now();
        $attendance = Attendance::create([
            'instructor_id' => $staff->id,
            'scanned_by' => $scannedByUserId,
            'date' => $now->toDateString(),
            'time' => $now->toTimeString(),
            'token_used' => $token,
        ]);

        try {
            NotificationService::notifySecretariesAttendanceRecorded($staff, $attendance);
        } catch (\Throwable $e) {
            Log::warning('Failed to notify secretaries of attendance', [
                'attendance_id' => $attendance->id,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'ok' => true,
            'code' => 'recorded',
            'message' => 'Attendance recorded for ' . $staff->name,
            'instructor' => $staff,
            'attendance' => $attendance,
            'time' => $now->format('H:i:s'),
            'time_formatted' => $now->format('g:i A'),
            'date' => $now->toDateString(),
        ];
    }

    /**
     * Summary cards for each faculty/role group.
     *
     * @return array{date: string, date_label: string, total: int, present: int, missing: int, groups: array<int, array<string, mixed>>}
     */
    public function facultyGroupSummary(): array
    {
        $groups = [];
        $total = 0;
        $present = 0;

        foreach (self::FACULTY_GROUPS as $key => $meta) {
            $roster = $this->todayRoster($meta['roles']);
            $groups[] = [
                'key' => $key,
                'label' => $meta['label'],
                'icon' => $meta['icon'],
                'total' => $roster['total'],
                'present' => $roster['present'],
                'missing' => $roster['missing'],
            ];
            $total += $roster['total'];
            $present += $roster['present'];
        }

        return [
            'date' => today()->toDateString(),
            'date_label' => today()->format('l, F j, Y'),
            'total' => $total,
            'present' => $present,
            'missing' => $total - $present,
            'groups' => $groups,
        ];
    }

    /**
     * @param  array<int, string>|null  $roles
     * @return array{date: string, date_label: string, total: int, present: int, missing: int, group_key: ?string, group_label: ?string, rows: array<int, array<string, mixed>>}
     */
    public function todayRoster(?array $roles = null, ?string $groupKey = null): array
    {
        $roles = $roles ?? self::CHECK_IN_ROLES;

        $columns = ['id', 'name', 'email', 'role'];
        foreach (['student_id', 'employee_id', 'phone'] as $optional) {
            if (Schema::hasColumn('users', $optional)) {
                $columns[] = $optional;
            }
        }

        $people = User::notArchived()
            ->where('is_active', true)
            ->whereIn('role', $roles)
            ->orderBy('name')
            ->get($columns);

        $records = Attendance::with('scannedBy')
            ->whereDate('date', today())
            ->whereIn('instructor_id', $people->pluck('id'))
            ->get()
            ->keyBy('instructor_id');

        $rows = $people->map(function (User $person) use ($records) {
            $record = $records->get($person->id);

            return [
                'id' => $person->id,
                'name' => $person->name,
                'email' => $person->email,
                'phone' => $person->phone ?? null,
                'student_id' => $person->student_id ?? null,
                'employee_id' => $person->employee_id ?? null,
                'role' => $person->role,
                'role_label' => User::formatRoleLabel($person->role),
                'present' => (bool) $record,
                'time' => $record && $record->time ? Carbon::parse($record->time)->format('H:i:s') : null,
                'time_formatted' => $record && $record->time ? Carbon::parse($record->time)->format('g:i A') : null,
                'scanned_by' => $record?->scannedBy?->name,
            ];
        })->sortBy([
            ['present', 'asc'],
            ['name', 'asc'],
        ])->values();

        $presentCount = $rows->where('present', true)->count();
        $groupLabel = $groupKey && isset(self::FACULTY_GROUPS[$groupKey])
            ? self::FACULTY_GROUPS[$groupKey]['label']
            : null;

        return [
            'date' => today()->toDateString(),
            'date_label' => today()->format('l, F j, Y'),
            'total' => $rows->count(),
            'present' => $presentCount,
            'missing' => $rows->count() - $presentCount,
            'group_key' => $groupKey,
            'group_label' => $groupLabel,
            'rows' => $rows->all(),
        ];
    }

    /**
     * @return array{date: string, date_label: string, total: int, present: int, missing: int, group_key: string, group_label: string, rows: array<int, array<string, mixed>>}
     */
    public function rosterForGroup(string $groupKey): array
    {
        if (! isset(self::FACULTY_GROUPS[$groupKey])) {
            throw new InvalidArgumentException('Unknown faculty group.');
        }

        $meta = self::FACULTY_GROUPS[$groupKey];

        return $this->todayRoster($meta['roles'], $groupKey);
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
