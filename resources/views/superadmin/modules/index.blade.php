<x-layouts.app>
<style>
.mm-wrap { max-width: 980px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.mm-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #0e7c6b; }
.mm-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.mm-title { font-size: 1.85rem; margin: 4px 0 8px; letter-spacing: -.02em; }
.mm-sub { color: #5a736e; font-size: .95rem; margin: 0; line-height: 1.5; max-width: 58ch; }
.mm-ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.mm-err { border: 1px solid #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.mm-btn { border: 0; border-radius: 10px; padding: 8px 12px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.mm-btn-ghost { background: #eef5f3; color: #14332e; }
.mm-btn-danger { background: #c0392b; color: #fff; }
.mm-btn-sm { padding: 7px 10px; font-size: .85rem; }
.mm-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
.mm-filter { display: inline-flex; align-items: center; gap: 8px; padding: 8px 12px; border-radius: 999px; text-decoration: none; border: 1px solid #d7e4e1; background: #fff; color: #5a736e; font-size: .85rem; font-weight: 700; }
.mm-filter.active { background: #0e7c6b; border-color: #0e7c6b; color: #fff; }
.mm-filter span { min-width: 20px; text-align: center; padding: 1px 7px; border-radius: 999px; background: rgba(0,0,0,.06); font-size: .75rem; }
.mm-filter.active span { background: rgba(255,255,255,.22); }
.mm-list { display: grid; gap: 12px; }
.mm-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 16px 18px; display: grid; grid-template-columns: 1fr auto; gap: 14px; align-items: start; }
.mm-card-title { margin: 0 0 4px; font-size: 1.05rem; }
.mm-meta { color: #5a736e; font-size: .84rem; line-height: 1.45; }
.mm-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
.mm-chip { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: .74rem; font-weight: 700; background: #eef5f3; color: #0e7c6b; }
.mm-chip.draft { background: #fbf3e3; color: #854F0B; }
.mm-actions { display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
.mm-empty { background: #fff; border: 1px dashed #d7e4e1; border-radius: 16px; padding: 36px 20px; text-align: center; color: #5a736e; }
</style>

<div class="mm-wrap">
    <div class="mm-head">
        <div>
            <div class="mm-eyebrow">Super Admin</div>
            <h1 class="mm-title">Modules</h1>
            <p class="mm-sub">Separate from Content. Post modules for Guest, Working, Non-working, or Business audiences.</p>
        </div>
        <a class="mm-btn" href="{{ route('superadmin.modules.create') }}">Create module</a>
    </div>

    @if(session('success'))
        <div class="mm-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="mm-err">{{ session('error') }}</div>
    @endif

    <div class="mm-filters">
        @foreach(array_merge(['all' => 'All', 'published' => 'Published', 'draft' => 'Draft'], collect(\App\Models\MemberModule::audienceRoles())->mapWithKeys(fn ($r) => [$r => \App\Models\User::formatRoleLabel($r)])->all()) as $key => $label)
            <a class="mm-filter {{ ($filter ?? 'all') === $key ? 'active' : '' }}" href="{{ route('superadmin.modules.index', ['filter' => $key]) }}">
                {{ $label }} <span>{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    @if($modules->isEmpty())
        <div class="mm-empty">No modules yet. Create one for a specific role audience.</div>
    @else
        <div class="mm-list">
            @foreach($modules as $module)
                <article class="mm-card">
                    <div>
                        <h2 class="mm-card-title">
                            <a href="{{ route('superadmin.modules.show', $module) }}" style="color:inherit;text-decoration:none;">{{ $module->title }}</a>
                        </h2>
                        <div class="mm-meta">
                            {{ $module->creator->name ?? 'Unknown' }}
                            · {{ ucfirst($module->type) }}
                            · {{ $module->created_at->format('M d, Y g:i A') }}
                            · {{ $module->view_count }} views
                        </div>
                        <div class="mm-chips">
                            <span class="mm-chip {{ $module->is_published ? '' : 'draft' }}">{{ $module->is_published ? 'Published' : 'Draft' }}</span>
                            @foreach($module->targetRoles() as $role)
                                <span class="mm-chip">{{ \App\Models\User::formatRoleLabel($role) }}</span>
                            @endforeach
                        </div>
                        @if($module->description)
                            <p class="mm-meta" style="margin:10px 0 0;">{{ \Illuminate\Support\Str::limit(strip_tags($module->description), 140) }}</p>
                        @endif
                    </div>
                    <div class="mm-actions">
                        <a class="mm-btn mm-btn-ghost mm-btn-sm" href="{{ route('superadmin.modules.show', $module) }}">View</a>
                        <a class="mm-btn mm-btn-ghost mm-btn-sm" href="{{ route('superadmin.modules.edit', $module) }}">Edit</a>
                        <form method="POST" action="{{ route('superadmin.modules.destroy', $module) }}" onsubmit="return confirm('Delete this module?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="mm-btn mm-btn-danger mm-btn-sm">Delete</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
        <div style="margin-top:16px;">{{ $modules->links() }}</div>
    @endif
</div>
</x-layouts.app>
