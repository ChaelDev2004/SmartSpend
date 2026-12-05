<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'type',
        'amount',
        'category',
        'notes',
        'transaction_date',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'transaction_date' => 'datetime',
    ];

    // ──────────────────────────────────────────
    //  Category constants
    // ──────────────────────────────────────────

    const EXPENSE_CATEGORIES = [
        'Food',
        'Transportation',
        'Bills',
        'Entertainment',
        'Travelling',
        'Health',
        'Education',
        'Shopping',
        'Savings',
        'Others',
    ];

    const INCOME_CATEGORIES = [
        'Salary',
        'Allowance',
        'Freelance',
        'Business',
        'Gift',
        'Others',
    ];

    public static function categoriesFor(string $type): array
    {
        return $type === 'income' ? self::INCOME_CATEGORIES : self::EXPENSE_CATEGORIES;
    }

    public static function isValidCategory(string $type, string $category): bool
    {
        return in_array($category, self::categoriesFor($type), true);
    }

    // ──────────────────────────────────────────
    //  Relationships
    // ──────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ──────────────────────────────────────────
    //  Scopes
    // ──────────────────────────────────────────

    public function scopeExpenses($query)
    {
        return $query->where('type', 'expense');
    }

    public function scopeIncome($query)
    {
        return $query->where('type', 'income');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeThisMonth($query)
    {
        return $query->whereMonth('transaction_date', now()->month)
                     ->whereYear('transaction_date', now()->year);
    }

    public function scopeThisYear($query)
    {
        return $query->whereYear('transaction_date', now()->year);
    }
}
