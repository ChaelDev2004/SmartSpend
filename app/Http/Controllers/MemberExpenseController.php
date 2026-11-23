<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\SavingGoal;
use App\Models\SpendingLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MemberExpenseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $period = in_array($request->get('period'), ['month', 'year', 'all'], true)
            ? $request->get('period')
            : 'month';

        $tab = in_array($request->get('tab'), ['transactions', 'limits', 'goals'], true)
            ? $request->get('tab')
            : 'transactions';

        $type = in_array($request->get('type'), ['expense', 'income'], true)
            ? $request->get('type')
            : null;

        $category = $request->filled('category') ? (string) $request->get('category') : null;
        $search = trim((string) $request->get('search', ''));

        $base = $this->periodQuery($period);

        $totalIncome = (float) (clone $base)->where('type', 'income')->sum('amount');
        $totalExpenses = (float) (clone $base)->where('type', 'expense')->sum('amount');

        $byCategory = (clone $base)
            ->where('type', 'expense')
            ->selectRaw('category, SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $list = clone $base;
        if ($type) {
            $list->where('type', $type);
        }
        if ($category) {
            $list->where('category', $category);
        }
        if ($search !== '') {
            $list->where(function ($query) use ($search) {
                $query->where('notes', 'like', '%'.$search.'%')
                    ->orWhere('category', 'like', '%'.$search.'%');
            });
        }

        $transactions = $list
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->appends($request->only(['period', 'type', 'category', 'search', 'tab']));

        $editing = null;
        if ($request->filled('edit')) {
            $editing = Expense::forUser(Auth::id())->find($request->integer('edit'));
        }

        $monthByCategory = Expense::forUser(Auth::id())
            ->expenses()
            ->whereBetween('transaction_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->selectRaw('category, SUM(amount) as total')
            ->groupBy('category')
            ->pluck('total', 'category');
        $monthSpent = round((float) $monthByCategory->sum(), 2);

        return view('nonWorking.expenses.index', [
            'layout' => $this->layoutName(),
            'expenseRoute' => $this->expenseRoutePrefix(),
            'transactions' => $transactions,
            'totalIncome' => round($totalIncome, 2),
            'totalExpenses' => round($totalExpenses, 2),
            'balance' => round($totalIncome - $totalExpenses, 2),
            'byCategory' => $byCategory,
            'period' => $period,
            'tab' => $tab,
            'type' => $type,
            'category' => $category,
            'search' => $search,
            'editing' => $editing,
            'expenseCategories' => Expense::EXPENSE_CATEGORIES,
            'incomeCategories' => Expense::INCOME_CATEGORIES,
            'spendingLimits' => SpendingLimit::forUser(Auth::id())->orderBy('category')->get(),
            'savingGoals' => SavingGoal::forUser(Auth::id())->latest()->get(),
            'monthSpent' => $monthSpent,
            'monthSpentByCategory' => $monthByCategory,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateTransaction($request);

        Expense::create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        return $this->backToExpenses($request, 'transactions', $validated['transaction_date'])
            ->with('success', ucfirst($validated['type']).' saved.');
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizeOwner($expense);
        $validated = $this->validateTransaction($request);
        $expense->update($validated);

        return $this->backToExpenses($request, 'transactions', $validated['transaction_date'])
            ->with('success', 'Transaction updated.');
    }

    public function storeLimit(Request $request)
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', Rule::in(Expense::EXPENSE_CATEGORIES)],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);

        SpendingLimit::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'category' => $validated['category'] ?? '',
            ],
            ['amount' => $validated['amount']]
        );

        return $this->backToExpenses($request, 'limits')
            ->with('success', 'Spending limit saved.');
    }

    public function destroyLimit(Request $request, SpendingLimit $spendingLimit)
    {
        $this->authorizeRecord($spendingLimit);
        $spendingLimit->delete();

        return $this->backToExpenses($request, 'limits')
            ->with('success', 'Spending limit removed.');
    }

    public function storeGoal(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'target_amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'saved_amount' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'target_date' => ['nullable', 'date'],
        ]);

        SavingGoal::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'target_amount' => $validated['target_amount'],
            'saved_amount' => $validated['saved_amount'] ?? 0,
            'target_date' => $validated['target_date'] ?? null,
        ]);

        return $this->backToExpenses($request, 'goals')
            ->with('success', 'Saving goal saved.');
    }

    public function addToGoal(Request $request, SavingGoal $savingGoal)
    {
        $this->authorizeRecord($savingGoal);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
        ]);

        $savingGoal->update([
            'saved_amount' => min(99999999.99, (float) $savingGoal->saved_amount + (float) $validated['amount']),
        ]);

        return $this->backToExpenses($request, 'goals')
            ->with('success', 'Savings added to '.$savingGoal->name.'.');
    }

    public function destroyGoal(Request $request, SavingGoal $savingGoal)
    {
        $this->authorizeRecord($savingGoal);
        $savingGoal->delete();

        return $this->backToExpenses($request, 'goals')
            ->with('success', 'Saving goal removed.');
    }

    public function destroy(Request $request, Expense $expense)
    {
        $this->authorizeOwner($expense);
        $expense->delete();

        return $this->backToExpenses($request, 'transactions')
            ->with('success', 'Transaction removed.');
    }

    private function backToExpenses(Request $request, string $tab, ?string $date = null)
    {
        $period = $request->get('period', 'month');
        if ($date) {
            $period = $this->periodIncluding((string) $period, $date);
        } elseif (! in_array($period, ['month', 'year', 'all'], true)) {
            $period = 'month';
        }

        return redirect()->route($this->expenseRoutePrefix().'.index', [
            'period' => $period,
            'tab' => $tab,
        ]);
    }

    private function usesStaffTracker(): bool
    {
        return in_array(Auth::user()->role, \App\Models\User::expandRoles(['super_admin', 'admin', 'secretary']), true);
    }

    private function usesInstructorTracker(): bool
    {
        return in_array(Auth::user()->role, \App\Models\User::expandRoles(['instructor_admin']), true);
    }

    private function expenseRoutePrefix(): string
    {
        if ($this->usesInstructorTracker()) {
            return 'instructor.expenses';
        }

        return $this->usesStaffTracker() ? 'staff.expenses' : 'nonWorking.expenses';
    }

    private function layoutName(): string
    {
        if ($this->usesInstructorTracker()) {
            return 'layouts.instructor';
        }

        return match (Auth::user()->role) {
            'secretary' => 'layouts.secretary',
            'admin', 'dean', 'super_admin' => 'layouts.staff-app',
            default => 'layouts.nonworking',
        };
    }

    private function periodQuery(string $period)
    {
        $query = Expense::forUser(Auth::id());

        if ($period === 'month') {
            $query->whereBetween('transaction_date', [now()->startOfMonth(), now()->endOfMonth()]);
        } elseif ($period === 'year') {
            $query->whereBetween('transaction_date', [now()->startOfYear(), now()->endOfYear()]);
        }

        return $query;
    }

    private function periodIncluding(string $period, string $date): string
    {
        $when = \Carbon\Carbon::parse($date);
        $period = in_array($period, ['month', 'year', 'all'], true) ? $period : 'month';

        if ($period === 'month' && ! $when->isSameMonth(now())) {
            return 'all';
        }

        if ($period === 'year' && ! $when->isSameYear(now())) {
            return 'all';
        }

        return $period;
    }

    private function authorizeOwner(Expense $expense): void
    {
        $this->authorizeRecord($expense);
    }

    private function authorizeRecord(object $record): void
    {
        abort_unless((int) $record->user_id === (int) Auth::id(), 403);
    }

    private function validateTransaction(Request $request): array
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['expense', 'income'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'category' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'transaction_date' => ['required', 'date'],
        ]);

        if (! Expense::isValidCategory($validated['type'], $validated['category'])) {
            throw ValidationException::withMessages([
                'category' => 'Choose a category that matches this transaction type.',
            ]);
        }

        return $validated;
    }
}
