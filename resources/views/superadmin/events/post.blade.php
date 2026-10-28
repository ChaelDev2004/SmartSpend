<x-layouts.app>
<style>
.ep-wrap { max-width: 960px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.ep-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #0e7c6b; }
.ep-title { font-size: 1.85rem; margin: 4px 0 8px; letter-spacing: -.02em; }
.ep-sub { color: #5a736e; font-size: .95rem; margin: 0 0 22px; line-height: 1.5; }
.ep-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; box-shadow: 0 4px 18px rgba(14,124,107,.06); padding: 8px 0; }
.ep-ok { border-color: #9dcdb5; background: #eaf4ef; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.ep-err { border-color: #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.ep-table { width: 100%; border-collapse: collapse; }
.ep-table th, .ep-table td { text-align: left; padding: 12px 16px; border-bottom: 1px solid #e6efed; vertical-align: top; }
.ep-table th { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: #5a736e; }
.ep-btn { border: 0; border-radius: 10px; padding: 8px 12px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; }
.ep-empty { padding: 28px 16px; color: #5a736e; }
.ep-meta { display: block; color: #5a736e; font-size: .82rem; margin-top: 4px; }
@media (max-width: 720px) {
    .ep-table th:nth-child(3), .ep-table td:nth-child(3) { display: none; }
}
</style>

<div class="ep-wrap">
    <div class="ep-eyebrow">Super Admin</div>
    <h1 class="ep-title">Post events</h1>
    <p class="ep-sub">Dean events stay hidden until you post them. You can also create an event and publish it immediately.</p>
    <p style="margin:-8px 0 18px;"><a class="ep-btn" href="{{ route('superadmin.events.create') }}" style="display:inline-block;text-decoration:none;">Create event</a></p>

    @if(session('success'))
        <div class="ep-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ep-err">{{ session('error') }}</div>
    @endif

    <div class="ep-card">
        @if($events->isEmpty())
            <p class="ep-empty">No events are waiting to be posted.</p>
        @else
            <table class="ep-table">
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Status</th>
                        <th>Created by</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $event)
                        <tr>
                            <td>
                                <strong>{{ $event->title }}</strong>
                                <span class="ep-meta">
                                    {{ optional($event->event_date)->format('M d, Y g:i A') ?? 'No date' }}
                                    @if($event->location) · {{ $event->location }} @endif
                                </span>
                            </td>
                            <td>{{ ucfirst($event->status) }}</td>
                            <td>{{ $event->creator->name ?? 'Unknown' }}</td>
                            <td>
                                <form method="POST" action="{{ route('superadmin.events.post.store', $event) }}" enctype="multipart/form-data" style="display:grid;gap:8px;">
                                    @csrf
                                    <label style="font-size:.82rem;">
                                        Type
                                        <select name="purpose" required onchange="this.form.querySelector('[data-mop-fields]').style.display = (this.value === 'MOP' || this.value === 'mop') ? 'block' : 'none'">
                                            <option value="applicants">For applicants</option>
                                            <option value="MOP">MOP</option>
                                        </select>
                                    </label>
                                    @include('superadmin.events._mop-fields')
                                    <button type="submit" class="ep-btn">Post</button>
                                </form>
                                <form method="POST" action="{{ route('superadmin.events.reject', $event) }}" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="ep-btn" style="background:#c0392b;">Reject</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="padding: 12px 16px;">{{ $events->links() }}</div>
        @endif
    </div>
</div>
</x-layouts.app>
