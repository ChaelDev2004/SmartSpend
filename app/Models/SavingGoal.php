<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavingGoal extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'target_amount',
        'saved_amount',
        'target_date',
    ];

    protected $casts = [
        'target_amount' => 'decimal:2',
        'saved_amount' => 'decimal:2',
        'target_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function progressPercent(): int
    {
        $target = (float) $this->target_amount;

        if ($target <= 0) {
            return 0;
        }

        return (int) min(100, round(((float) $this->saved_amount / $target) * 100));
    }

    public function remainingAmount(): float
    {
        return max(0, (float) $this->target_amount - (float) $this->saved_amount);
    }

    public function isAchieved(): bool
    {
        return $this->progressPercent() >= 100;
    }

    public function tierLabel(): string
    {
        $pct = $this->progressPercent();

        if ($pct >= 100) {
            return 'Unlocked';
        }
        if ($pct >= 75) {
            return 'Almost there';
        }
        if ($pct >= 50) {
            return 'Halfway';
        }
        if ($pct >= 25) {
            return 'Getting started';
        }

        return 'New goal';
    }
}
