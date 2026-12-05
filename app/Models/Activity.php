<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = [
        'title',
        'description',
        'due_date',
        'points',
        'class_id',
        'attachments',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'attachments' => 'array',
        'points' => 'integer',
    ];

    /**
     * Store due dates as Asia/Manila (app) wall-clock values.
     * - Date-only (YYYY-MM-DD) => end of that local day
     * - datetime-local / naive strings => treated as local app time
     * - ISO with Z/offset => convert absolute instant into app local time
     */
    public function setDueDateAttribute($value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['due_date'] = null;

            return;
        }

        $timezone = config('app.timezone', 'Asia/Manila');

        if ($value instanceof DateTimeInterface) {
            $this->attributes['due_date'] = Carbon::instance($value)
                ->timezone($timezone)
                ->format('Y-m-d H:i:s');

            return;
        }

        $raw = trim((string) $value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            $this->attributes['due_date'] = Carbon::parse($raw, $timezone)
                ->endOfDay()
                ->format('Y-m-d H:i:s');

            return;
        }

        // Explicit UTC/offset from mobile clients.
        if (preg_match('/(Z|[+\-]\d{2}:?\d{2})$/i', $raw)) {
            $this->attributes['due_date'] = Carbon::parse($raw)
                ->timezone($timezone)
                ->format('Y-m-d H:i:s');

            return;
        }

        // Instructor web datetime-local / naive API strings = app-local time.
        $this->attributes['due_date'] = Carbon::parse($raw, $timezone)
            ->format('Y-m-d H:i:s');
    }

    /**
     * Wall-clock due date in app timezone for web + mobile.
     */
    public function dueDateString(): ?string
    {
        return $this->dueDateLocal()?->format('Y-m-d H:i:s');
    }

    /**
     * Due date converted to app timezone (Asia/Manila).
     */
    public function dueDateLocal(): ?Carbon
    {
        if (! $this->due_date) {
            return null;
        }

        return $this->due_date->copy()->timezone(config('app.timezone', 'Asia/Manila'));
    }

    public function isPastDue(): bool
    {
        return $this->due_date
            ? now()->greaterThan($this->due_date)
            : false;
    }

    /**
     * Mobile-safe due date fields. Prefer `is_past_due` + `due_at` on clients
     * so device timezone parsing does not shift the instructor's due time.
     */
    public function dueDatePayload(): array
    {
        $timezone = config('app.timezone', 'Asia/Manila');
        $local = $this->dueDateLocal();

        if (! $local) {
            return [
                'due_date' => null,
                'due_at' => null,
                'due_date_display' => null,
                'timezone' => $timezone,
                'is_past_due' => false,
            ];
        }

        return [
            'due_date' => $local->format('Y-m-d H:i:s'),
            'due_at' => $local->toIso8601String(),
            'due_date_display' => $local->format('M d, Y g:i A'),
            'timezone' => $timezone,
            'is_past_due' => $this->isPastDue(),
        ];
    }

    /**
     * Max score for grading. Uses `points`; falls back when unset or 0.
     * DB column is `points` — there is no `max_points` column.
     */
    public function maxPoints(int $fallback = 100): int
    {
        $points = $this->attributes['points'] ?? null;

        if ($points !== null && (int) $points > 0) {
            return (int) $points;
        }

        return $fallback;
    }

    /**
     * API/legacy alias so `$activity->max_points` resolves to real `points`.
     */
    public function getMaxPointsAttribute(): int
    {
        return $this->maxPoints();
    }

    public function classRoom()
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function submissions()
    {
        return $this->hasMany(ActivitySubmission::class, 'activity_id');
    }
}
