<x-layouts.app>
<div style="max-width:960px;margin:0 auto;padding:28px 20px 60px;color:#14332e;">
    <h1 style="margin-bottom:8px;">Event members</h1>
    <p style="color:#5a736e;margin-top:0;">Review MOP submissions. Approving a member creates a ticket number and QR code.</p>
    @if(session('success'))
        <div style="background:#eaf4ef;border:1px solid #9dcdb5;border-radius:12px;padding:12px 14px;margin-bottom:16px;">{{ session('success') }}</div>
    @endif
    <div style="background:#fff;border:1px solid #d7e4e1;border-radius:16px;overflow:auto;">
        <table style="width:100%;border-collapse:collapse;">
            <thead>
                <tr>
                    <th style="text-align:left;padding:12px 16px;color:#5a736e;font-size:.75rem;">Event</th>
                    <th style="text-align:left;padding:12px 16px;color:#5a736e;font-size:.75rem;">Pending</th>
                    <th style="text-align:left;padding:12px 16px;color:#5a736e;font-size:.75rem;">Joined</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($events as $event)
                    <tr style="border-top:1px solid #e6efed;">
                        <td style="padding:12px 16px;">
                            <strong>{{ $event->title }}</strong>
                            <div style="color:#5a736e;font-size:.82rem;">{{ optional($event->event_date)->format('M d, Y') }}</div>
                        </td>
                        <td style="padding:12px 16px;">{{ $event->pending_registrations_count }}</td>
                        <td style="padding:12px 16px;">{{ $event->approved_registrations_count }}</td>
                        <td style="padding:12px 16px;text-align:right;">
                            <a href="{{ route('superadmin.events.members.show', $event) }}" style="background:#0e7c6b;color:#fff;border-radius:10px;padding:8px 12px;font-weight:700;text-decoration:none;">Manage</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="padding:24px 16px;color:#5a736e;">No MOP events yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px;">{{ $events->links() }}</div>
</div>
</x-layouts.app>
