@php
    $cardName = strtoupper(Auth::user()->name ?? 'MEMBER');
    $cardDate = now()->format('m / y');
    $digits = str_pad((string) (Auth::id() ?? 0), 4, '0', STR_PAD_LEFT);
    $cardNumber = '9759 2484 5269 '.$digits;
@endphp
{{-- From Uiverse.io by Praashoo7 --}}
<div class="flip-card" tabindex="0" aria-label="Balance card for {{ Auth::user()->name ?? 'member' }}">
    <div class="flip-card-inner">
        <div class="flip-card-front">
            <p class="heading_8264">SMARTSPEND</p>
            <svg class="logo" xmlns="http://www.w3.org/2000/svg" x="0px" y="0px" width="36" height="36" viewBox="0 0 48 48" aria-hidden="true">
                <path fill="#ff9800" d="M32 10A14 14 0 1 0 32 38A14 14 0 1 0 32 10Z"></path>
                <path fill="#d50000" d="M16 10A14 14 0 1 0 16 38A14 14 0 1 0 16 10Z"></path>
                <path fill="#ff3d00" d="M18,24c0,4.755,2.376,8.95,6,11.48c3.624-2.53,6-6.725,6-11.48s-2.376-8.95-6-11.48 C20.376,15.05,18,19.245,18,24z"></path>
            </svg>
            <svg version="1.1" class="chip" xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 50 50" aria-hidden="true">
                <rect x="4" y="8" width="42" height="34" rx="6" fill="#d4a017"/>
                <rect x="10" y="14" width="30" height="22" rx="2" fill="none" stroke="#b8860b" stroke-width="2"/>
                <line x1="10" y1="25" x2="40" y2="25" stroke="#b8860b" stroke-width="2"/>
                <line x1="25" y1="14" x2="25" y2="36" stroke="#b8860b" stroke-width="2"/>
            </svg>
            <svg class="contactless" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M8 8c2.2 2.2 2.2 5.8 0 8" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M11 5.5c3.6 3.6 3.6 9.4 0 13" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
                <path d="M14 3c5 5 5 13 0 18" stroke="#fff" stroke-width="1.6" stroke-linecap="round"/>
            </svg>
            <p class="number {{ $balance < 0 ? 'is-down' : '' }}">{{ $money($balance) }}</p>
            <p class="valid_thru">BALANCE · {{ strtoupper($periodLabel) }}</p>
            <p class="date_8264">{{ $cardDate }}</p>
            <p class="name">{{ $cardName }}</p>
            <span class="sr-card-meta">{{ $cardNumber }}</span>
        </div>
        <div class="flip-card-back">
            <div class="strip"></div>
            <div class="mstrip"></div>
            <div class="sstrip">
                <p class="code">***</p>
            </div>
            <div class="flip-back-stats">
                <p><span>Income</span><strong>{{ $money($totalIncome) }}</strong></p>
                <p><span>Expenses</span><strong>{{ $money($totalExpenses) }}</strong></p>
            </div>
        </div>
    </div>
</div>
