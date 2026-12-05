<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'instructor_id',
        'scanned_by',
        'date',
        'time',
        'token_used',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function scannedBy()
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    public function dateString(): ?string
    {
        if (! $this->date) {
            return null;
        }

        return $this->date->format('Y-m-d');
    }

    public function dateFormatted(string $format = 'F d, Y'): ?string
    {
        if (! $this->date) {
            return null;
        }

        return $this->date->format($format);
    }

    public function timeString(): ?string
    {
        $raw = $this->normalizeTimeRaw($this->time);

        return $raw;
    }

    public function timeFormatted(string $format = 'g:i A'): ?string
    {
        $raw = $this->timeString();
        if (! $raw) {
            return null;
        }

        return Carbon::createFromFormat('H:i:s', $raw, config('app.timezone'))->format($format);
    }

    /**
     * Check-in instant from stored date + time (app timezone wall clock).
     */
    public function scannedAt(): ?Carbon
    {
        $date = $this->dateString();
        $time = $this->timeString();

        if (! $date || ! $time) {
            return $this->created_at
                ? $this->created_at->copy()->timezone(config('app.timezone'))
                : null;
        }

        return Carbon::createFromFormat(
            'Y-m-d H:i:s',
            $date.' '.$time,
            config('app.timezone')
        );
    }

    public function scannedAtString(): ?string
    {
        return $this->scannedAt()?->format('Y-m-d H:i:s');
    }

    public function scannedAtFormatted(string $format = 'M j, Y g:i A'): ?string
    {
        return $this->scannedAt()?->format($format);
    }

    private function normalizeTimeRaw(mixed $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        if ($time instanceof Carbon) {
            return $time->format('H:i:s');
        }

        $value = trim((string) $time);

        if (preg_match('/^\d{2}:\d{2}:\d{2}/', $value, $matches)) {
            return $matches[0];
        }

        if (preg_match('/^\d{2}:\d{2}$/', $value)) {
            return $value.':00';
        }

        try {
            return Carbon::parse($value, config('app.timezone'))->format('H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
