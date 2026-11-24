<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\SavingGoal;
use App\Models\SpendingLimit;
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
        ]);
    }

    public function storeLimit(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate(
                ExpenseValidation::limitRules(),
                ExpenseValidation::limitMessages()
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
            'message' => 'Spending limit saved.',
            'data' => $this->limitPayload($limit, $this->monthSpentByCategory()),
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

        $limit->update([
            'category' => $category,
            'amount' => $validated['amount'] ?? $limit->amount,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Spending limit updated.',
            'data' => $this->limitPayload($limit->fresh(), $this->monthSpentByCategory()),
        ]);
    }

    public function destroyLimit(int $id): JsonResponse
    {
        $this->findLimit($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Spending limit removed.',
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
        ]);
    }

    public function storeGoal(Request $request): JsonResponse
    {
        try {
            $validated = ExpenseValidation::assertGoalAmounts(
                $request->validate(ExpenseValidation::goalRules(), ExpenseValidation::goalMessages())
            );
        } catch (ValidationException $e) {
            return $this->validationError($e);
        }

        $goal = SavingGoal::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'target_amount' => $validated['target_amount'],
            'saved_amount' => $validated['saved_amount'] ?? 0,
            'target_date' => $validated['target_date'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Financial milestone saved.',
            'data' => $this->goalPayload($goal),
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

        $goal->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Financial milestone updated.',
            'data' => $this->goalPayload($goal->fresh()),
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

        $next = min(99999999.99, (float) $goal->saved_amount + (float) $validated['amount']);
        if ($next > (float) $goal->target_amount) {
            return response()->json([
                'success' => false,
                'message' => 'Added amount would exceed the milestone target.',
                'errors' => ['amount' => ['Added amount would exceed the milestone target.']],
            ], 422);
        }

        $goal->update(['saved_amount' => $next]);

        return response()->json([
            'success' => true,
            'message' => 'Savings added to '.$goal->name.'.',
            'data' => $this->goalPayload($goal->fresh()),
        ]);
    }

    public function destroyGoal(int $id): JsonResponse
    {
        $this->findGoal($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Financial milestone removed.',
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

        return [
            'id' => $goal->id,
            'name' => $goal->name,
            'target_amount' => round($target, 2),
            'saved_amount' => round($saved, 2),
            'remaining' => round(max(0, $target - $saved), 2),
            'progress_percent' => (int) min(100, round($ratio * 100)),
            'target_date' => optional($goal->target_date)?->toDateString(),
            'created_at' => $goal->created_at,
            'updated_at' => $goal->updated_at,
        ];
    }
}
