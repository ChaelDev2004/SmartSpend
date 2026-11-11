<x-layouts.app>
<style>
.ep-wrap { max-width: 860px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.ep-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.ep-btn { border: 0; border-radius: 10px; padding: 8px 12px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.ep-btn-ghost { background: #eef5f3; color: #14332e; }
.ep-btn-danger { background: #c0392b; color: #fff; }
.ep-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; box-shadow: 0 4px 18px rgba(14,124,107,.05); padding: 18px; }
.ep-meta { color: #5a736e; font-size: .9rem; line-height: 1.5; }
.ep-chip { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: .74rem; font-weight: 700; background: #eef5f3; color: #0e7c6b; margin-right: 6px; }
.ep-img { width: 100%; max-height: 360px; object-fit: cover; border-radius: 14px; border: 1px solid #d7e4e1; margin-bottom: 16px; }
.ep-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }
.ep-grid { display: grid; gap: 10px; margin-top: 14px; }
.ep-row { display: grid; grid-template-columns: 140px 1fr; gap: 10px; }
.ep-label { color: #5a736e; font-weight: 700; font-size: .85rem; }
</style>

<div class="ep-wrap">
    @if(session('success'))
        <div class="ep-ok">{{ session('success') }}</div>
    @endif

    <div style="margin-bottom:14px;">
        <a class="ep-btn ep-btn-ghost" href="{{ route('superadmin.events.post') }}">Back to events</a>
    </div>

    <article class="ep-card">
        @if($event->attachmentIsImage())
            <img class="ep-img" src="{{ $event->image_url }}" alt="{{ $event->title }}">
        @elseif($event->attachmentExtension())
            <div class="ep-chip" style="margin-bottom:16px;">{{ strtoupper($event->attachmentExtension()) }} file</div>
        @endif

        <h1 style="margin:0 0 8px;font-size:1.7rem;letter-spacing:-.02em;">{{ $event->title }}</h1>
        <div class="ep-meta" style="margin-bottom:10px;">
            {{ optional($event->event_date)->format('M d, Y g:i A') ?? 'No date' }}
            @if($event->location) · {{ $event->location }} @endif
            · by {{ $event->creator->name ?? 'Unknown' }}
        </div>
        <div style="margin-bottom:14px;">
            @if($event->isPosted())
                <span class="ep-chip">Posted</span>
            @else
                <span class="ep-chip">Awaiting post</span>
            @endif
            @if($event->purposeLabel())
                <span class="ep-chip">{{ $event->purposeLabel() }}</span>
            @endif
            <span class="ep-chip">{{ ucfirst($event->status) }}</span>
        </div>

        <div class="ep-meta" style="white-space:pre-wrap;">{{ $event->description }}</div>

        @if($event->isMop())
            <div class="ep-grid" style="margin-top:18px;padding-top:14px;border-top:1px solid #e5eeeb;">
                <div class="ep-row"><div class="ep-label">Amount</div><div>PHP {{ number_format((float) $event->payment_amount, 2) }}</div></div>
                <div class="ep-row"><div class="ep-label">Slots</div><div>{{ $event->paid_slots }}</div></div>
                <div class="ep-row"><div class="ep-label">Method</div><div>{{ strtoupper((string) $event->payment_method) }}</div></div>
                <div class="ep-row"><div class="ep-label">Account</div><div>{{ $event->payment_account_name }} · {{ $event->payment_account_number }}</div></div>
                <div class="ep-row"><div class="ep-label">Visible to</div><div>{{ implode(', ', (array) ($event->mop_roles ?? [])) ?: '—' }}</div></div>
                @if($event->payment_qr_url)
                    <div class="ep-row">
                        <div class="ep-label">Payment QR</div>
                        <div><img src="{{ $event->payment_qr_url }}" alt="Payment QR" style="max-width:180px;border-radius:10px;border:1px solid #d7e4e1;"></div>
                    </div>
                @endif
            </div>
        @endif

        @if($event->purpose === \App\Models\Event::PURPOSE_APPLICANTS)
            <div style="margin-top:18px;padding-top:14px;border-top:1px solid #e5eeeb;">
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between;margin-bottom:12px;">
                    <h2 style="margin:0;font-size:1.05rem;">Apply requests</h2>
                    <a class="ep-btn ep-btn-ghost" href="{{ route('superadmin.franchise.requests', ['filter' => 'pending']) }}">Open all requests</a>
                </div>
                @forelse(($applyRequests ?? collect()) as $applyRequest)
                    <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center;padding:12px 0;border-top:1px solid #eef4f2;">
                        <div>
                            <strong>{{ $applyRequest->user->name ?? 'Unknown user' }}</strong>
                            <div class="ep-meta">
                                {{ $applyRequest->user->email ?? 'No email' }}
                                @if($applyRequest->user?->role)
                                    · {{ str_replace('_', ' ', $applyRequest->user->role) }}
                                @endif
                                · {{ optional($applyRequest->created_at)->diffForHumans() }}
                            </div>
                        </div>
                        <span class="ep-chip">{{ ucfirst($applyRequest->status ?: 'pending') }}</span>
                    </div>
                @empty
                    <p class="ep-meta" style="margin:0;">No members have requested to apply for this event yet.</p>
                @endforelse
            </div>
        @endif

        <div class="ep-actions">
            <a class="ep-btn" href="{{ route('superadmin.events.edit', $event) }}">Edit</a>
            @if($event->isMop() && Route::has('superadmin.events.members.show'))
                <a class="ep-btn ep-btn-ghost" href="{{ route('superadmin.events.members.show', $event) }}">Members</a>
            @endif
            @if($event->purpose === \App\Models\Event::PURPOSE_APPLICANTS)
                <a class="ep-btn ep-btn-ghost" href="{{ route('superadmin.franchise.requests', ['filter' => 'all']) }}">Apply Requests</a>
            @endif
            <form method="POST" action="{{ route('superadmin.events.destroy', $event) }}" onsubmit="return confirm('Delete this event permanently?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="ep-btn ep-btn-danger">Delete</button>
            </form>
        </div>
    </article>
</div>
</x-layouts.app>
