<?php

namespace App\Http\Controllers;

use App\Models\Expense;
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
            $validated = ExpenseValidation::assertValidCategory(
                $request->validate(
                    ExpenseValidation::transactionRules(),
                    ExpenseValidation::transactionMessages()
                )
            );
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

        return response()->json([
            'success' => true,
            'message' => ucfirst($validated['type']) . ' added successfully.',
            'data'    => $expense,
            'summary' => $this->getSummary(),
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
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?: 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $expense->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Transaction updated successfully.',
            'data'    => $expense->fresh(),
            'summary' => $this->getSummary(),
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

        return response()->json([
            'success' => true,
            'data'    => [
                'period'              => $period,
                'balance'             => round($balance, 2),
                'total_income'        => round($totalIncome, 2),
                'total_expenses'      => round($totalExpenses, 2),
                'expense_by_category' => $byCategory,
                'income_by_category'  => $incomeByCategory,
            ],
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

        return [
            'total_income'   => round($totalIncome, 2),
            'total_expenses' => round($totalExpenses, 2),
            'balance'        => round($totalIncome - $totalExpenses, 2),
        ];
    }
}
