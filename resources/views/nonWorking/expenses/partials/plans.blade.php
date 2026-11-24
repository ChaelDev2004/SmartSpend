@php
    $expenseRoute = $expenseRoute ?? 'nonWorking.expenses';
    $spentFor = function ($limit) use ($monthSpent, $monthSpentByCategory) {
        if ($limit->isOverall()) {
            return (float) $monthSpent;
        }

        return (float) ($monthSpentByCategory[$limit->category] ?? 0);
    };
@endphp

<div class="spend-plans is-single">
    @if ($panel === 'limits')
    <section class="spend-card">
        <h3><i class="fas fa-gauge-high" aria-hidden="true"></i> Spending limits</h3>
        <p class="spend-note">Monthly caps. The bars use this month's spending.</p>

        @if ($spendingLimits->isEmpty())
            <p class="spend-note">No limit set yet.</p>
        @else
            <ul class="spend-bars">
                @foreach ($spendingLimits as $limit)
                    @php
                        $spent = $spentFor($limit);
                        $cap = (float) $limit->amount;
                        $ratio = $cap > 0 ? $spent / $cap : 0;
                        $width = (int) min(100, round($ratio * 100));
                        $state = $ratio > 1 ? 'is-over' : ($ratio >= 0.8 ? 'is-warn' : '');
                    @endphp
                    <li>
                        <span class="spend-item-ico {{ $state === 'is-over' ? 'is-out' : '' }}">
                            <i class="fas {{ $limit->isOverall() ? 'fa-wallet' : ($icons[$limit->category] ?? 'fa-tag') }}" aria-hidden="true"></i>
                        </span>
                        <div>
                            <div class="spend-bar-label">
                                <strong>{{ $limit->label() }}</strong>
                                <span>{{ $money($spent) }} of {{ $money($cap) }}</span>
                            </div>
                            <div class="spend-bar {{ $state }}" role="img" aria-label="{{ $limit->label() }} {{ $money($spent) }} of {{ $money($cap) }}">
                                <span style="width: {{ max(6, $width) }}%"></span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route($expenseRoute.'.limits.destroy', $limit) }}" onsubmit="return confirm('Remove this spending limit?');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="period" value="{{ $period }}">
                            <button type="submit" class="spend-icon-btn" aria-label="Remove {{ $limit->label() }} limit">
                                <i class="fas fa-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <details class="spend-disclosure" {{ $spendingLimits->isEmpty() || $errors->has('amount') ? 'open' : '' }}>
            <summary><i class="fas fa-plus" aria-hidden="true"></i> Set a limit</summary>
            <form method="POST" action="{{ route($expenseRoute.'.limits.store') }}" class="spend-plan-form">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <label class="spend-field">
                    <span>Applies to</span>
                    <select name="category">
                        <option value="">All spending</option>
                        @foreach ($expenseCategories as $name)
                            <option value="{{ $name }}" {{ old('category') === $name ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="spend-field">
                    <span>Monthly limit</span>
                    <input type="number" name="amount" min="0.01" max="99999999.99" step="0.01" required
                           value="{{ old('amount') }}" inputmode="decimal" placeholder="0.00" data-money-input>
                </label>
                <button type="submit" class="spend-btn"><i class="fas fa-check" aria-hidden="true"></i> Save limit</button>
            </form>
            @error('amount') <p class="spend-error">{{ $message }}</p> @enderror
        </details>
    </section>
    @endif

    @if ($panel === 'goals')
    <section class="spend-card">
        <h3><i class="fas fa-bullseye" aria-hidden="true"></i> Financial milestones</h3>
        <p class="spend-note">Set a money target, then track how much you have put aside.</p>

        @if ($savingGoals->isEmpty())
            <p class="spend-note">No financial milestone yet.</p>
        @else
            <ul class="spend-bars">
                @foreach ($savingGoals as $goal)
                    <li class="spend-goal">
                        <span class="spend-item-ico is-in"><i class="fas fa-piggy-bank" aria-hidden="true"></i></span>
                        <div>
                            <div class="spend-bar-label">
                                <strong>{{ $goal->name }}</strong>
                                <span>{{ $money($goal->saved_amount) }} of {{ $money($goal->target_amount) }}</span>
                            </div>
                            <div class="spend-bar {{ $goal->progressPercent() >= 100 ? 'is-done' : '' }}" role="img" aria-label="{{ $goal->name }} {{ $goal->progressPercent() }} percent">
                                <span style="width: {{ max(6, $goal->progressPercent()) }}%"></span>
                            </div>
                            @if ($goal->target_date)
                                <p class="spend-note">Target {{ $goal->target_date->format('M j, Y') }}</p>
                            @endif
                            <form method="POST" action="{{ route($expenseRoute.'.goals.add', $goal) }}" class="spend-add">
                                @csrf
                                <input type="hidden" name="period" value="{{ $period }}">
                                <label>
                                    <span class="visually-hidden">Amount to add to {{ $goal->name }}</span>
                                    <input type="number" name="amount" min="0.01" step="0.01" required inputmode="decimal" placeholder="Add amount" data-money-input>
                                </label>
                                <button type="submit" class="spend-btn spend-btn-ghost">Add</button>
                            </form>
                        </div>
                        <form method="POST" action="{{ route($expenseRoute.'.goals.destroy', $goal) }}" onsubmit="return confirm('Remove this financial milestone?');">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="period" value="{{ $period }}">
                            <button type="submit" class="spend-icon-btn" aria-label="Remove {{ $goal->name }}">
                                <i class="fas fa-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        <details class="spend-disclosure" {{ $savingGoals->isEmpty() || $errors->has('name') || $errors->has('target_amount') ? 'open' : '' }}>
            <summary><i class="fas fa-plus" aria-hidden="true"></i> Add a milestone</summary>
            <form method="POST" action="{{ route($expenseRoute.'.goals.store') }}" class="spend-plan-form">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <div class="spend-plan-grid">
                    <label class="spend-field is-wide">
                        <span>Milestone</span>
                        <input type="text" name="name" maxlength="80" required value="{{ old('name') }}" placeholder="Emergency fund">
                    </label>
                    <label class="spend-field">
                        <span>Target</span>
                        <input type="number" name="target_amount" min="0.01" max="99999999.99" step="0.01" required inputmode="decimal" placeholder="0.00" data-money-input>
                    </label>
                    <label class="spend-field">
                        <span>Already saved</span>
                        <input type="number" name="saved_amount" min="0" max="99999999.99" step="0.01" value="{{ old('saved_amount', '0') }}" inputmode="decimal" data-money-input>
                    </label>
                    <label class="spend-field is-wide">
                        <span>Target date</span>
                        <input type="date" name="target_date" value="{{ old('target_date') }}" min="{{ now()->format('Y-m-d') }}">
                    </label>
                </div>
                <button type="submit" class="spend-btn"><i class="fas fa-plus" aria-hidden="true"></i> Add milestone</button>
            </form>
            @error('name') <p class="spend-error">{{ $message }}</p> @enderror
            @error('target_amount') <p class="spend-error">{{ $message }}</p> @enderror
        </details>
    </section>
    @endif
</div>
