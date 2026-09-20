@extends($layout)

@section('title', 'Event Ticket')
@section('page-title', 'Event Ticket')

@section('content')
<div style="max-width:640px;margin:2rem auto;padding:0 1rem;">
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:1rem;padding:2rem;text-align:center;box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <div style="font-size:2.5rem;margin-bottom:0.75rem;">🎫</div>
        <h1 style="margin:0 0 0.35rem;font-size:1.5rem;font-weight:800;color:#111827;">Your event ticket</h1>
        <p style="margin:0 0 1.25rem;color:#4b5563;">{{ $event->title }}</p>

        <div style="font-family:ui-monospace,monospace;font-size:1.75rem;font-weight:800;letter-spacing:0.08em;color:#065f46;margin-bottom:1rem;">
            {{ $registration->ticket_code }}
        </div>

        @if($registration->ticket_qr_url)
            <img src="{{ $registration->ticket_qr_url }}" alt="Ticket QR"
                 style="width:200px;height:200px;margin:0 auto 1rem;display:block;border:1px solid #e5e7eb;border-radius:0.5rem;padding:0.5rem;">
        @endif

        <div style="background:#f9fafb;border-radius:0.75rem;padding:1rem;text-align:left;font-size:0.875rem;color:#374151;margin-bottom:1.25rem;">
            <div><strong>Name:</strong> {{ $registration->full_name }}</div>
            <div><strong>Email:</strong> {{ $registration->email }}</div>
            @if($registration->phone)<div><strong>Phone:</strong> {{ $registration->phone }}</div>@endif
            <div><strong>Event date:</strong> {{ optional($event->event_date)->format('F j, Y g:i A') }}</div>
            <div><strong>Location:</strong> {{ $event->location ?? 'TBA' }}</div>
        </div>

        <p style="font-size:0.8rem;color:#6b7280;margin-bottom:1rem;">Present this code or QR at the event entrance.</p>

        <a href="{{ $backUrl }}" style="display:inline-block;padding:0.65rem 1.25rem;background:#059669;color:#fff;border-radius:0.5rem;text-decoration:none;font-weight:700;">
            Back to event
        </a>
    </div>
</div>
@endsection
