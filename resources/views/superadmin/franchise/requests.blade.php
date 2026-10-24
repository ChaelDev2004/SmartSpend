<x-layouts.app>
<div style="max-width:960px;margin:0 auto;padding:28px 20px 60px;">
    <h1 style="margin-bottom:8px;">Apply requests</h1>
    <p style="color:#5a736e;margin-top:0;">Approve a request before that guest, working, or non-working user can submit the franchise application.</p>
    @if(session('success'))
        <div style="background:#eaf4ef;border:1px solid #9dcdb5;border-radius:12px;padding:12px 14px;margin-bottom:16px;">{{ session('success') }}</div>
    @endif
    <div style="background:#fff;border:1px solid #d7e4e1;border-radius:16px;">
        @forelse($requests as $applyRequest)
            <form method="POST" action="{{ route('superadmin.franchise.requests.update', $applyRequest) }}" style="display:grid;gap:10px;padding:14px 16px;border-bottom:1px solid #e6efed;">
                @csrf
                <div>
                    <strong>{{ $applyRequest->user->name ?? 'Unknown user' }}</strong>
                    requested {{ $applyRequest->event->title ?? 'an event' }}
                    <div style="color:#5a736e;font-size:.85rem;">Current status: {{ ucfirst($applyRequest->status) }}</div>
                </div>
                <label>
                    Status
                    <select name="status" required>
                        <option value="approved" @selected($applyRequest->status === 'approved')>Approved</option>
                        <option value="rejected" @selected($applyRequest->status === 'rejected')>Rejected</option>
                    </select>
                </label>
                <label>
                    Note
                    <input name="admin_notes" value="{{ $applyRequest->admin_notes }}" maxlength="500" style="width:100%;">
                </label>
                <button type="submit" style="justify-self:start;background:#0e7c6b;color:#fff;border:0;border-radius:10px;padding:8px 12px;font-weight:700;">Save status</button>
            </form>
        @empty
            <p style="padding:24px 16px;color:#5a736e;">No apply requests yet.</p>
        @endforelse
    </div>
    <div style="margin-top:12px;">{{ $requests->links() }}</div>
</div>
</x-layouts.app>
