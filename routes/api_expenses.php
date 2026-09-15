<?php

use App\Http\Controllers\ExpenseController;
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

        // ── Single transaction ───────────────────────────────────────
        // GET    /api/expenses/{id}
        // PUT    /api/expenses/{id}
        // DELETE /api/expenses/{id}
        Route::get('/{id}',        [ExpenseController::class, 'show'])    ->name('show');
        Route::put('/{id}',        [ExpenseController::class, 'update'])  ->name('update');
        Route::delete('/{id}',     [ExpenseController::class, 'destroy']) ->name('destroy');
    });
