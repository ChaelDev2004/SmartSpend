@extends($layout)

@section('title', 'Registration Pending')
@section('page-title', 'Registration Pending')

@section('content')
<div style="max-width:640px;margin:2rem auto;padding:0 1rem;">
    <div style="background:#fff;border:1px solid #e5e7eb;border-radius:1rem;padding:2rem;text-align:center;box-shadow:0 1px 3px rgba(0,0,0,.06);">
        <div style="font-size:2.5rem;margin-bottom:0.75rem;">⏳</div>
        <h1 style="margin:0 0 0.5rem;font-size:1.5rem;font-weight:800;color:#111827;">Registration submitted</h1>
        <p style="margin:0 0 1.25rem;color:#4b5563;line-height:1.5;">
            Your payment proof for <strong>{{ $event->title }}</strong> is pending review by the franchising admin.
            You will receive your unique ticket code once approved.
        </p>
        <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:0.75rem;padding:1rem;text-align:left;font-size:0.875rem;color:#92400e;margin-bottom:1.25rem;">
            <div><strong>Name:</strong> {{ $registration->full_name }}</div>
            <div><strong>Email:</strong> {{ $registration->email }}</div>
            <div><strong>Amount:</strong> ₱{{ number_format($registration->amount, 2) }}</div>
            <div><strong>Status:</strong> Pending review</div>
        </div>
        <a href="{{ $backUrl }}" style="display:inline-block;padding:0.65rem 1.25rem;background:#059669;color:#fff;border-radius:0.5rem;text-decoration:none;font-weight:700;">
            Back to event
        </a>
    </div>
</div>
@endsection
