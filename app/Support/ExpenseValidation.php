<?php

namespace App\Support;

use App\Models\Expense;
use App\Models\SavingGoal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExpenseValidation
{
    /**
     * @return array<string, mixed>
     */
    public static function transactionRules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'type' => [$req, Rule::in(['expense', 'income'])],
            'amount' => [$req, 'numeric', 'min:0.01', 'max:99999999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            'category' => [$req, 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'transaction_date' => [$req, 'date', 'after_or_equal:2000-01-01', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function transactionMessages(): array
    {
        return [
            'type.required' => 'Choose expense or income.',
            'type.in' => 'Type must be expense or income.',
            'amount.required' => 'Amount is required.',
            'amount.numeric' => 'Amount must be a number only.',
            'amount.regex' => 'Amount must be a valid number with up to 2 decimal places.',
            'amount.min' => 'Amount must be at least 0.01.',
            'amount.max' => 'Amount is too large.',
            'category.required' => 'Category is required.',
            'transaction_date.required' => 'Date is required.',
            'transaction_date.date' => 'Enter a valid date.',
            'transaction_date.after_or_equal' => 'Date cannot be before year 2000.',
            'transaction_date.before_or_equal' => 'Date cannot be in the future.',
            'notes.max' => 'Notes may not exceed 500 characters.',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function assertValidCategory(array $validated, ?string $fallbackType = null, ?string $fallbackCategory = null): array
    {
        $type = $validated['type'] ?? $fallbackType;
        $category = $validated['category'] ?? $fallbackCategory;

        if ($type === null || $category === null) {
            return $validated;
        }

        if (! Expense::isValidCategory((string) $type, (string) $category)) {
            throw ValidationException::withMessages([
                'category' => 'Choose a category that matches this transaction type.',
            ]);
        }

        return $validated;
    }

    /**
     * Block new expense transactions until the user has recorded at least some income.
     * Existing expense rows may still be edited when $alreadyExpense is true.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function assertExpenseRequiresIncome(
        array $validated,
        ?string $fallbackType = null,
        ?int $userId = null,
        bool $alreadyExpense = false
    ): array {
        $type = $validated['type'] ?? $fallbackType;

        if ($type !== 'expense' || $alreadyExpense) {
            return $validated;
        }

        $incomeTotal = (float) Expense::forUser($userId ?? Auth::id())->income()->sum('amount');

        if ($incomeTotal <= 0) {
            throw ValidationException::withMessages([
                'type' => 'Add income first before recording expenses.',
            ]);
        }

        return $validated;
    }

    /**
     * @return array<string, mixed>
     */
    public static function moneyRules(bool $required = true, float $min = 0.01): array
    {
        $req = $required ? 'required' : 'nullable';

        return [$req, 'numeric', 'min:'.$min, 'max:99999999.99', 'regex:/^\d+(\.\d{1,2})?$/'];
    }

    /**
     * @return array<string, string>
     */
    public static function moneyMessages(string $field = 'amount'): array
    {
        return [
            $field.'.required' => 'Amount is required.',
            $field.'.numeric' => 'Amount must be a number only.',
            $field.'.regex' => 'Amount must be a valid number with up to 2 decimal places.',
            $field.'.min' => 'Amount must be at least 0.01.',
            $field.'.max' => 'Amount is too large.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function limitRules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'category' => ['nullable', 'string', Rule::in(Expense::EXPENSE_CATEGORIES)],
            'amount' => array_merge([$req], array_slice(self::moneyRules(true), 1)),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function limitMessages(): array
    {
        return array_merge(self::moneyMessages(), [
            'category.in' => 'Choose a valid expense category, or leave blank for all spending.',
            'amount.required' => 'Monthly limit amount is required.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public static function goalRules(bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';

        return [
            'name' => [$req, 'string', 'min:2', 'max:80'],
            'target_amount' => array_merge([$req], array_slice(self::moneyRules(true), 1)),
            'saved_amount' => self::moneyRules(false, 0),
            'target_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function goalMessages(): array
    {
        return array_merge(
            self::moneyMessages('target_amount'),
            self::moneyMessages('saved_amount'),
            [
                'name.required' => 'Milestone name is required.',
                'name.min' => 'Milestone name must be at least 2 characters.',
                'name.max' => 'Milestone name may not exceed 80 characters.',
                'target_amount.required' => 'Target amount is required.',
                'target_date.after_or_equal' => 'Target date cannot be in the past.',
                'saved_amount.min' => 'Already saved cannot be negative.',
                'saved_amount.lte' => 'Already saved cannot be greater than the target.',
            ]
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    public static function assertGoalAmounts(array $validated, ?SavingGoal $existing = null): array
    {
        $target = array_key_exists('target_amount', $validated)
            ? (float) $validated['target_amount']
            : (float) optional($existing)->target_amount;

        $saved = array_key_exists('saved_amount', $validated)
            ? (float) ($validated['saved_amount'] ?? 0)
            : (float) (optional($existing)->saved_amount ?? 0);

        if ($target > 0 && $saved > $target) {
            throw ValidationException::withMessages([
                'saved_amount' => 'Already saved cannot be greater than the target.',
            ]);
        }

        if (isset($validated['name'])) {
            $name = trim((string) $validated['name']);
            $validated['name'] = $name;

            $taken = SavingGoal::forUser(Auth::id())
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
                ->exists();

            if ($taken) {
                throw ValidationException::withMessages([
                    'name' => 'You already have an achievement goal with this name.',
                ]);
            }
        }

        return $validated;
    }
}
