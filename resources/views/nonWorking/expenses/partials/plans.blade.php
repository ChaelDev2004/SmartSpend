@php
    $expenseRoute = $expenseRoute ?? 'nonWorking.expenses';
    $money = $money ?? fn ($amount) => '₱'.number_format((float) $amount, 2);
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
        <p class="spend-note">
            Monthly caps reserve money from your available income (example: Food ₱3,000).
            Spending in that category uses the reserve and decreases your cash balance. When the bar fills, the limit is reached.
        </p>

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
            @if (! ($hasIncome ?? false))
                <p class="spend-error">Add income first before setting a spending limit.</p>
            @else
                <p class="spend-note" style="margin-top:.55rem;">Free to reserve: {{ $money($freeToSpend ?? 0) }}</p>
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
            @endif
            @error('amount') <p class="spend-error">{{ $message }}</p> @enderror
        </details>
    </section>
    @endif

    @if ($panel === 'goals')
    @php
        $unlockedCount = $savingGoals->filter(fn ($g) => $g->isAchieved())->count();
        $inProgressCount = $savingGoals->count() - $unlockedCount;
    @endphp
    <section class="spend-card">
        <h3><i class="fas fa-trophy" aria-hidden="true"></i> Money achievements</h3>
        <p class="spend-note">
            Fill your goal meter — like <strong style="color:var(--spend-ink);">₱20,000 of ₱50,000</strong> — until it unlocks.
            Each fill automatically creates a Savings expense and decreases your available income.
            @if ($savingGoals->isNotEmpty())
                <strong style="color:var(--spend-ink);">{{ $unlockedCount }} unlocked</strong> · {{ $inProgressCount }} filling up.
            @endif
        </p>

        @if ($savingGoals->isEmpty())
            <div class="spend-empty" style="padding:1.6rem 0 0.4rem;">
                <i class="fas fa-medal" aria-hidden="true"></i>
                <h4>No achievements yet</h4>
                <p>Set a target amount and fill it up as you save.</p>
            </div>
        @else
            <ul class="spend-achieve-list">
                @foreach ($savingGoals as $goal)
                    @php
                        $pct = $goal->progressPercent();
                        $done = $goal->isAchieved();
                        $remaining = $goal->remainingAmount();
                        $saved = (float) $goal->saved_amount;
                        $target = (float) $goal->target_amount;
                        $fillWidth = max($pct > 0 ? 8 : 0, $pct);
                    @endphp
                    <li class="spend-achieve {{ $done ? 'is-unlocked' : '' }}">
                        <div class="spend-achieve-badge" aria-hidden="true">
                            <i class="fas {{ $done ? 'fa-trophy' : 'fa-fill-drip' }}"></i>
                        </div>
                        <div class="spend-achieve-body">
                            <div class="spend-achieve-top">
                                <div>
                                    <strong>{{ $goal->name }}</strong>
                                    <span class="spend-achieve-tier">{{ $goal->tierLabel() }}</span>
                                </div>
                                <form method="POST" action="{{ route($expenseRoute.'.goals.destroy', $goal) }}" onsubmit="return confirm('Remove this achievement goal?');">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="period" value="{{ $period }}">
                                    <button type="submit" class="spend-icon-btn" aria-label="Remove {{ $goal->name }}">
                                        <i class="fas fa-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>

                            <div class="spend-fill-stats">
                                <div>
                                    <span class="spend-fill-label">Filled</span>
                                    <strong>{{ $money($saved) }}</strong>
                                </div>
                                <div class="spend-fill-of">of</div>
                                <div>
                                    <span class="spend-fill-label">Goal</span>
                                    <strong>{{ $money($target) }}</strong>
                                </div>
                            </div>

                            <div class="spend-progress">
                                <div class="spend-progress-head">
                                    <span>Progress</span>
                                    <strong>{{ $pct }}%</strong>
                                </div>
                                <div class="spend-progress-track {{ $done ? 'is-done' : '' }}"
                                     role="progressbar"
                                     aria-valuemin="0"
                                     aria-valuemax="100"
                                     aria-valuenow="{{ $pct }}"
                                     aria-label="{{ $goal->name }} progress {{ $pct }} percent — {{ $money($saved) }} of {{ $money($target) }}">
                                    <div class="spend-progress-fill" style="width: {{ $fillWidth }}%"></div>
                                </div>
                                <div class="spend-progress-scale" aria-hidden="true">
                                    <span>₱0</span>
                                    <span>{{ $money($target) }}</span>
                                </div>
                            </div>

                            <div class="spend-fill-caption">
                                @if ($done)
                                    <span class="spend-achieve-pill is-win">
                                        <i class="fas fa-check-circle"></i>
                                        Goal filled — you reached {{ $money($target) }}!
                                    </span>
                                @else
                                    <span class="spend-achieve-pill">
                                        Filled {{ $money($saved) }} of {{ $money($target) }}
                                    </span>
                                    <span class="spend-achieve-pill is-need">
                                        Need {{ $money($remaining) }} more to unlock
                                    </span>
                                @endif
                                @if ($goal->target_date)
                                    <span class="spend-achieve-pill is-mute">Aim by {{ $goal->target_date->format('M j, Y') }}</span>
                                @endif
                            </div>

                            @unless ($done)
                                <form method="POST" action="{{ route($expenseRoute.'.goals.add', $goal) }}" class="spend-add">
                                    @csrf
                                    <input type="hidden" name="period" value="{{ $period }}">
                                    <label>
                                        <span class="visually-hidden">Amount to add to {{ $goal->name }}</span>
                                        <input type="number" name="amount" min="0.01" max="{{ max(0.01, min($remaining, (float) ($freeToSpend ?? $remaining))) }}" step="0.01" required inputmode="decimal" placeholder="Add to fill meter" data-money-input>
                                    </label>
                                    <button type="submit" class="spend-btn spend-btn-ghost">Fill more</button>
                                </form>
                            @endunless
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <details class="spend-disclosure" {{ $savingGoals->isEmpty() || $errors->has('name') || $errors->has('target_amount') ? 'open' : '' }}>
            <summary><i class="fas fa-plus" aria-hidden="true"></i> New achievement goal</summary>
            @if (! ($hasIncome ?? false))
                <p class="spend-error">Add income first before creating a goal.</p>
            @else
            <p class="spend-note" style="margin-top:.55rem;">Free to put into goals: {{ $money($freeToSpend ?? 0) }}</p>
            <form method="POST" action="{{ route($expenseRoute.'.goals.store') }}" class="spend-plan-form" id="achievementGoalForm">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <div class="spend-plan-grid">
                    <label class="spend-field is-wide">
                        <span>Goal name</span>
                        <input type="text" name="name" maxlength="80" required value="{{ old('name') }}" placeholder="e.g. Emergency fund 20k">
                    </label>
                    <label class="spend-field">
                        <span>Target amount</span>
                        <input type="number" id="achievementTarget" name="target_amount" min="0.01" max="99999999.99" step="0.01" required inputmode="decimal" placeholder="20000" value="{{ old('target_amount') }}" data-money-input>
                    </label>
                    <label class="spend-field">
                        <span>Already saved (decreases income)</span>
                        <input type="number" name="saved_amount" min="0" max="{{ max(0, (float) ($freeToSpend ?? 0)) }}" step="0.01" value="{{ old('saved_amount', '0') }}" inputmode="decimal" data-money-input>
                    </label>
                    <div class="spend-field is-wide">
                        <span>Quick targets</span>
                        <div class="spend-preset-row">
                            @foreach ([5000, 10000, 20000, 50000] as $preset)
                                <button type="button" class="spend-preset" data-target="{{ $preset }}">₱{{ number_format($preset) }}</button>
                            @endforeach
                        </div>
                    </div>
                    <label class="spend-field is-wide">
                        <span>Target date (optional)</span>
                        <input type="date" name="target_date" value="{{ old('target_date') }}" min="{{ now()->format('Y-m-d') }}">
                    </label>
                </div>
                <button type="submit" class="spend-btn"><i class="fas fa-trophy" aria-hidden="true"></i> Start achievement</button>
            </form>
            @endif
            @error('name') <p class="spend-error">{{ $message }}</p> @enderror
            @error('target_amount') <p class="spend-error">{{ $message }}</p> @enderror
            @error('saved_amount') <p class="spend-error">{{ $message }}</p> @enderror
            @error('amount') <p class="spend-error">{{ $message }}</p> @enderror
        </details>
    </section>
    @endif
</div>
