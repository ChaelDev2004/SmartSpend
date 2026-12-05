<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Support\ExpenseBalance;
use App\Support\ExpenseValidation;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ExpenseController extends Controller
{

    const ALLOWED_ROLES = [
        'cbma_student',
        'instructor_admin',
        'instructor',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'business',
        'sub_admin',
        'admin',
        'secretary',
    ];

    // ──────────────────────────────────────────
    //  Constructor — apply auth middleware
    // ──────────────────────────────────────────

    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    // ──────────────────────────────────────────
    //  GET /expenses
    //  List all transactions for the authenticated user
    // ──────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $this->authorizeRole();

        $query = Expense::forUser(Auth::id())
            ->orderBy('transaction_date', 'desc');

        // Optional filters
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('month') && $request->filled('year')) {
            $query->whereMonth('transaction_date', $request->month)
                  ->whereYear('transaction_date', $request->year);
        }

        if ($request->filled('from') && $request->filled('to')) {
            $query->whereBetween('transaction_date', [
                $request->from . ' 00:00:00',
                $request->to   . ' 23:59:59',
            ]);
        }

        $expenses = $query->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data'    => $expenses,
            'summary' => $this->getSummary(),
            'available' => $this->availablePayload(),
        ]);
    }

    // ──────────────────────────────────────────
    //  POST /expenses
    //  Add a new expense or income record
    // ──────────────────────────────────────────

    public function store(Request $request): JsonResponse
    {
        $this->authorizeRole();

        try {
            $validated = ExpenseValidation::assertExpenseRequiresIncome(
                ExpenseValidation::assertValidCategory(
                    $request->validate(
                        ExpenseValidation::transactionRules(),
                        ExpenseValidation::transactionMessages()
                    )
                )
            );

            if (($validated['type'] ?? '') === 'expense') {
                ExpenseBalance::assertCanSpend((float) $validated['amount'], null, 'amount');
            }
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $expense = Expense::create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        $message = ucfirst($validated['type']).' added successfully.';
        if (($validated['type'] ?? '') === 'expense') {
            $limitMsg = ExpenseBalance::limitReachMessage((string) $validated['category']);
            if ($limitMsg) {
                $message .= ' '.$limitMsg;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $expense,
            'summary' => $this->getSummary(),
            'available' => $this->availablePayload(),
            'limit_reached' => ($validated['type'] ?? '') === 'expense'
                ? ExpenseBalance::limitReachMessage((string) $validated['category'])
                : null,
        ], 201);
    }

    // ──────────────────────────────────────────
    //  GET /expenses/{id}
    //  Show a single transaction
    // ──────────────────────────────────────────

    public function show(int $id): JsonResponse
    {
        $this->authorizeRole();

        $expense = Expense::forUser(Auth::id())->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $expense,
        ]);
    }

    // ──────────────────────────────────────────
    //  PUT /expenses/{id}
    //  Update a transaction (owner only)
    // ──────────────────────────────────────────

    public function update(Request $request, int $id): JsonResponse
    {
        $this->authorizeRole();

        $expense = Expense::forUser(Auth::id())->findOrFail($id);

        try {
            $validated = ExpenseValidation::assertValidCategory(
                $request->validate(
                    ExpenseValidation::transactionRules(partial: true),
                    ExpenseValidation::transactionMessages()
                ),
                $expense->type,
                $expense->category
            );

            $validated = ExpenseValidation::assertExpenseRequiresIncome(
                $validated,
                $expense->type,
                null,
                $expense->type === 'expense'
            );

            $nextType = $validated['type'] ?? $expense->type;
            $nextAmount = (float) ($validated['amount'] ?? $expense->amount);
            if ($nextType === 'expense') {
                // Cash impact that must still fit in available balance.
                if ($expense->type === 'expense') {
                    $needed = max(0, $nextAmount - (float) $expense->amount);
                } elseif ($expense->type === 'income') {
                    // Converting income → expense removes income and adds spending.
                    $needed = $nextAmount + (float) $expense->amount;
                } else {
                    $needed = $nextAmount;
                }
                if ($needed > 0) {
                    ExpenseBalance::assertCanSpend($needed, null, 'amount');
                }
            }
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $expense->update($validated);
        $fresh = $expense->fresh();

        $message = 'Transaction updated successfully.';
        $limitMsg = null;
        if ($fresh->type === 'expense') {
            $limitMsg = ExpenseBalance::limitReachMessage((string) $fresh->category);
            if ($limitMsg) {
                $message .= ' '.$limitMsg;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $fresh,
            'summary' => $this->getSummary(),
            'available' => $this->availablePayload(),
            'limit_reached' => $limitMsg,
        ]);
    }

    // ──────────────────────────────────────────
    //  DELETE /expenses/{id}
    //  Soft-delete a transaction (owner only)
    // ──────────────────────────────────────────

    public function destroy(int $id): JsonResponse
    {
        $this->authorizeRole();

        $expense = Expense::forUser(Auth::id())->findOrFail($id);
        $expense->delete();

        return response()->json([
            'success' => true,
            'message' => 'Transaction deleted successfully.',
            'summary' => $this->getSummary(),
            'available' => $this->availablePayload(),
        ]);
    }

    // ──────────────────────────────────────────
    //  GET /expenses/summary
    //  Balance, total income, total expenses + category breakdown
    // ──────────────────────────────────────────

    public function summary(Request $request): JsonResponse
    {
        $this->authorizeRole();

        $period = $request->get('period', 'all'); // all | month | year

        $base = Expense::forUser(Auth::id());

        if ($period === 'month') {
            $base = $base->thisMonth();
        } elseif ($period === 'year') {
            $base = $base->thisYear();
        }

        $totalIncome   = (clone $base)->income()->sum('amount');
        $totalExpenses = (clone $base)->expenses()->sum('amount');
        $balance       = $totalIncome - $totalExpenses;

        // Category breakdown for expenses
        $byCategory = (clone $base)
            ->expenses()
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        // Income breakdown
        $incomeByCategory = (clone $base)
            ->income()
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $available = $this->availablePayload();

        return response()->json([
            'success' => true,
            'data'    => [
                'period'              => $period,
                'balance'             => round($balance, 2),
                'total_income'        => round($totalIncome, 2),
                'total_expenses'      => round($totalExpenses, 2),
                'expense_by_category' => $byCategory,
                'income_by_category'  => $incomeByCategory,
                // Lifetime money rules used by mobile UI (income-first + limits/goals).
                'has_income'          => $available['has_income'],
                'can_add_expense'     => $available['can_add_expense'],
                'available_balance'   => $available['available_balance'],
                'reserved_for_limits' => $available['reserved_for_limits'],
                'free_to_spend'       => $available['free_to_spend'],
            ],
            'available' => $available,
        ]);
    }

    // ──────────────────────────────────────────
    //  GET /expenses/categories
    //  Return available categories per type
    // ──────────────────────────────────────────

    public function categories(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'expense' => Expense::EXPENSE_CATEGORIES,
                'income'  => Expense::INCOME_CATEGORIES,
            ],
        ]);
    }

    // ──────────────────────────────────────────
    //  Private helpers
    // ──────────────────────────────────────────

    private function authorizeRole(): void
    {
        $user = Auth::user();

        if (!$user || !in_array($user->role, self::ALLOWED_ROLES)) {
            abort(403, 'Your role does not have access to the expense tracker.');
        }
    }

    private function getSummary(): array
    {
        $userId        = Auth::id();
        $totalIncome   = Expense::forUser($userId)->income()->sum('amount');
        $totalExpenses = Expense::forUser($userId)->expenses()->sum('amount');
        $available     = $this->availablePayload();

        return [
            'total_income'        => round($totalIncome, 2),
            'total_expenses'      => round($totalExpenses, 2),
            'balance'             => round($totalIncome - $totalExpenses, 2),
            'has_income'          => $available['has_income'],
            'can_add_expense'     => $available['can_add_expense'],
            'available_balance'   => $available['available_balance'],
            'reserved_for_limits' => $available['reserved_for_limits'],
            'free_to_spend'       => $available['free_to_spend'],
        ];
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
}
