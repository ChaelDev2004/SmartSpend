@php
    $freeToSpend = $freeToSpend ?? max(0, (float) $balance);
    $reservedForLimits = $reservedForLimits ?? 0;
    $availableBalance = $availableBalance ?? (float) $balance;
@endphp
<div class="spend-balance" aria-label="Balance for {{ Auth::user()->name ?? 'member' }}">
    <p class="spend-balance-label">Available income</p>
    <p class="spend-balance-amount {{ $freeToSpend < 0 ? 'is-down' : '' }}">{{ $money($freeToSpend) }}</p>
    <p class="spend-balance-sub">
        Cash {{ $money($availableBalance) }}
        @if ($reservedForLimits > 0)
            · Reserved in limits {{ $money($reservedForLimits) }}
        @endif
    </p>
</div>
