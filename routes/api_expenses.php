<?php

use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExpensePlanController;
use Illuminate\Support\Facades\Route;


Route::middleware(['auth:sanctum', 'expense.access'])
    ->prefix('expenses')
    ->name('expenses.')
    ->group(function () {

        // ── List & filter transactions ───────────────────────────────
        // GET /api/expenses
        // Query params: type, category, month, year, from, to, per_page
        Route::get('/',            [ExpenseController::class, 'index'])   ->name('index');

        // ── Add a new transaction ────────────────────────────────────
        // POST /api/expenses
        // Body: { type, amount, category, notes, transaction_date }
        Route::post('/',           [ExpenseController::class, 'store'])   ->name('store');

        // ── Available categories ─────────────────────────────────────
        // GET /api/expenses/categories
        // Returns { expense: [...], income: [...] }
        Route::get('/categories',  [ExpenseController::class, 'categories'])->name('categories');

        // ── Summary / balance ────────────────────────────────────────
        // GET /api/expenses/summary?period=month|year|all
        Route::get('/summary',     [ExpenseController::class, 'summary']) ->name('summary');

        // ── Spending limits ──────────────────────────────────────────
        // GET    /api/expenses/limits
        // POST   /api/expenses/limits          { category|null, amount }
        // PUT    /api/expenses/limits/{id}
        // DELETE /api/expenses/limits/{id}
        Route::get('/limits',          [ExpensePlanController::class, 'indexLimits'])->name('limits.index');
        Route::post('/limits',         [ExpensePlanController::class, 'storeLimit'])->name('limits.store');
        Route::put('/limits/{id}',     [ExpensePlanController::class, 'updateLimit'])->name('limits.update');
        Route::delete('/limits/{id}',  [ExpensePlanController::class, 'destroyLimit'])->name('limits.destroy');

        // ── Saving goals ─────────────────────────────────────────────
        // GET    /api/expenses/goals
        // POST   /api/expenses/goals           { name, target_amount, saved_amount?, target_date? }
        // PUT    /api/expenses/goals/{id}
        // POST   /api/expenses/goals/{id}/add  { amount }
        // DELETE /api/expenses/goals/{id}
        Route::get('/goals',           [ExpensePlanController::class, 'indexGoals'])->name('goals.index');
        Route::post('/goals',          [ExpensePlanController::class, 'storeGoal'])->name('goals.store');
        Route::put('/goals/{id}',      [ExpensePlanController::class, 'updateGoal'])->name('goals.update');
        Route::post('/goals/{id}/add', [ExpensePlanController::class, 'addToGoal'])->name('goals.add');
        Route::delete('/goals/{id}',   [ExpensePlanController::class, 'destroyGoal'])->name('goals.destroy');

        // ── Single transaction ───────────────────────────────────────
        // GET    /api/expenses/{id}
        // PUT    /api/expenses/{id}
        // DELETE /api/expenses/{id}
        Route::get('/{id}',        [ExpenseController::class, 'show'])    ->name('show');
        Route::put('/{id}',        [ExpenseController::class, 'update'])  ->name('update');
        Route::delete('/{id}',     [ExpenseController::class, 'destroy']) ->name('destroy');
    });
