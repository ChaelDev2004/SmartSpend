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
    ];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_active' => 'boolean',
    ];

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
