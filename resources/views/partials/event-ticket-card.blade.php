@if($registration && $registration->isApproved())
<section class="event-ticket-block" style="margin:1.25rem 0;padding:1.5rem;border:1px solid #bbf7d0;border-radius:0.75rem;background:#ecfdf5;text-align:center;">
    <h3 style="margin:0 0 0.35rem;font-size:1rem;font-weight:800;color:#065f46;">Your event ticket</h3>
    <p style="margin:0 0 1rem;font-size:0.875rem;color:#047857;">Present this code or QR at the event entrance.</p>

    <div style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:1.5rem;font-weight:800;letter-spacing:0.08em;color:#064e3b;margin-bottom:1rem;">
        {{ $registration->ticket_code }}
    </div>

    @if($registration->ticket_qr_url)
        <img src="{{ $registration->ticket_qr_url }}"
             alt="Ticket QR for {{ $registration->ticket_code }}"
             style="width:200px;height:200px;margin:0 auto 1rem;display:block;border:1px solid #d1d5db;border-radius:0.5rem;background:#fff;padding:0.5rem;">
    @endif

    @if(!empty($ticketUrl))
        <a href="{{ $ticketUrl }}"
           style="display:inline-block;padding:0.55rem 1rem;background:#059669;color:#fff;border-radius:0.5rem;text-decoration:none;font-weight:700;font-size:0.875rem;">
            Open full ticket
        </a>
    @endif
</section>
@endif
