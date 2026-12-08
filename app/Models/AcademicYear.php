<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = [
        'name',
        'starts_on',
        'ends_on',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_active' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function semesters(): HasMany
    {
        return $this->hasMany(AcademicSemester::class)->orderBy('starts_on')->orderBy('id');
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
        return $this->name;
    }

    /**
     * Title generated from the year span, e.g. "2026-2027".
     */
    public static function titleFor(int $startYear, int $endYear): string
    {
        return $startYear.'-'.$endYear;
    }

    /**
     * [start, end] years parsed from a "2026-2027" style title, or nulls.
     *
     * @return array{0: int|null, 1: int|null}
     */
    public function yearSpan(): array
    {
        if (preg_match('/^\s*(\d{4})\s*[-–]\s*(\d{4})\s*$/u', (string) $this->name, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }

        return [$this->starts_on?->year, $this->ends_on?->year];
    }

    /**
     * Year dates follow its semesters: earliest semester start → latest semester end.
     */
    public function syncDatesFromSemesters(): void
    {
        $semesters = $this->semesters()->get(['starts_on', 'ends_on']);

        $this->forceFill([
            'starts_on' => $semesters->pluck('starts_on')->filter()->min(),
            'ends_on' => $semesters->pluck('ends_on')->filter()->max(),
        ])->save();
    }
}
