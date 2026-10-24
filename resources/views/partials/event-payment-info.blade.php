@if($event->showsPaymentTo(auth()->user()))
<section class="event-payment-block" style="margin:1.25rem 0;padding:1.25rem;border:1px solid #bbf7d0;border-radius:0.75rem;background:#f0fdf4;">
    <h3 style="margin:0 0 0.5rem;font-size:1rem;font-weight:700;color:#065f46;">
        Paid registration — ₱{{ number_format($event->payment_amount, 2) }}
    </h3>
    <p style="margin:0 0 0.75rem;font-size:0.875rem;color:#047857;">
        First {{ $event->paid_slots }} attendees ·
        {{ $event->paidSlotsRemaining() }} slot{{ $event->paidSlotsRemaining() === 1 ? '' : 's' }} remaining
        · Pay via {{ strtoupper($event->payment_method ?? 'gcash') }}
    </p>

    @if($event->payment_account_name || $event->payment_account_number)
        <p style="margin:0 0 0.75rem;font-size:0.875rem;color:#374151;">
            @if($event->payment_account_name)<strong>Name:</strong> {{ $event->payment_account_name }}@endif
            @if($event->payment_account_name && $event->payment_account_number) · @endif
            @if($event->payment_account_number)<strong>Number:</strong> {{ $event->payment_account_number }}@endif
        </p>
    @endif

    @if($event->payment_qr_url)
        <div style="text-align:center;margin:0.75rem 0 1rem;">
            <img src="{{ $event->payment_qr_url }}"
                 alt="GCash QR"
                 style="max-width:220px;width:100%;height:auto;border-radius:0.5rem;border:1px solid #d1d5db;background:#fff;padding:0.5rem;">
            <div style="font-size:0.75rem;color:#6b7280;margin-top:0.35rem;">Scan this {{ strtoupper($event->payment_method ?? 'gcash') }} QR to pay</div>
        </div>
    @endif

    @if($event->paidSlotsRemaining() <= 0)
        <p style="margin:0;font-size:0.875rem;font-weight:600;color:#b91c1c;">All paid slots are full.</p>
    @endif
</section>
@endif
