<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicSemester extends Model
{
    protected $fillable = [
        'academic_year_id',
        'name',
        'code',
        'starts_on',
        'ends_on',
        'is_active',
        'auto_activate',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_active' => 'boolean',
        'auto_activate' => 'boolean',
    ];

    /**
     * Status for a semester with these dates: open only once it has started.
     *
     * @return array{is_active: bool, auto_activate: bool}
     */
    public static function statusForDates($startsOn, $endsOn): array
    {
        $today = now()->toDateString();
        $start = $startsOn ? \Illuminate\Support\Carbon::parse($startsOn)->toDateString() : null;
        $end = $endsOn ? \Illuminate\Support\Carbon::parse($endsOn)->toDateString() : null;

        if ($start && $start > $today) {
            return ['is_active' => false, 'auto_activate' => true];
        }

        if ($end && $end < $today) {
            return ['is_active' => false, 'auto_activate' => false];
        }

        return ['is_active' => true, 'auto_activate' => false];
    }

    /**
     * Set every dated semester's status from its dates:
     * before start → closed (waiting), start..end → open, after end → closed.
     *
     * @return int semesters that just opened
     */
    public static function activateDue(): int
    {
        $today = now()->toDateString();
        $stamp = ['updated_at' => now()];

        // Not started yet: closed, waiting for its start date.
        static::query()
            ->whereNotNull('starts_on')
            ->whereDate('starts_on', '>', $today)
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('auto_activate', false))
            ->update(['is_active' => false, 'auto_activate' => true] + $stamp);

        // Ended: closed.
        static::query()
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '<', $today)
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('auto_activate', true))
            ->update(['is_active' => false, 'auto_activate' => false] + $stamp);

        // In progress: open.
        return static::query()
            ->whereNotNull('starts_on')
            ->whereDate('starts_on', '<=', $today)
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today))
            ->where(fn ($q) => $q->where('is_active', false)->orWhere('auto_activate', true))
            ->update(['is_active' => true, 'auto_activate' => false] + $stamp);
    }

    /**
     * Run activateDue() at most once per day per app (cheap guard for web requests).
     */
    public static function activateDueOncePerDay(): void
    {
        $key = 'academic_semesters:activated:'.now()->toDateString();

        if (\Illuminate\Support\Facades\Cache::add($key, true, now()->endOfDay())) {
            static::activateDue();
        }
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(ClassRoom::class, 'academic_semester_id');
    }

    public function isPast(): bool
    {
        if ($this->ends_on) {
            return $this->ends_on->toDateString() < now()->toDateString();
        }

        return ! $this->is_active;
    }

    public function label(): string
    {
        $year = $this->relationLoaded('academicYear')
            ? $this->academicYear?->name
            : $this->academicYear()->value('name');

        return trim(($year ? $year.' · ' : '').$this->name);
    }
}
