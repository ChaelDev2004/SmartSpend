<?php

namespace App\Services;

use App\Models\DailyAttendanceCode;
use App\Models\User;
use Illuminate\Support\Facades\File;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class DailyStationQrService
{
    public function todayCode(): ?DailyAttendanceCode
    {
        return DailyAttendanceCode::query()
            ->whereDate('date', today())
            ->first();
    }

    public function ensureToday(?User $admin = null, bool $force = false): DailyAttendanceCode
    {
        $code = $this->todayCode();

        if ($code && ! $force && $code->qr_code_path && File::exists(public_path($code->qr_code_path))) {
            return $code;
        }

        $directory = public_path('qr/station');
        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $token = bin2hex(random_bytes(16));
        $fileName = 'qr/station/attendance_' . today()->format('Ymd') . '.png';
        $filePath = public_path($fileName);

        if ($code?->qr_code_path && File::exists(public_path($code->qr_code_path))) {
            File::delete(public_path($code->qr_code_path));
        }

        QrCode::format('png')
            ->size(480)
            ->margin(1)
            ->generate($token, $filePath);

        if ($code) {
            $code->update([
                'token' => $token,
                'qr_code_path' => $fileName,
                'generated_by' => $admin?->id ?? $code->generated_by,
            ]);

            return $code->fresh();
        }

        return DailyAttendanceCode::create([
            'date' => today()->toDateString(),
            'token' => $token,
            'qr_code_path' => $fileName,
            'generated_by' => $admin?->id,
        ]);
    }

    public function isValidToken(string $token): bool
    {
        $token = trim($token);
        if ($token === '') {
            return false;
        }

        $code = $this->todayCode();
        $expected = trim((string) ($code->token ?? ''));

        return $expected !== '' && hash_equals($expected, $token);
    }
}
