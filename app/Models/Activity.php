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
        $due = $this->dueDateLocal();

        if (! $due) {
            return false;
        }

        return now(config('app.timezone', 'Asia/Manila'))->greaterThan($due);
    }

    /**
     * Instructor and student APIs must return this same due-date contract.
     * Overdue is true only when a real due date exists and server time is past it.
     */
    public function dueDatePayload(): array
    {
        $timezone = config('app.timezone', 'Asia/Manila');
        $local = $this->dueDateLocal();
        $serverNow = now($timezone);

        $payload = [
            'due_date' => null,
            'due_at' => null,
            'due_date_display' => null,
            'has_due_date' => false,
            'timezone' => $timezone,
            'is_past_due' => false,
            'server_time' => $serverNow->format('Y-m-d H:i:s'),
            'server_time_iso' => $serverNow->toIso8601String(),
        ];

        if (! $local) {
            return $payload;
        }

        $payload['due_date'] = $local->format('Y-m-d H:i:s');
        $payload['due_at'] = $local->toIso8601String();
        $payload['due_date_display'] = $local->format('M d, Y g:i A');
        $payload['has_due_date'] = true;
        $payload['is_past_due'] = $this->isPastDue();

        return $payload;
    }

    /**
     * Prefer an offset-aware due_at from mobile clients, then due_date.
     * Empty values clear the deadline. Missing keys mean "leave unchanged".
     */
    public static function dueDateInput(array $input): mixed
    {
        foreach (['due_at', 'due_date'] as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }

            $value = $input[$key];

            return ($value === null || $value === '') ? null : $value;
        }

        return null;
    }

    public static function requestHasDueDate(array $input): bool
    {
        return array_key_exists('due_at', $input) || array_key_exists('due_date', $input);
    }

    public function studentOpenStatus(): string
    {
        return $this->isPastDue() ? 'Overdue' : 'Pending';
    }

    /**
     * Instant-create drafts stay hidden from students until the instructor
     * saves a real title. Students should not see a due date, including the
     * create timestamp, for unpublished work.
     */
    public function isVisibleToStudents(): bool
    {
        $title = trim((string) $this->title);

        return $title !== '' && strcasecmp($title, 'Untitled Activity') !== 0;
    }

    /**
     * Instructor submission tools stay hidden on a freshly created draft
     * until the activity has been saved.
     */
    public function hasBeenSavedByInstructor(): bool
    {
        if ($this->isVisibleToStudents()) {
            return true;
        }

        return $this->created_at
            && $this->updated_at
            && $this->updated_at->greaterThan($this->created_at);
    }

    public function scopeVisibleToStudents($query)
    {
        return $query->whereNotNull('title')
            ->where('title', '!=', '')
            ->where('title', '!=', 'Untitled Activity');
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

    /**
     * The activity's class even when it has been archived. `classRoom` hides
     * archived classes (ClassRoom global scope), which would otherwise leave
     * the owning instructor unable to open past submissions.
     */
    public function classRoomIncludingArchived()
    {
        return $this->belongsTo(ClassRoom::class, 'class_id')->withoutGlobalScope('not_archived');
    }

    /**
     * Instructor that owns this activity's class (archived classes included).
     */
    public function ownerInstructorId(): ?int
    {
        $instructorId = $this->classRoomIncludingArchived?->instructor_id;

        return $instructorId !== null ? (int) $instructorId : null;
    }

    public function submissions()
    {
        return $this->hasMany(ActivitySubmission::class, 'activity_id');
    }
}
