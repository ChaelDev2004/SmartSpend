<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\SavingGoal;
use App\Models\SpendingLimit;
use App\Support\ExpenseBalance;
use App\Support\ExpenseValidation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ExpensePlanController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function indexLimits(): JsonResponse
    {
        $spentByCategory = $this->monthSpentByCategory();

        $limits = SpendingLimit::forUser(Auth::id())
            ->orderBy('category')
            ->get()
            ->map(fn (SpendingLimit $limit) => $this->limitPayload($limit, $spentByCategory));

        return response()->json([
            'success' => true,
            'data' => $limits,
            'available' => $this->availablePayload(),
            'rules' => [
                'requires_income' => true,
                'reserves_from_income' => true,
                'note' => 'Unspent limit amounts are reserved from available income. Category spending uses the reserve and decreases cash balance.',
            ],
        ]);
    }

    public function storeLimit(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(
                ExpenseValidation::limitRules(),
                ExpenseValidation::limitMessages()
            );

            $category = $validated['category'] ?? '';
            $existing = SpendingLimit::forUser(Auth::id())
                ->where('category', $category)
                ->first();

            ExpenseBalance::assertCanReserveLimit(
                (float) $validated['amount'],
                $category,
                $existing
            );
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        $limit = SpendingLimit::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'category' => $validated['category'] ?? '',
            ],
            ['amount' => $validated['amount']]
        );

        return response()->json([
            'success' => true,
            'message' => 'Spending limit saved. Unspent budget is reserved from available income.',
            'data' => $this->limitPayload($limit, $this->monthSpentByCategory()),
            'available' => $this->availablePayload(),
        ], $limit->wasRecentlyCreated ? 201 : 200);
    }

    public function updateLimit(Request $request, int $id): JsonResponse
    {
        $limit = $this->findLimit($id);

        try {
            $validated = $request->validate(
                ExpenseValidation::limitRules(partial: true),
                ExpenseValidation::limitMessages()
            );
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        $category = array_key_exists('category', $validated)
            ? ($validated['category'] ?? '')
            : $limit->category;

        $taken = SpendingLimit::forUser(Auth::id())
            ->where('category', $category)
            ->where('id', '!=', $limit->id)
            ->exists();

        if ($taken) {
            return response()->json([
                'success' => false,
                'message' => 'A spending limit for this category already exists.',
            ], 422);
        }

        try {
            ExpenseBalance::assertCanReserveLimit(
                (float) ($validated['amount'] ?? $limit->amount),
                $category,
                $limit
            );
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        $limit->update([
            'category' => $category,
            'amount' => $validated['amount'] ?? $limit->amount,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Spending limit updated.',
            'data' => $this->limitPayload($limit->fresh(), $this->monthSpentByCategory()),
            'available' => $this->availablePayload(),
        ]);
    }

    public function destroyLimit(int $id): JsonResponse
    {
        $this->findLimit($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Spending limit removed. Reserved income is released.',
            'available' => $this->availablePayload(),
        ]);
    }

    public function indexGoals(): JsonResponse
    {
        $goals = SavingGoal::forUser(Auth::id())
            ->latest()
            ->get()
            ->map(fn (SavingGoal $goal) => $this->goalPayload($goal));

        return response()->json([
            'success' => true,
            'data' => $goals,
            'available' => $this->availablePayload(),
            'rules' => [
                'requires_income' => true,
                'funding_creates_expense' => true,
                'funding_category' => 'Savings',
                'note' => 'Adding to a goal creates a Savings expense and decreases available income.',
            ],
        ]);
    }

    public function storeGoal(Request $request): JsonResponse
    {
        try {
            $validated = ExpenseValidation::assertGoalAmounts(
                $request->validate(ExpenseValidation::goalRules(), ExpenseValidation::goalMessages())
            );

            ExpenseBalance::assertHasIncome();

            $initialSaved = round((float) ($validated['saved_amount'] ?? 0), 2);
            if ($initialSaved > 0) {
                ExpenseBalance::assertCanUseAmount($initialSaved, null, 'saved_amount');
            }
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        $initialSaved = round((float) ($validated['saved_amount'] ?? 0), 2);

        $goal = SavingGoal::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'target_amount' => $validated['target_amount'],
            'saved_amount' => 0,
            'target_date' => $validated['target_date'] ?? null,
        ]);

        if ($initialSaved > 0) {
            try {
                ExpenseBalance::fundGoal($goal, $initialSaved);
                $goal->refresh();
            } catch (ValidationException $e) {
                $goal->delete();

                return $this->validationError($e);
            }
        }

        $payload = $this->goalPayload($goal);

        return response()->json([
            'success' => true,
            'message' => $goal->isAchieved()
                ? 'Congrats! You unlocked "'.$goal->name.'" at ₱'.number_format((float) $goal->target_amount, 2).'.'
                : 'Achievement goal created.'
                    .($initialSaved > 0 ? ' Initial savings decreased available income.' : ''),
            'achievement_unlocked' => $goal->isAchieved(),
            'data' => $payload,
            'available' => $this->availablePayload(),
        ], 201);
    }

    public function updateGoal(Request $request, int $id): JsonResponse
    {
        $goal = $this->findGoal($id);

        try {
            $validated = ExpenseValidation::assertGoalAmounts(
                $request->validate(
                    ExpenseValidation::goalRules(partial: true),
                    ExpenseValidation::goalMessages()
                ),
                $goal
            );
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        $extraSaved = null;
        if (array_key_exists('saved_amount', $validated)) {
            $requested = round((float) $validated['saved_amount'], 2);
            $current = round((float) $goal->saved_amount, 2);
            if ($requested < $current) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot lower saved amount here. Saved money already decreased your income as a Savings expense.',
                    'errors' => ['saved_amount' => ['Cannot lower saved amount on update.']],
                ], 422);
            }
            if ($requested > $current) {
                $extraSaved = round($requested - $current, 2);
            }
            unset($validated['saved_amount']);
        }

        if (! empty($validated)) {
            $goal->update($validated);
        }

        if ($extraSaved !== null && $extraSaved > 0) {
            try {
                ExpenseBalance::fundGoal($goal->fresh(), $extraSaved);
            } catch (ValidationException $e) {
                return $this->validationError($e);
            }
        }

        $goal = $goal->fresh();

        return response()->json([
            'success' => true,
            'message' => $extraSaved
                ? 'Goal updated. ₱'.number_format($extraSaved, 2).' moved from available income into Savings.'
                : 'Achievement goal updated.',
            'achievement_unlocked' => $goal->isAchieved(),
            'data' => $this->goalPayload($goal),
            'available' => $this->availablePayload(),
        ]);
    }

    public function addToGoal(Request $request, int $id): JsonResponse
    {
        $goal = $this->findGoal($id);

        try {
            $validated = $request->validate([
                'amount' => ExpenseValidation::moneyRules(),
            ], ExpenseValidation::moneyMessages());
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        if ($goal->isAchieved()) {
            return response()->json([
                'success' => true,
                'message' => $goal->name.' is already unlocked.',
                'achievement_unlocked' => true,
                'data' => $this->goalPayload($goal),
                'available' => $this->availablePayload(),
            ]);
        }

        try {
            $applied = ExpenseBalance::fundGoal($goal, (float) $validated['amount']);
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        $goal = $goal->fresh();
        $unlocked = $goal->isAchieved();
        $target = (float) $goal->target_amount;

        return response()->json([
            'success' => true,
            'message' => $unlocked
                ? 'Congrats! You unlocked "'.$goal->name.'" at ₱'.number_format($target, 2).'.'
                : '₱'.number_format($applied, 2).' moved from available income into '.$goal->name.'.',
            'achievement_unlocked' => $unlocked,
            'data' => $this->goalPayload($goal),
            'available' => $this->availablePayload(),
        ]);
    }

    public function destroyGoal(int $id): JsonResponse
    {
        $this->findGoal($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Achievement goal removed. Past Savings expenses stay in your history.',
            'available' => $this->availablePayload(),
        ]);
    }

    private function findLimit(int $id): SpendingLimit
    {
        return SpendingLimit::forUser(Auth::id())->findOrFail($id);
    }

    private function findGoal(int $id): SavingGoal
    {
        return SavingGoal::forUser(Auth::id())->findOrFail($id);
    }

    private function validationError(ValidationException $e): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => collect($e->errors())->flatten()->first() ?: 'Validation failed.',
            'errors' => $e->errors(),
        ], 422);
    }

    private function monthSpentByCategory(): Collection
    {
        return Expense::forUser(Auth::id())
            ->expenses()
            ->thisMonth()
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');
    }

    private function availablePayload(): array
    {
        $lifetimeIncome = ExpenseBalance::lifetimeIncome();

        return [
            'has_income' => $lifetimeIncome > 0,
            'can_add_expense' => $lifetimeIncome > 0,
            'lifetime_income' => $lifetimeIncome,
            'lifetime_expenses' => ExpenseBalance::lifetimeExpenses(),
            'available_balance' => ExpenseBalance::availableBalance(),
            'reserved_for_limits' => ExpenseBalance::reservedForLimits(),
            'free_to_spend' => ExpenseBalance::freeToSpend(),
        ];
    }

    private function limitPayload(SpendingLimit $limit, Collection $spentByCategory): array
    {
        $spent = $limit->isOverall()
            ? (float) $spentByCategory->sum()
            : (float) ($spentByCategory[$limit->category] ?? 0);
        $cap = (float) $limit->amount;
        $ratio = $cap > 0 ? $spent / $cap : 0;

        return [
            'id' => $limit->id,
            'category' => $limit->category === '' ? null : $limit->category,
            'label' => $limit->label(),
            'amount' => round($cap, 2),
            'spent' => round($spent, 2),
            'remaining' => round($cap - $spent, 2),
            'progress_percent' => (int) min(100, round($ratio * 100)),
            'status' => $ratio > 1 ? 'over' : ($ratio >= 0.8 ? 'warn' : 'ok'),
            'created_at' => $limit->created_at,
            'updated_at' => $limit->updated_at,
        ];
    }

    private function goalPayload(SavingGoal $goal): array
    {
        $target = (float) $goal->target_amount;
        $saved = (float) $goal->saved_amount;
        $ratio = $target > 0 ? $saved / $target : 0;

        $percent = (int) min(100, round($ratio * 100));

        return [
            'id' => $goal->id,
            'name' => $goal->name,
            'target_amount' => round($target, 2),
            'saved_amount' => round($saved, 2),
            'remaining' => round(max(0, $target - $saved), 2),
            'progress_percent' => $percent,
            'is_achieved' => $percent >= 100,
            'tier_label' => $goal->tierLabel(),
            'target_date' => optional($goal->target_date)?->toDateString(),
            'created_at' => $goal->created_at,
            'updated_at' => $goal->updated_at,
        ];
    }
}
