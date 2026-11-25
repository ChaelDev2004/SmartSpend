<x-layouts.app>
<style>
.cp-wrap { max-width: 860px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.cp-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.cp-btn { border: 0; border-radius: 10px; padding: 8px 12px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.cp-btn-ghost { background: #eef5f3; color: #14332e; }
.cp-btn-danger { background: #c0392b; color: #fff; }
.cp-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; box-shadow: 0 4px 18px rgba(14,124,107,.05); padding: 18px; }
.cp-meta { color: #5a736e; font-size: .9rem; line-height: 1.5; }
.cp-chip { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: .74rem; font-weight: 700; background: #eef5f3; color: #0e7c6b; margin-right: 6px; }
.cp-chip.pending { background: #fbf3e3; color: #854F0B; }
.cp-chip.approved { background: #e8f7f0; color: #0F6E56; }
.cp-chip.rejected, .cp-chip.suspended { background: #fdecea; color: #A32D2D; }
.cp-media { width: 100%; max-height: 420px; object-fit: contain; border-radius: 14px; border: 1px solid #d7e4e1; margin-bottom: 16px; background: #f7fbfa; }
.cp-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }
.cp-body { white-space: pre-wrap; line-height: 1.55; }
</style>

<div class="cp-wrap">
    @if(session('success'))
        <div class="cp-ok">{{ session('success') }}</div>
    @endif

    <div style="margin-bottom:14px;">
        <a class="cp-btn cp-btn-ghost" href="{{ route('superadmin.content.pending', ['filter' => 'pending']) }}">Back to content</a>
    </div>

    <article class="cp-card">
        @if($content->type === 'image' && $content->file_url)
            <img class="cp-media" src="{{ $content->file_url }}" alt="{{ $content->title }}">
        @elseif($content->type === 'video' && ($content->file_url || $content->video_url))
            <video class="cp-media" controls src="{{ $content->file_url ?: $content->video_url }}"></video>
        @elseif($content->file_url)
            <p style="margin:0 0 14px;">
                <a class="cp-btn cp-btn-ghost" href="{{ $content->file_url }}" target="_blank" rel="noopener">Open attachment</a>
            </p>
        @endif

        <h1 style="margin:0 0 8px;font-size:1.7rem;letter-spacing:-.02em;">{{ $content->title }}</h1>
        <div class="cp-meta" style="margin-bottom:10px;">
            {{ $content->creator->name ?? 'Unknown' }}
            · {{ ucfirst($content->type) }}
            @if($content->category) · {{ $content->category }} @endif
            · {{ optional($content->created_at)->format('M d, Y g:i A') }}
        </div>
        <div style="margin-bottom:14px;">
            @if($content->status === 'approved' && $content->approved_at)
                <span class="cp-chip approved">Approved {{ $content->approved_at->format('M d, Y') }}</span>
            @else
                <span class="cp-chip {{ $content->status }}">{{ ucfirst($content->status) }}</span>
            @endif
        </div>

        <div class="cp-body">{{ $content->body }}</div>

        <div class="cp-actions">
            @if($content->status === 'pending')
                <form method="POST" action="{{ route('superadmin.content.approve', $content) }}">
                    @csrf
                    <button type="submit" class="cp-btn">Approve</button>
                </form>
                <form method="POST" action="{{ route('superadmin.content.reject', $content) }}" onsubmit="return confirm('Reject this content?');">
                    @csrf
                    <button type="submit" class="cp-btn cp-btn-danger">Reject</button>
                </form>
            @endif
            <form method="POST" action="{{ route('superadmin.content.destroy', $content) }}" onsubmit="return confirm('Delete this content permanently? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="cp-btn cp-btn-danger">Delete</button>
            </form>
        </div>
    </article>
</div>
</x-layouts.app>
