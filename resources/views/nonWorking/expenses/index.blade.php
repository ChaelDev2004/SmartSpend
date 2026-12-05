@extends($layout ?? 'layouts.nonworking')

@section('title', 'Expenses')
@section('page-title', 'Expenses')
@section('heading', 'Expenses')
@section('subheading', 'Income, spending, limits, and money achievements')
@section('subtitle', 'Track income, spending, limits, and unlock money achievements.')

@php
    $expenseRoute = $expenseRoute ?? 'nonWorking.expenses';
    $icons = [
        'Food' => 'fa-utensils',
        'Transportation' => 'fa-bus',
        'Bills' => 'fa-file-invoice-dollar',
        'Entertainment' => 'fa-film',
        'Travelling' => 'fa-plane',
        'Health' => 'fa-heart-pulse',
        'Education' => 'fa-graduation-cap',
        'Shopping' => 'fa-shopping-bag',
        'Savings' => 'fa-piggy-bank',
        'Salary' => 'fa-briefcase',
        'Allowance' => 'fa-hand-holding-dollar',
        'Freelance' => 'fa-laptop',
        'Business' => 'fa-store',
        'Gift' => 'fa-gift',
        'Others' => 'fa-tag',
    ];
    $hasIncome = $hasIncome ?? false;
    $blockNewExpense = ! $hasIncome && ! $editing;
    $defaultType = $hasIncome ? 'expense' : 'income';
    $formType = old('type', optional($editing)->type ?? $defaultType);
    if ($blockNewExpense && $formType === 'expense') {
        $formType = 'income';
    }
    $formCategory = old('category', optional($editing)->category ?? ($formType === 'income' ? 'Salary' : 'Food'));
    $existingDate = optional($editing)->transaction_date;
    $formDate = old('transaction_date', $existingDate ? $existingDate->format('Y-m-d') : now()->format('Y-m-d'));
    $filters = array_filter([
        'period' => $period,
        'tx_type' => $type,
        'category' => $category,
        'search' => $search,
    ]);
    $filters['tab'] = $tab;
    $money = fn ($amount) => '₱'.number_format((float) $amount, 2);
    $maxCategory = max(1, (float) $byCategory->max('total'));
    $periodLabel = match ($period) {
        'year' => now()->format('Y'),
        'all' => 'All time',
        default => now()->format('F Y'),
    };
@endphp

@section('content')
<div class="spend">
    <section class="spend-hero">
        <div class="spend-hero-card">
            <p class="spend-kicker">{{ $periodLabel }}</p>
            @include('nonWorking.expenses.partials.balance-card')
        </div>
        <div class="spend-hero-side">
            <div class="spend-hero-metric">
                <span class="spend-hero-ico"><i class="fas fa-plus" aria-hidden="true"></i></span>
                <div>
                    <p>Income</p>
                    <strong>{{ $money($totalIncome) }}</strong>
                </div>
            </div>
            <div class="spend-hero-metric">
                <span class="spend-hero-ico is-out"><i class="fas fa-minus" aria-hidden="true"></i></span>
                <div>
                    <p>Expenses</p>
                    <strong>{{ $money($totalExpenses) }}</strong>
                </div>
            </div>
        </div>
        <div class="spend-periods" role="group" aria-label="Time period">
            @foreach (['month' => 'This month', 'year' => 'This year', 'all' => 'All time'] as $key => $label)
                <a href="{{ route($expenseRoute.'.index', array_merge($filters, ['period' => $key])) }}"
                   class="{{ $period === $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    </section>

    @if (session('success'))
        <div class="spend-flash spend-flash-ok" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="spend-flash spend-flash-err" role="alert">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <nav class="spend-tabs" aria-label="Expense tracker">
        <a href="{{ route($expenseRoute.'.index', array_merge($filters, ['tab' => 'transactions'])) }}"
           class="{{ $tab === 'transactions' ? 'is-active' : '' }}"
           @if ($tab === 'transactions') aria-current="page" @endif>
            <i class="fas fa-receipt" aria-hidden="true"></i> Transactions
        </a>
        <a href="{{ route($expenseRoute.'.index', array_merge($filters, ['tab' => 'limits'])) }}"
           class="{{ $tab === 'limits' ? 'is-active' : '' }}"
           @if ($tab === 'limits') aria-current="page" @endif>
            <i class="fas fa-gauge-high" aria-hidden="true"></i> Limits
            @if ($spendingLimits->isNotEmpty())
                <span>{{ $spendingLimits->count() }}</span>
            @endif
        </a>
        <a href="{{ route($expenseRoute.'.index', array_merge($filters, ['tab' => 'goals'])) }}"
           class="{{ $tab === 'goals' ? 'is-active' : '' }}"
           @if ($tab === 'goals') aria-current="page" @endif>
            <i class="fas fa-trophy" aria-hidden="true"></i> Achievements
            @if ($savingGoals->isNotEmpty())
                <span>{{ $savingGoals->filter(fn ($g) => $g->isAchieved())->count() }}/{{ $savingGoals->count() }}</span>
            @endif
        </a>
    </nav>

    @if ($tab === 'transactions')
    <div class="spend-grid">
        <div class="spend-side">
        <section class="spend-card spend-entry">
            <h3>{{ $editing ? 'Edit transaction' : 'Add transaction' }}</h3>
            @if ($blockNewExpense)
                <div class="spend-flash spend-flash-err" role="status" style="margin-bottom:.85rem;">
                    Add income first before you can record expenses.
                </div>
            @elseif (! $hasIncome)
                <p class="spend-note" style="margin-top:0;">Add income to unlock new expense entries.</p>
            @endif
            <form method="POST"
                  id="spendEntryForm"
                  action="{{ $editing ? route($expenseRoute.'.update', $editing) : route($expenseRoute.'.store') }}"
                  data-has-income="{{ $hasIncome ? '1' : '0' }}">
                @csrf
                @if ($editing)
                    @method('PUT')
                @endif
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="hidden" name="tab" value="transactions">

                <fieldset class="spend-types">
                    <legend class="visually-hidden">Transaction type</legend>
                    <label class="{{ $formType === 'expense' ? 'is-active' : '' }} {{ $blockNewExpense ? 'is-disabled' : '' }}"
                           title="{{ $blockNewExpense ? 'Add income first' : '' }}">
                        <input type="radio" name="type" value="expense"
                               {{ $formType === 'expense' ? 'checked' : '' }}
                               {{ $blockNewExpense ? 'disabled' : '' }}>
                        <i class="fas fa-minus" aria-hidden="true"></i> Expense
                    </label>
                    <label class="{{ $formType === 'income' ? 'is-active is-in' : '' }}">
                        <input type="radio" name="type" value="income" {{ $formType === 'income' ? 'checked' : '' }}>
                        <i class="fas fa-plus" aria-hidden="true"></i> Income
                    </label>
                </fieldset>
                @error('type') <p class="spend-error">{{ $message }}</p> @enderror
                @if ($blockNewExpense)
                    {{-- Ensure type submits as income when expense radio is disabled --}}
                    <input type="hidden" name="type" value="income">
                @endif

                <label class="spend-field">
                    <span>Amount</span>
                    <div class="spend-amount-input">
                        <span aria-hidden="true">₱</span>
                        <input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" required
                               value="{{ old('amount', optional($editing)->amount) }}" inputmode="decimal"
                               placeholder="0.00" data-money-input>
                    </div>
                </label>
                @error('amount') <p class="spend-error">{{ $message }}</p> @enderror

                <label class="spend-field">
                    <span>Category</span>
                    <select name="category" id="spend-category" required>
                        @foreach (($formType === 'income' ? $incomeCategories : $expenseCategories) as $name)
                            <option value="{{ $name }}" {{ $formCategory === $name ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                @error('category') <p class="spend-error">{{ $message }}</p> @enderror

                <label class="spend-field">
                    <span>Date</span>
                    <input type="date" name="transaction_date" required value="{{ $formDate }}"
                           min="2000-01-01" max="{{ now()->format('Y-m-d') }}">
                </label>
                @error('transaction_date') <p class="spend-error">{{ $message }}</p> @enderror

                <label class="spend-field">
                    <span>Notes</span>
                    <textarea name="notes" maxlength="500" rows="3" placeholder="What was this for?">{{ old('notes', optional($editing)->notes) }}</textarea>
                </label>
                @error('notes') <p class="spend-error">{{ $message }}</p> @enderror

                <div class="spend-actions">
                    <button type="submit" class="spend-btn" id="spendEntrySubmit">
                        <i class="fas fa-{{ $editing ? 'save' : 'plus' }}" aria-hidden="true"></i>
                        {{ $editing ? 'Save changes' : 'Add transaction' }}
                    </button>
                    @if ($editing)
                        <a class="spend-btn spend-btn-ghost" href="{{ route($expenseRoute.'.index', $filters) }}">Cancel</a>
                    @endif
                </div>
            </form>
        </section>

        @if ($byCategory->isNotEmpty())
            <section class="spend-card">
                <h3><i class="fas fa-chart-bar" aria-hidden="true"></i> By category</h3>
                <ul class="spend-bars">
                    @foreach ($byCategory as $row)
                        <li>
                            <span class="spend-item-ico is-out"><i class="fas {{ $icons[$row->category] ?? 'fa-tag' }}" aria-hidden="true"></i></span>
                            <div>
                                <div class="spend-bar-label">
                                    <strong>{{ $row->category }}</strong>
                                    <span>{{ $money($row->total) }}</span>
                                </div>
                                <div class="spend-bar" role="img" aria-label="{{ $row->category }} {{ $money($row->total) }}">
                                    <span style="width: {{ max(6, round(((float) $row->total / $maxCategory) * 100)) }}%"></span>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        </div>

        <section class="spend-card spend-ledger">
            <div class="spend-list-head">
                <h3>Transactions <span>{{ $transactions->total() }}</span></h3>
                <form method="GET" action="{{ route($expenseRoute.'.index') }}" class="spend-filters" id="spendFilterForm">
                    <input type="hidden" name="period" value="{{ $period }}">
                    <input type="hidden" name="tab" value="transactions">
                    <label>
                        <span class="visually-hidden">Type</span>
                        <select name="tx_type" onchange="this.form.submit()">
                            <option value="">All types</option>
                            <option value="expense" {{ $type === 'expense' ? 'selected' : '' }}>Expenses</option>
                            <option value="income" {{ $type === 'income' ? 'selected' : '' }}>Income</option>
                        </select>
                    </label>
                    <label>
                        <span class="visually-hidden">Search</span>
                        <input type="search" name="search" value="{{ $search }}" placeholder="Search notes or category">
                    </label>
                    <button type="submit" class="spend-btn spend-btn-ghost" aria-label="Search transactions">
                        <i class="fas fa-search" aria-hidden="true"></i>
                    </button>
                </form>
            </div>

            @if ($transactions->count())
                <ul class="spend-list">
                    @foreach ($transactions as $item)
                        <li>
                            <span class="spend-item-ico {{ $item->type === 'income' ? 'is-in' : 'is-out' }}">
                                <i class="fas {{ $icons[$item->category] ?? 'fa-tag' }}" aria-hidden="true"></i>
                            </span>
                            <div class="spend-item-copy">
                                <strong>{{ $item->category }}</strong>
                                <p>
                                    {{ $item->transaction_date->format('M j, Y') }}
                                    @if ($item->notes)
                                        · {{ $item->notes }}
                                    @endif
                                </p>
                            </div>
                            <span class="spend-amount {{ $item->type === 'income' ? 'is-in' : 'is-out' }}">
                                {{ $item->type === 'income' ? '+' : '−' }}{{ $money($item->amount) }}
                            </span>
                            <div class="spend-item-actions">
                                <a href="{{ route($expenseRoute.'.index', array_merge($filters, ['edit' => $item->id])) }}" aria-label="Edit {{ $item->category }}">
                                    <i class="fas fa-pen" aria-hidden="true"></i>
                                </a>
                                <form method="POST" action="{{ route($expenseRoute.'.destroy', $item) }}" onsubmit="return confirm('Remove this transaction?');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="period" value="{{ $period }}">
                                    <button type="submit" aria-label="Remove {{ $item->category }}">
                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="spend-pages">{{ $transactions->links() }}</div>
            @else
                <div class="spend-empty">
                    <i class="fas fa-wallet" aria-hidden="true"></i>
                    <h4>No transactions yet</h4>
                    <p>Add an expense or income to start tracking this period.</p>
                </div>
            @endif
        </section>
    </div>
    @else
        @include('nonWorking.expenses.partials.plans', ['panel' => $tab])
    @endif
</div>

@if (session('achievement'))
    @php $achievement = session('achievement'); @endphp
    <div class="spend-achieve-modal" id="achievementModal" role="dialog" aria-modal="true" aria-labelledby="achievementTitle">
        <div class="spend-achieve-dialog">
            <div class="spend-achieve-burst" aria-hidden="true"></div>
            <div class="spend-achieve-icon"><i class="fas fa-trophy"></i></div>
            <p class="spend-kicker" style="margin-bottom:.4rem;">Achievement unlocked</p>
            <h3 id="achievementTitle">{{ $achievement['title'] ?? 'Congrats!' }}</h3>
            <p>{{ $achievement['message'] ?? 'You hit your money goal.' }}</p>
            <div class="spend-achieve-prize">
                <strong>{{ $achievement['amount'] ?? '' }}</strong>
                <span>{{ $achievement['name'] ?? 'Goal' }}</span>
            </div>
            <button type="button" class="spend-btn" id="achievementCloseBtn">
                <i class="fas fa-thumbs-up" aria-hidden="true"></i> Awesome!
            </button>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const entryForm = document.getElementById('spendEntryForm');
        const categories = {
            expense: @json($expenseCategories),
            income: @json($incomeCategories)
        };
        const select = document.getElementById('spend-category');
        const radios = entryForm
            ? entryForm.querySelectorAll('input[name="type"][type="radio"]')
            : [];
        let preferredCategory = @json($formCategory);
        const hasIncome = entryForm ? entryForm.dataset.hasIncome === '1' : true;

        function fill(type) {
            if (!select) return;
            if (!hasIncome && type === 'expense' && !@json((bool) $editing)) {
                type = 'income';
            }
            const list = categories[type] || categories.expense;
            select.innerHTML = '';
            list.forEach(function (name) {
                const option = document.createElement('option');
                option.value = name;
                option.textContent = name;
                if (name === preferredCategory) option.selected = true;
                select.appendChild(option);
            });
            if (!list.includes(preferredCategory) && select.options.length) {
                select.options[0].selected = true;
                preferredCategory = select.options[0].value;
            }
            if (entryForm) {
                entryForm.querySelectorAll('.spend-types label').forEach(function (label) {
                    const input = label.querySelector('input[type="radio"]');
                    label.classList.toggle('is-active', !!(input && input.checked));
                    label.classList.toggle('is-in', !!(input && input.checked && input.value === 'income'));
                });
            }
        }

        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                // Reset preferred category when switching expense/income so validation matches type.
                preferredCategory = (categories[radio.value] || [])[0] || '';
                fill(radio.value);
            });
        });

        const checked = entryForm
            ? entryForm.querySelector('input[name="type"][type="radio"]:checked')
            : null;
        fill(checked ? checked.value : (hasIncome ? 'expense' : 'income'));

        function sanitizeMoney(value) {
            var cleaned = String(value || '').replace(/[^\d.]/g, '');
            var parts = cleaned.split('.');
            if (parts.length > 2) {
                cleaned = parts[0] + '.' + parts.slice(1).join('');
            }
            parts = cleaned.split('.');
            if (parts[1] !== undefined) {
                cleaned = parts[0] + '.' + parts[1].slice(0, 2);
            }
            return cleaned;
        }

        document.querySelectorAll('[data-money-input], input[name="amount"], input[name="target_amount"], input[name="saved_amount"]').forEach(function (input) {
            input.setAttribute('inputmode', 'decimal');
            input.addEventListener('keydown', function (event) {
                if (event.ctrlKey || event.metaKey || event.altKey) return;
                var key = event.key;
                if (key.length === 1 && !/[0-9.]/.test(key)) {
                    event.preventDefault();
                }
            });
            input.addEventListener('input', function () {
                var next = sanitizeMoney(input.value);
                if (input.value !== next) input.value = next;
            });
            input.addEventListener('paste', function (event) {
                event.preventDefault();
                var text = (event.clipboardData || window.clipboardData).getData('text');
                input.value = sanitizeMoney(text);
            });
        });

        document.querySelectorAll('.spend-preset').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById('achievementTarget');
                if (!target) return;
                target.value = btn.getAttribute('data-target') || '';
                target.focus();
            });
        });

        var modal = document.getElementById('achievementModal');
        if (modal) {
            var closeBtn = document.getElementById('achievementCloseBtn');
            var closeModal = function () { modal.classList.add('is-hidden'); };
            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeModal();
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeModal();
            });
        }
    })();
</script>
@endpush

@push('styles')
<style>
    .spend {
        --spend-ink: var(--ink, #12332c);
        --spend-muted: var(--muted, #3d524c);
        --spend-surface: var(--surface, #fff);
        --spend-surface-2: var(--surface-2, #e7f5f1);
        --spend-line: var(--line, rgba(14,124,107,.14));
        --spend-accent: var(--accent, #0e7c6b);
        --spend-accent-2: var(--accent-2, #0b5c4e);
        --spend-accent-soft: var(--accent-soft, #e7f5f1);
        display: grid;
        gap: 1rem;
        color: var(--spend-ink);
        max-width: 1180px;
        margin: 0 auto;
        font-family: 'Manrope', system-ui, sans-serif;
    }
    .spend-flash {
        border-radius: 14px;
        padding: 12px 14px;
        font-size: .88rem;
        font-weight: 700;
    }
    .spend-flash-ok {
        background: rgba(16,185,129,.12);
        color: #047857;
        border: 1px solid rgba(16,185,129,.25);
    }
    .spend-flash-err {
        background: rgba(154,52,18,.12);
        color: #9a3412;
        border: 1px solid rgba(154,52,18,.2);
    }
    [data-theme="dark"] .spend-flash-ok { color: #6ee7b7; }
    [data-theme="dark"] .spend-flash-err { color: #fdba74; }
    .spend-tabs { display: flex; gap: .35rem; background: var(--spend-surface); border: 1px solid var(--spend-line); border-radius: 16px; padding: .35rem; }
    .spend-tabs a { flex: 1; display: flex; align-items: center; justify-content: center; gap: .45rem; text-decoration: none; font-weight: 700; color: var(--spend-ink); border-radius: 12px; padding: .72rem .7rem; }
    .spend-tabs a i { color: var(--spend-accent-2); }
    .spend-tabs a span { background: var(--spend-accent-soft); color: var(--spend-accent-2); border-radius: 999px; font-size: .75rem; min-width: 1.3rem; text-align: center; padding: .05rem .4rem; }
    .spend-tabs a.is-active { background: #0b1714; color: #f4fbf8; }
    .spend-tabs a.is-active i { color: #8ee0cc; }
    .spend-tabs a.is-active span { background: rgba(142,224,204,.18); color: #d7efe7; }
    [data-theme="dark"] .spend-tabs a.is-active { background: var(--spend-accent); color: #fff; }
    [data-theme="dark"] .spend-tabs a.is-active i { color: #fff; }
    .spend-plans.is-single { grid-template-columns: minmax(0, 720px); }
    .spend-hero {
        background: #0b1714;
        color: #f4fbf8;
        border-radius: 18px;
        padding: 1.25rem 1.35rem 1rem;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: .85rem 1.5rem;
        align-items: end;
    }
    .spend-kicker { margin: 0 0 .35rem; font-size: .75rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #8ee0cc; }
    .spend-hero-card { min-width: 0; }
    .spend-balance { min-width: 0; }
    .spend-balance-label { margin: 0; font-size: .78rem; font-weight: 700; color: #d7efe7; }
    .spend-balance-amount { margin: .15rem 0 0; font-size: clamp(1.8rem, 4vw, 2.4rem); font-weight: 800; color: #fff; font-variant-numeric: tabular-nums; line-height: 1.1; }
    .spend-balance-amount.is-down { color: #ffd0c2; }
    .spend-balance-sub { margin: .35rem 0 0; font-size: .72rem; font-weight: 600; color: #c5e4da; line-height: 1.35; }
    .spend-hero-side { display: flex; gap: 1.1rem; align-self: center; }
    .spend-hero-metric { display: flex; align-items: center; gap: .65rem; }
    .spend-hero-metric p { margin: 0; color: #d7efe7; font-size: .78rem; font-weight: 700; }
    .spend-hero-metric strong { display: block; color: #fff; font-size: 1.05rem; font-variant-numeric: tabular-nums; }
    .spend-hero-ico { width: 36px; height: 36px; border-radius: 11px; display: grid; place-items: center; background: rgba(142,224,204,.16); color: #8ee0cc; }
    .spend-hero-ico.is-out { background: rgba(255,208,194,.16); color: #ffd0c2; }
    .spend-periods { grid-column: 1 / -1; display: flex; gap: .35rem; flex-wrap: wrap; }
    .spend-periods a { color: #d7efe7; text-decoration: none; font-weight: 700; font-size: .82rem; padding: .38rem .75rem; border-radius: 999px; background: rgba(255,255,255,.08); }
    .spend-periods a.is-active { background: #e7f5f1; color: #0b1714; }
    .spend-grid { display: grid; grid-template-columns: minmax(260px, 320px) minmax(0, 1fr); gap: 1rem; align-items: start; }
    .spend-side { display: grid; gap: 1rem; position: sticky; top: 84px; }
    .spend-card { background: var(--spend-surface); border: 1px solid var(--spend-line); border-radius: 18px; padding: 1rem 1.05rem 1.05rem; box-shadow: 0 8px 22px rgba(15,23,42,.04); }
    .spend h3, .spend h4 { margin: 0; color: var(--spend-ink); font-size: 1.02rem; font-family: 'Fraunces', serif; }
    .spend h3 { display: flex; align-items: center; gap: .45rem; }
    .spend h3 i, .spend h3 span { color: var(--spend-accent); }
    .spend h3 span { font-size: .78rem; background: var(--spend-accent-soft); color: var(--spend-accent-2); border-radius: 999px; padding: .1rem .45rem; font-family: 'Manrope', system-ui, sans-serif; }
    .spend-list-head, .spend-actions, .spend-bar-label { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; }
    .spend-entry form, .spend-field { display: grid; gap: .4rem; }
    .spend-entry form { margin-top: .85rem; }
    .spend-field span { font-size: .78rem; font-weight: 700; color: var(--spend-ink); }
    .spend-field input, .spend-field select, .spend-field textarea, .spend-filters select, .spend-filters input, .spend-add input {
        width: 100%; border: 1.5px solid var(--spend-line); border-radius: 12px; padding: .62rem .75rem; color: var(--spend-ink); background: var(--spend-surface);
    }
    .spend-field input:focus, .spend-field select:focus, .spend-field textarea:focus, .spend-filters select:focus, .spend-filters input:focus, .spend-add input:focus {
        outline: 2px solid color-mix(in srgb, var(--spend-accent) 35%, transparent); border-color: var(--spend-accent);
    }
    .spend-amount-input { display: flex; align-items: center; border: 1.5px solid var(--spend-line); border-radius: 12px; background: var(--spend-surface); }
    .spend-amount-input span { padding-left: .75rem; font-weight: 800; color: var(--spend-accent-2); }
    .spend-amount-input input { border: 0; outline: none; background: transparent; }
    .spend-amount-input:focus-within { outline: 2px solid color-mix(in srgb, var(--spend-accent) 35%, transparent); border-color: var(--spend-accent); }
    .spend-types { display: grid; grid-template-columns: 1fr 1fr; gap: .45rem; border: 0; margin: 0; padding: 0; }
    .spend-types label { position: relative; display: flex; align-items: center; justify-content: center; gap: .4rem; border: 1.5px solid var(--spend-line); border-radius: 12px; padding: .62rem; font-weight: 700; color: var(--spend-ink); background: var(--spend-surface); cursor: pointer; }
    .spend-types label.is-active { background: #3f241c; color: #fff5ee; border-color: #3f241c; }
    .spend-types label.is-active.is-in { background: #0b1714; color: #f4fbf8; border-color: #0b1714; }
    [data-theme="dark"] .spend-types label.is-active { background: #9a3412; border-color: #9a3412; }
    [data-theme="dark"] .spend-types label.is-active.is-in { background: var(--spend-accent); border-color: var(--spend-accent); }
    .spend-types input {
        position: absolute; inset: 0; width: 100%; height: 100%;
        margin: 0; opacity: 0; cursor: pointer; z-index: 1;
    }
    .spend-types label.is-disabled {
        opacity: .45; cursor: not-allowed; filter: grayscale(.35);
    }
    .spend-types label.is-disabled input { cursor: not-allowed; }
    .spend-btn { border: 0; background: var(--spend-accent); color: #f4fbf8; border-radius: 12px; padding: .68rem .95rem; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; gap: .4rem; text-decoration: none; cursor: pointer; }
    .spend-btn:hover { filter: brightness(1.05); color: #fff; }
    .spend-btn-ghost { background: var(--spend-accent-soft); color: var(--spend-accent-2); }
    .spend-error { color: #9a3412; font-size: .8rem; font-weight: 700; margin: 0; }
    .spend-filters { display: flex; gap: .45rem; align-items: center; }
    .spend-filters label { margin: 0; }
    .spend-filters input { min-width: 160px; }
    .spend-filters .spend-btn { width: 42px; height: 42px; padding: 0; }
    .spend-list { list-style: none; margin: .35rem 0 0; padding: 0; }
    .spend-list li { display: flex; align-items: center; gap: .75rem; padding: .8rem .15rem; border-bottom: 1px solid var(--spend-line); }
    .spend-list li:last-child { border-bottom: 0; }
    .spend-item-copy { min-width: 0; flex: 1; }
    .spend-item-copy strong { color: var(--spend-ink); }
    .spend-item-copy p, .spend-empty p, .spend-note { margin: .12rem 0 0; color: var(--spend-muted); font-size: .84rem; }
    .spend-item-copy p { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .spend-amount { font-weight: 800; white-space: nowrap; font-variant-numeric: tabular-nums; color: var(--spend-ink); }
    .spend-amount.is-in { color: var(--spend-accent-2); }
    .spend-amount.is-out { color: #9a3412; }
    .spend-item-ico { width: 40px; height: 40px; border-radius: 12px; display: grid; place-items: center; background: var(--spend-accent-soft); color: var(--spend-accent-2); flex-shrink: 0; }
    .spend-item-ico.is-out { background: rgba(154,52,18,.12); color: #9a3412; }
    .spend-item-ico i, .spend-hero-ico i, .spend-types i { color: inherit; }
    .spend-item-actions { display: flex; gap: .25rem; }
    .spend-item-actions a, .spend-item-actions button, .spend-icon-btn { width: 34px; height: 34px; border-radius: 10px; border: 0; background: var(--spend-accent-soft); color: var(--spend-accent-2); display: grid; place-items: center; cursor: pointer; text-decoration: none; }
    .spend-empty { text-align: center; padding: 2.4rem 1rem 1.4rem; }
    .spend-empty h4 { color: var(--spend-ink); }
    .spend-empty i { font-size: 1.4rem; color: var(--spend-accent-2); background: var(--spend-accent-soft); width: 58px; height: 58px; border-radius: 16px; display: grid; place-items: center; margin: 0 auto .75rem; }
    .spend-bars { list-style: none; margin: .85rem 0 0; padding: 0; display: grid; gap: .65rem; }
    .spend-bars li { display: flex; align-items: center; gap: .7rem; }
    .spend-bars li > div { flex: 1; min-width: 0; }
    .spend-bar { height: 8px; background: var(--spend-accent-soft); border-radius: 999px; overflow: hidden; margin-top: .35rem; }
    .spend-bar span { display: block; height: 100%; background: var(--spend-accent); border-radius: inherit; }
    .spend-bar.is-warn span { background: #a16207; }
    .spend-bar.is-over span { background: #9a3412; }
    .spend-bar.is-done span { background: var(--spend-accent-2); }
    .spend-plans { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .spend-plans h3 i { color: var(--spend-accent); }
    .spend-plan-form { display: grid; gap: .7rem; margin-top: .75rem; }
    .spend-plan-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .7rem; }
    .spend-plan-grid .is-wide { grid-column: 1 / -1; }
    .spend-disclosure { margin-top: .85rem; }
    .spend-disclosure summary { cursor: pointer; list-style: none; display: inline-flex; align-items: center; gap: .4rem; font-weight: 700; color: var(--spend-accent-2); background: var(--spend-accent-soft); border-radius: 12px; padding: .5rem .8rem; }
    .spend-disclosure summary::-webkit-details-marker { display: none; }
    .spend-goal { align-items: flex-start; }
    .spend-add { display: flex; gap: .45rem; margin-top: .5rem; }
    .spend-add input { min-width: 0; flex: 1; }
    .spend-achieve-list { list-style: none; margin: .9rem 0 0; padding: 0; display: grid; gap: .85rem; }
    .spend-achieve {
        display: flex; align-items: flex-start; gap: .75rem;
        padding: 1rem; border: 1px solid var(--spend-line); border-radius: 18px;
        background: var(--spend-surface);
    }
    .spend-achieve.is-unlocked {
        border-color: rgba(16,185,129,.28);
        background: linear-gradient(135deg, rgba(16,185,129,.1), rgba(245,158,11,.08));
    }
    .spend-achieve-badge {
        width: 46px; height: 46px; border-radius: 14px; flex-shrink: 0;
        display: grid; place-items: center; font-size: 1.1rem;
        background: var(--spend-accent-soft); color: var(--spend-accent-2);
    }
    .spend-achieve.is-unlocked .spend-achieve-badge {
        background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff;
        box-shadow: 0 8px 18px rgba(217,119,6,.28);
    }
    .spend-achieve-body { flex: 1; min-width: 0; }
    .spend-achieve-top { display: flex; justify-content: space-between; gap: .75rem; align-items: flex-start; }
    .spend-achieve-top strong { display: block; color: var(--spend-ink); font-size: .98rem; }
    .spend-achieve-tier { display: inline-block; margin-top: .2rem; font-size: .72rem; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; color: var(--spend-accent-2); }
    .spend-fill-stats {
        display: grid; grid-template-columns: 1fr auto 1fr; gap: .55rem; align-items: end;
        margin: .85rem 0 .55rem; text-align: center;
    }
    .spend-fill-label {
        display: block; font-size: .68rem; font-weight: 800; letter-spacing: .05em;
        text-transform: uppercase; color: var(--spend-muted); margin-bottom: .15rem;
    }
    .spend-fill-stats strong {
        display: block; font-size: 1.05rem; font-weight: 800; color: var(--spend-ink);
        font-variant-numeric: tabular-nums;
    }
    .spend-fill-of {
        padding-bottom: .15rem; font-size: .78rem; font-weight: 800;
        color: var(--spend-muted); text-transform: uppercase; letter-spacing: .04em;
    }
    .spend-progress { margin: .35rem 0 .55rem; }
    .spend-progress-head {
        display: flex; align-items: center; justify-content: space-between;
        gap: .5rem; margin-bottom: .4rem;
        font-size: .78rem; font-weight: 800; color: var(--spend-muted);
        text-transform: uppercase; letter-spacing: .04em;
    }
    .spend-progress-head strong { color: var(--spend-ink); font-size: .9rem; letter-spacing: 0; text-transform: none; }
    .spend-progress-track {
        height: 14px; border-radius: 999px; overflow: hidden;
        background: rgba(15,23,42,.08); border: 1px solid var(--spend-line);
    }
    [data-theme="dark"] .spend-progress-track { background: rgba(148,163,184,.16); }
    .spend-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #0e7c6b, #14a38b 55%, #10b981);
        border-radius: inherit;
        transition: width .4s ease;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,.12);
    }
    .spend-progress-track.is-done .spend-progress-fill {
        background: linear-gradient(90deg, #059669, #34d399);
    }
    .spend-progress-scale {
        display: flex; justify-content: space-between; gap: .5rem;
        margin-top: .3rem; font-size: .72rem; font-weight: 700; color: var(--spend-muted);
    }
    .spend-fill-caption { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .55rem; }
    .spend-achieve-pill {
        display: inline-flex; align-items: center; gap: .35rem;
        padding: .32rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 800;
        background: var(--spend-accent-soft); color: var(--spend-accent-2);
    }
    .spend-achieve-pill.is-win { background: rgba(16,185,129,.14); color: #047857; }
    .spend-achieve-pill.is-need { background: rgba(245,158,11,.14); color: #b45309; }
    .spend-achieve-pill.is-mute { background: transparent; border: 1px solid var(--spend-line); color: var(--spend-muted); }
    .spend-preset-row { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .35rem; }
    .spend-preset {
        border: 1px solid var(--spend-line); background: var(--spend-surface); color: var(--spend-ink);
        border-radius: 999px; padding: .35rem .7rem; font: inherit; font-size: .78rem; font-weight: 800; cursor: pointer;
    }
    .spend-preset:hover { border-color: var(--spend-accent); color: var(--spend-accent-2); }
    .spend-achieve-modal {
        position: fixed; inset: 0; z-index: 12000; display: grid; place-items: center;
        padding: 20px; background: rgba(15,23,42,.55); backdrop-filter: blur(4px);
        animation: spendAchieveIn .25s ease both;
    }
    .spend-achieve-modal.is-hidden { display: none; }
    .spend-achieve-dialog {
        position: relative; width: min(420px, 100%); overflow: hidden;
        background: var(--spend-surface); border: 1px solid var(--spend-line); border-radius: 22px;
        box-shadow: 0 24px 60px rgba(15,23,42,.28); padding: 28px 22px 22px; text-align: center;
    }
    .spend-achieve-burst {
        position: absolute; inset: -40% -20% auto; height: 180px;
        background: radial-gradient(circle at 50% 80%, rgba(245,158,11,.35), transparent 65%);
        pointer-events: none;
    }
    .spend-achieve-icon {
        width: 68px; height: 68px; margin: 0 auto 12px; border-radius: 20px;
        display: grid; place-items: center; font-size: 1.6rem; color: #fff;
        background: linear-gradient(135deg, #f59e0b, #d97706);
        box-shadow: 0 12px 28px rgba(217,119,6,.35);
        animation: spendAchievePop .45s cubic-bezier(.2,1.4,.4,1) both;
    }
    .spend-achieve-dialog h3 {
        margin: 0 0 8px; font-family: Fraunces, Georgia, serif; font-size: 1.55rem; color: var(--spend-ink);
    }
    .spend-achieve-dialog > p { margin: 0 0 14px; color: var(--spend-muted); line-height: 1.5; }
    .spend-achieve-prize {
        margin: 0 auto 16px; padding: 12px 14px; border-radius: 14px;
        background: var(--spend-accent-soft); max-width: 280px;
    }
    .spend-achieve-prize strong { display: block; font-size: 1.35rem; color: var(--spend-accent-2); }
    .spend-achieve-prize span { font-size: .85rem; font-weight: 700; color: var(--spend-ink); }
    @keyframes spendAchieveIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes spendAchievePop { from { transform: scale(.6); opacity: 0; } to { transform: scale(1); opacity: 1; } }
    .spend-pages { margin-top: .8rem; }
    .spend-pages .pagination { margin: 0; }
    .spend-pages .page-link { color: var(--spend-accent-2); }
    .spend-pages .page-item.active .page-link { background: var(--spend-accent); border-color: var(--spend-accent); color: #f4fbf8; }
    .visually-hidden { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); border: 0; }
    @media (max-width: 980px) {
        .spend-hero, .spend-grid, .spend-plans, .spend-plans.is-single, .spend-plan-grid { grid-template-columns: 1fr; }
        .spend-tabs { flex-direction: column; }
        .spend-side { position: static; }
        .spend-hero-side { justify-content: space-between; }
        .spend-filters { width: 100%; }
        .spend-filters input { min-width: 0; flex: 1; }
    }
</style>
@endpush
