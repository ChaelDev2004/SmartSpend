<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\SavingGoal;
use App\Models\SpendingLimit;
use App\Support\ExpenseBalance;
use App\Support\ExpenseValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        // Prefer tx_type (filter form); keep legacy ?type= support.
        $typeParam = $request->get('tx_type', $request->get('type'));
        $type = in_array($typeParam, ['expense', 'income'], true)
            ? $typeParam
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
            ->appends(array_filter([
                'period' => $request->get('period'),
                'tx_type' => $type,
                'category' => $category,
                'search' => $search !== '' ? $search : null,
                'tab' => $tab,
            ], fn ($v) => $v !== null && $v !== ''));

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
        $lifetimeIncome = ExpenseBalance::lifetimeIncome();
        $hasIncome = $lifetimeIncome > 0;
        $availableBalance = ExpenseBalance::availableBalance();
        $reservedForLimits = ExpenseBalance::reservedForLimits();
        $freeToSpend = ExpenseBalance::freeToSpend();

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
            'hasIncome' => $hasIncome,
            'lifetimeIncome' => round($lifetimeIncome, 2),
            'availableBalance' => $availableBalance,
            'reservedForLimits' => $reservedForLimits,
            'freeToSpend' => $freeToSpend,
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

        if (($validated['type'] ?? '') === 'expense') {
            ExpenseBalance::assertCanSpend((float) $validated['amount'], null, 'amount');
        }

        Expense::create([
            ...$validated,
            'user_id' => Auth::id(),
        ]);

        $message = ucfirst($validated['type']).' saved.';
        if (($validated['type'] ?? '') === 'expense') {
            $limitMsg = ExpenseBalance::limitReachMessage((string) $validated['category']);
            if ($limitMsg) {
                $message .= ' '.$limitMsg;
            }
        }

        return $this->backToExpenses($request, 'transactions', $validated['transaction_date'])
            ->with('success', $message);
    }

    public function update(Request $request, Expense $expense)
    {
        $this->authorizeOwner($expense);
        $validated = $this->validateTransaction($request, $expense);
        $expense->update($validated);

        return $this->backToExpenses($request, 'transactions', $validated['transaction_date'])
            ->with('success', 'Transaction updated.');
    }

    public function storeLimit(Request $request)
    {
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

        SpendingLimit::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'category' => $category,
            ],
            ['amount' => $validated['amount']]
        );

        $label = $category === '' ? 'All spending' : $category;

        return $this->backToExpenses($request, 'limits')
            ->with(
                'success',
                $label.' limit saved. Unspent budget is reserved from your available income until you spend it.'
            );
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
        $validated = ExpenseValidation::assertGoalAmounts(
            $request->validate(ExpenseValidation::goalRules(), ExpenseValidation::goalMessages())
        );

        ExpenseBalance::assertHasIncome();

        $initialSaved = round((float) ($validated['saved_amount'] ?? 0), 2);
        if ($initialSaved > 0) {
            ExpenseBalance::assertCanUseAmount($initialSaved, null, 'saved_amount');
        }

        $goal = SavingGoal::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'target_amount' => $validated['target_amount'],
            'saved_amount' => 0,
            'target_date' => $validated['target_date'] ?? null,
        ]);

        if ($initialSaved > 0) {
            ExpenseBalance::fundGoal($goal, $initialSaved);
            $goal->refresh();
        }

        $redirect = $this->backToExpenses($request, 'goals')
            ->with(
                'success',
                'Achievement goal created: '.$goal->name.'.'
                .($initialSaved > 0 ? ' ₱'.number_format($initialSaved, 2).' moved from available income into Savings.' : '')
            );

        if ($goal->isAchieved()) {
            return $redirect->with('achievement', $this->achievementFlash($goal));
        }

        return $redirect;
    }

    public function addToGoal(Request $request, SavingGoal $savingGoal)
    {
        $this->authorizeRecord($savingGoal);

        $validated = $request->validate([
            'amount' => ExpenseValidation::moneyRules(),
        ], ExpenseValidation::moneyMessages());

        if ($savingGoal->isAchieved()) {
            return $this->backToExpenses($request, 'goals')
                ->with('success', $savingGoal->name.' is already unlocked. Congrats again!');
        }

        $applied = ExpenseBalance::fundGoal($savingGoal, (float) $validated['amount']);
        $savingGoal->refresh();

        $redirect = $this->backToExpenses($request, 'goals');

        if ($savingGoal->isAchieved()) {
            return $redirect
                ->with(
                    'success',
                    'Achievement unlocked! ₱'.number_format($applied, 2).' decreased from your available income.'
                )
                ->with('achievement', $this->achievementFlash($savingGoal));
        }

        $filled = '₱'.number_format((float) $savingGoal->saved_amount, 2);
        $goalAmount = '₱'.number_format((float) $savingGoal->target_amount, 2);
        $remaining = $savingGoal->remainingAmount();

        return $redirect->with(
            'success',
            'Filled '.$filled.' of '.$goalAmount.
            ' — ₱'.number_format($applied, 2).' decreased from available income.'.
            ($remaining > 0 ? ' Need ₱'.number_format($remaining, 2).' more to unlock.' : '')
        );
    }

    public function destroyGoal(Request $request, SavingGoal $savingGoal)
    {
        $this->authorizeRecord($savingGoal);
        $savingGoal->delete();

        return $this->backToExpenses($request, 'goals')
            ->with('success', 'Achievement goal removed.');
    }

    private function achievementFlash(SavingGoal $goal): array
    {
        $amount = '₱'.number_format((float) $goal->target_amount, 2);

        return [
            'title' => 'Congrats!',
            'name' => $goal->name,
            'amount' => $amount,
            'message' => 'Goal filled! You reached '.$amount.' for "'.$goal->name.'" — achievement unlocked!',
        ];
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

    private function usesStudentTracker(): bool
    {
        return Auth::user()->role === 'cbma_student';
    }

    private function expenseRoutePrefix(): string
    {
        if ($this->usesInstructorTracker()) {
            return 'instructor.expenses';
        }

        if ($this->usesStudentTracker()) {
            return 'student.expenses';
        }

        return $this->usesStaffTracker() ? 'staff.expenses' : 'nonWorking.expenses';
    }

    private function layoutName(): string
    {
        if ($this->usesInstructorTracker()) {
            return 'layouts.instructor';
        }

        if ($this->usesStudentTracker()) {
            return 'layouts.student';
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

    private function validateTransaction(Request $request, ?Expense $existing = null): array
    {
        $validated = $request->validate(
            ExpenseValidation::transactionRules(),
            ExpenseValidation::transactionMessages()
        );

        $validated = ExpenseValidation::assertValidCategory($validated);

        return ExpenseValidation::assertExpenseRequiresIncome(
            $validated,
            null,
            null,
            $existing !== null && $existing->type === 'expense'
        );
    }
}
