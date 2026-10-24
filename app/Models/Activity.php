<?php

namespace App\Models;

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

