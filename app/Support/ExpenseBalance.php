<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\SavingGoal;
use App\Models\SpendingLimit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseBalance
{
    public static function lifetimeIncome(?int $userId = null): float
    {
        return (float) Expense::forUser($userId ?? Auth::id())->income()->sum('amount');
    }

    public static function lifetimeExpenses(?int $userId = null): float
    {
        return (float) Expense::forUser($userId ?? Auth::id())->expenses()->sum('amount');
    }

    /**
     * Cash left after all income and expense transactions.
     */
    public static function availableBalance(?int $userId = null): float
    {
        return round(self::lifetimeIncome($userId) - self::lifetimeExpenses($userId), 2);
    }

    /**
     * Unspent portion of monthly spending limits reserved from free money.
     * Example: Food limit ₱3,000 with ₱500 spent reserves ₱2,500.
     */
    public static function reservedForLimits(?int $userId = null): float
    {
        $userId = $userId ?? Auth::id();
        $spentByCategory = Expense::forUser($userId)
            ->expenses()
            ->thisMonth()
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $monthSpent = round((float) $spentByCategory->sum(), 2);
        $reserved = 0.0;

        foreach (SpendingLimit::forUser($userId)->get() as $limit) {
            $cap = (float) $limit->amount;
            $spent = $limit->isOverall()
                ? $monthSpent
                : (float) ($spentByCategory[$limit->category] ?? 0);
            $reserved += max(0, $cap - $spent);
        }

        return round($reserved, 2);
    }

    /**
     * Money free to spend or put into goals after expenses and unspent limits.
     */
    public static function freeToSpend(?int $userId = null): float
    {
        return round(max(0, self::availableBalance($userId) - self::reservedForLimits($userId)), 2);
    }

    public static function assertHasIncome(?int $userId = null): void
    {
        if (self::lifetimeIncome($userId) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Add income first before using spending limits or goals.',
            ]);
        }
    }

    public static function assertCanSpend(float $amount, ?int $userId = null, string $field = 'amount'): void
    {
        self::assertHasIncome($userId);

        $available = self::availableBalance($userId);
        if ($amount > $available + 0.00001) {
            throw ValidationException::withMessages([
                $field => 'Not enough available income. Balance: ₱'.number_format($available, 2).'.',
            ]);
        }
    }

    /**
     * Goals / new budget reserves must come from money not already reserved by limits.
     */
    public static function assertCanUseAmount(float $amount, ?int $userId = null, string $field = 'amount'): void
    {
        self::assertHasIncome($userId);

        $free = self::freeToSpend($userId);
        if ($amount > $free + 0.00001) {
            throw ValidationException::withMessages([
                $field => 'Not enough available income. Free to use: ₱'.number_format($free, 2).'.',
            ]);
        }
    }

    /**
     * Record a Savings expense so goal funding decreases available income.
     *
     * @return float Actual amount applied to the goal
     */
    public static function fundGoal(SavingGoal $goal, float $amount, ?int $userId = null): float
    {
        $userId = $userId ?? (int) ($goal->user_id ?: Auth::id());
        $amount = round(max(0, $amount), 2);

        if ($amount <= 0) {
            return 0.0;
        }

        $remaining = $goal->remainingAmount();
        $applied = round(min($amount, $remaining), 2);

        if ($applied <= 0) {
            return 0.0;
        }

        self::assertCanUseAmount($applied, $userId);

        return DB::transaction(function () use ($goal, $applied, $userId) {
            Expense::create([
                'user_id' => $userId,
                'type' => 'expense',
                'amount' => $applied,
                'category' => 'Savings',
                'notes' => 'Saved toward: '.$goal->name,
                'transaction_date' => now()->toDateString(),
            ]);

            $goal->update([
                'saved_amount' => round((float) $goal->saved_amount + $applied, 2),
            ]);

            return $applied;
        });
    }

    /**
     * After an expense is saved, describe limit impact for flash messages.
     */
    public static function limitReachMessage(string $category, ?int $userId = null): ?string
    {
        $userId = $userId ?? Auth::id();
        $limits = SpendingLimit::forUser($userId)
            ->where(function ($q) use ($category) {
                $q->where('category', $category)->orWhere('category', '');
            })
            ->get();

        if ($limits->isEmpty()) {
            return null;
        }

        $spentByCategory = Expense::forUser($userId)
            ->expenses()
            ->thisMonth()
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $monthSpent = round((float) $spentByCategory->sum(), 2);
        $messages = [];

        foreach ($limits as $limit) {
            $cap = (float) $limit->amount;
            if ($cap <= 0) {
                continue;
            }

            $spent = $limit->isOverall()
                ? $monthSpent
                : (float) ($spentByCategory[$limit->category] ?? 0);

            if ($spent + 0.00001 >= $cap) {
                $label = $limit->label();
                $messages[] = $label.' limit reached (₱'.number_format($spent, 2).' of ₱'.number_format($cap, 2).'). This spending decreased your available income.';
            }
        }

        return $messages[0] ?? null;
    }

    /**
     * When creating/updating a spending limit, require income and enough free cash
     * for any newly reserved (unspent) amount.
     */
    public static function assertCanReserveLimit(float $newAmount, string $category = '', ?SpendingLimit $existing = null, ?int $userId = null): void
    {
        $userId = $userId ?? Auth::id();
        self::assertHasIncome($userId);

        $spentByCategory = Expense::forUser($userId)
            ->expenses()
            ->thisMonth()
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $monthSpent = round((float) $spentByCategory->sum(), 2);
        $spent = $category === ''
            ? $monthSpent
            : (float) ($spentByCategory[$category] ?? 0);

        $newReserved = max(0, $newAmount - $spent);
        $oldReserved = 0.0;

        if ($existing) {
            $oldSpent = $existing->isOverall()
                ? $monthSpent
                : (float) ($spentByCategory[$existing->category] ?? 0);
            $oldReserved = max(0, (float) $existing->amount - $oldSpent);
        }

        $extraReserve = max(0, $newReserved - $oldReserved);
        if ($extraReserve <= 0) {
            return;
        }

        // freeToSpend already subtracts oldReserved; only the increase must fit.
        $free = self::freeToSpend($userId);
        if ($extraReserve > $free + 0.00001) {
            throw ValidationException::withMessages([
                'amount' => 'Not enough available income to reserve this limit. Free to use: ₱'.number_format($free, 2).'.',
            ]);
        }
    }
}
