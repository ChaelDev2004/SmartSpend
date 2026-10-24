<x-layouts.app>
<div style="max-width:960px;margin:0 auto;padding:28px 20px 60px;">
    <h1 style="margin-bottom:8px;">Pending content</h1>
    <p style="color:#5a736e;margin-top:0;">Guest, working, and non-working posts stay hidden until you approve them. You can also publish content yourself.</p>
    <p style="margin:0 0 16px;"><a href="{{ route('superadmin.content.create') }}" style="display:inline-block;background:#0e7c6b;color:#fff;border-radius:10px;padding:8px 12px;font-weight:700;text-decoration:none;">Create content</a></p>
    @if(session('success'))
        <div style="background:#eaf4ef;border:1px solid #9dcdb5;border-radius:12px;padding:12px 14px;margin-bottom:16px;">{{ session('success') }}</div>
    @endif
    <div style="background:#fff;border:1px solid #d7e4e1;border-radius:16px;">
        @forelse($contents as $content)
            <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;padding:14px 16px;border-bottom:1px solid #e6efed;">
                <div>
                    <strong>{{ $content->title }}</strong>
                    <div style="color:#5a736e;font-size:.85rem;">{{ $content->creator->name ?? 'Unknown' }} · {{ ucfirst($content->type) }}</div>
                </div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <form method="POST" action="{{ route('superadmin.content.approve', $content) }}">
                        @csrf
                        <button type="submit" style="background:#0e7c6b;color:#fff;border:0;border-radius:10px;padding:8px 12px;font-weight:700;">Approve</button>
                    </form>
                    <form method="POST" action="{{ route('superadmin.content.reject', $content) }}">
                        @csrf
                        <button type="submit" style="background:#c0392b;color:#fff;border:0;border-radius:10px;padding:8px 12px;font-weight:700;">Reject</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="padding:24px 16px;color:#5a736e;">No content is waiting for approval.</p>
        @endforelse
    </div>
    <div style="margin-top:12px;">{{ $contents->links() }}</div>
</div>
</x-layouts.app>
