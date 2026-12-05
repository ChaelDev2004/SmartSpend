<?php

use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpensePlanController;
use Illuminate\Support\Facades\Route;

/*
| Expense Tracker API
| Docs: docs/API_EXPENSES.md
|
| Rules (parity with web):
| - No expense / limit / goal funding until lifetime income > 0
| - Spending limits reserve unspent budget from available income
| - Goal funding creates a Savings expense (decreases income/balance)
*/

Route::middleware(['auth:sanctum', 'expense.access'])
    ->prefix('expenses')
    ->name('expenses.')
    ->group(function () {

        // GET /api/expenses  — list + summary + available
        // Query: type, category, month, year, from, to, per_page
        Route::get('/', [ExpenseController::class, 'index'])->name('index');

        // POST /api/expenses  — { type, amount, category, notes?, transaction_date }
        // Expense blocked until income exists; returns available + limit_reached
        Route::post('/', [ExpenseController::class, 'store'])->name('store');

        // GET /api/expenses/categories  — { expense: [...incl Savings], income: [...] }
        Route::get('/categories', [ExpenseController::class, 'categories'])->name('categories');

        // GET /api/expenses/summary?period=month|year|all
        // Includes has_income, can_add_expense, free_to_spend, reserved_for_limits
        Route::get('/summary', [ExpenseController::class, 'summary'])->name('summary');

        // Spending limits — reserve from available income
        // POST { category|null, amount }
        Route::get('/limits', [ExpensePlanController::class, 'indexLimits'])->name('limits.index');
        Route::post('/limits', [ExpensePlanController::class, 'storeLimit'])->name('limits.store');
        Route::put('/limits/{id}', [ExpensePlanController::class, 'updateLimit'])->name('limits.update');
        Route::delete('/limits/{id}', [ExpensePlanController::class, 'destroyLimit'])->name('limits.destroy');

        // Goals — funding creates Savings expense
        // POST /goals  { name, target_amount, saved_amount?, target_date? }
        // POST /goals/{id}/add  { amount }
        Route::get('/goals', [ExpensePlanController::class, 'indexGoals'])->name('goals.index');
        Route::post('/goals', [ExpensePlanController::class, 'storeGoal'])->name('goals.store');
        Route::put('/goals/{id}', [ExpensePlanController::class, 'updateGoal'])->name('goals.update');
        Route::post('/goals/{id}/add', [ExpensePlanController::class, 'addToGoal'])->name('goals.add');
        Route::delete('/goals/{id}', [ExpensePlanController::class, 'destroyGoal'])->name('goals.destroy');

        Route::get('/{id}', [ExpenseController::class, 'show'])->name('show');
        Route::put('/{id}', [ExpenseController::class, 'update'])->name('update');
        Route::delete('/{id}', [ExpenseController::class, 'destroy'])->name('destroy');
    });
