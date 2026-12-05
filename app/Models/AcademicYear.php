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
}
