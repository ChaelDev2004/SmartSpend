<x-layouts.app>
<style>
.mm-wrap { max-width: 860px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.mm-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.mm-btn { border: 0; border-radius: 10px; padding: 8px 12px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.mm-btn-ghost { background: #eef5f3; color: #14332e; }
.mm-btn-danger { background: #c0392b; color: #fff; }
.mm-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 18px; }
.mm-meta { color: #5a736e; font-size: .9rem; line-height: 1.5; }
.mm-chip { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: .74rem; font-weight: 700; background: #eef5f3; color: #0e7c6b; margin-right: 6px; }
.mm-chip.draft { background: #fbf3e3; color: #854F0B; }
.mm-media { width: 100%; max-height: 420px; object-fit: contain; border-radius: 14px; border: 1px solid #d7e4e1; margin-bottom: 16px; background: #f7fbfa; }
.mm-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }
.mm-body { white-space: pre-wrap; line-height: 1.55; }
</style>

<div class="mm-wrap">
    @if(session('success'))
        <div class="mm-ok">{{ session('success') }}</div>
    @endif

    <div style="margin-bottom:14px;">
        <a class="mm-btn mm-btn-ghost" href="{{ route('superadmin.modules.index') }}">Back to modules</a>
    </div>

    <article class="mm-card">
        @if($module->type === 'image' && $module->file_url)
            <img class="mm-media" src="{{ $module->file_url }}" alt="{{ $module->title }}">
        @elseif($module->type === 'video' && ($module->file_url || $module->video_url))
            <video class="mm-media" controls src="{{ $module->file_url ?: $module->video_url }}"></video>
        @elseif($module->file_url)
            <p style="margin:0 0 14px;">
                <a class="mm-btn mm-btn-ghost" href="{{ $module->file_url }}" target="_blank" rel="noopener">Open attachment</a>
            </p>
        @endif

        <h1 style="margin:0 0 8px;font-size:1.7rem;letter-spacing:-.02em;">{{ $module->title }}</h1>
        <div class="mm-meta" style="margin-bottom:10px;">
            {{ $module->creator->name ?? 'Unknown' }}
            · {{ ucfirst($module->type) }}
            · {{ optional($module->created_at)->format('M d, Y g:i A') }}
            · {{ $module->view_count }} views
        </div>
        <div style="margin-bottom:14px;">
            <span class="mm-chip {{ $module->is_published ? '' : 'draft' }}">{{ $module->is_published ? 'Published' : 'Draft' }}</span>
            @foreach($module->targetRoles() as $role)
                <span class="mm-chip">{{ \App\Models\User::formatRoleLabel($role) }}</span>
            @endforeach
        </div>

        <div class="mm-body">{{ $module->description }}</div>

        <div class="mm-actions">
            <a class="mm-btn" href="{{ route('superadmin.modules.edit', $module) }}">Edit</a>
            <form method="POST" action="{{ route('superadmin.modules.destroy', $module) }}" onsubmit="return confirm('Delete this module?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="mm-btn mm-btn-danger">Delete</button>
            </form>
        </div>
    </article>
</div>
</x-layouts.app>
