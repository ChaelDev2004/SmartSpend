<x-layouts.app>
<div style="max-width:1100px;margin:0 auto;padding:28px 20px 60px;color:#14332e;">
    <p style="margin:0 0 8px;"><a href="{{ route('superadmin.events.members') }}" style="color:#0e7c6b;">All MOP events</a></p>
    <h1 style="margin-bottom:8px;">{{ $event->title }}</h1>
    <p style="color:#5a736e;margin-top:0;">Approve a payment submission to generate the member's ticket number and QR code. Remove a member to take them off this event.</p>
    @if(session('success'))
        <div style="background:#eaf4ef;border:1px solid #9dcdb5;border-radius:12px;padding:12px 14px;margin-bottom:16px;">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div style="background:#fcecea;border:1px solid #e8aaaa;border-radius:12px;padding:12px 14px;margin-bottom:16px;">{{ $errors->first() }}</div>
    @endif
    <div style="background:#fff;border:1px solid #d7e4e1;border-radius:16px;overflow:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr>
                    <th style="text-align:left;padding:12px 16px;color:#5a736e;font-size:.75rem;">Member</th>
                    <th style="text-align:left;padding:12px 16px;color:#5a736e;font-size:.75rem;">Proof</th>
                    <th style="text-align:left;padding:12px 16px;color:#5a736e;font-size:.75rem;">Status</th>
                    <th style="text-align:left;padding:12px 16px;color:#5a736e;font-size:.75rem;">Ticket</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($registrations as $registration)
                    <tr style="border-top:1px solid #e6efed;vertical-align:top;">
                        <td style="padding:12px 16px;">
                            <strong>{{ $registration->full_name }}</strong>
                            <div style="color:#5a736e;font-size:.82rem;">{{ $registration->email }}</div>
                            @if($registration->phone)<div style="color:#5a736e;font-size:.82rem;">{{ $registration->phone }}</div>@endif
                        </td>
                        <td style="padding:12px 16px;">
                            @if($registration->proof_url)
                                <a href="{{ $registration->proof_url }}" target="_blank" rel="noopener">View proof</a>
                            @else
                                —
                            @endif
                        </td>
                        <td style="padding:12px 16px;">{{ ucfirst($registration->status) }}</td>
                        <td style="padding:12px 16px;">
                            @if($registration->ticket_code)
                                <div style="font-family:ui-monospace,monospace;font-weight:800;">{{ $registration->ticket_code }}</div>
                                @if($registration->ticket_qr_url)
                                    <img src="{{ $registration->ticket_qr_url }}" alt="Ticket QR for {{ $registration->ticket_code }}" style="width:88px;height:88px;margin-top:6px;background:#fff;border:1px solid #d7e4e1;border-radius:8px;">
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td style="padding:12px 16px;text-align:right;white-space:nowrap;">
                            @if($registration->isPending())
                                <form method="POST" action="{{ route('superadmin.events.members.approve', [$event, $registration]) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" style="background:#0e7c6b;color:#fff;border:0;border-radius:10px;padding:8px 12px;font-weight:700;">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('superadmin.events.members.reject', [$event, $registration]) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" style="background:#c0392b;color:#fff;border:0;border-radius:10px;padding:8px 12px;font-weight:700;">Reject</button>
                                </form>
                            @elseif($registration->isApproved())
                                <form method="POST" action="{{ route('superadmin.events.members.remove', [$event, $registration]) }}" style="display:inline;" onsubmit="return confirm('Remove this member from the event?');">
                                    @csrf
                                    <button type="submit" style="background:#c0392b;color:#fff;border:0;border-radius:10px;padding:8px 12px;font-weight:700;">Remove</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="padding:24px 16px;color:#5a736e;">No one has submitted payment for this event yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px;">{{ $registrations->links() }}</div>
</div>
</x-layouts.app>
