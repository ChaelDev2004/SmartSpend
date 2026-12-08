<x-layouts.app>
@php
    $purgeRoute = route('superadmin.users.archive.settings');
    $restoreRouteName = 'superadmin.users.restore';
    $permanentRouteName = 'superadmin.users.permanent-delete';
    $backRoute = route('user-management');
@endphp

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;display=swap">
<style>
:root {
    --arc-bg: #f3f7f6;
    --arc-surf: #fff;
    --arc-bdr: #d7e4e1;
    --arc-t1: #14332e;
    --arc-t2: #5a736e;
    --arc-brand: #0e7c6b;
    --arc-brand-dark: #0b5f52;
    --arc-warn: #b8620a;
    --arc-danger: #c0392b;
}
.arc-wrap { max-width: 1100px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: var(--arc-t1); }
.arc-head { display:flex; justify-content:space-between; align-items:flex-end; gap:16px; flex-wrap:wrap; margin-bottom:22px; }
.arc-eyebrow { font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color: var(--arc-brand); }
.arc-title { font-family: Fraunces, serif; font-size:1.85rem; margin:4px 0 0; letter-spacing:-.02em; }
.arc-sub { color:var(--arc-t2); font-size:.9rem; margin-top:6px; }
.arc-actions { display:flex; gap:10px; flex-wrap:wrap; }
.arc-btn { display:inline-flex; align-items:center; gap:8px; border-radius:10px; padding:10px 14px; font-size:.85rem; font-weight:700; text-decoration:none; border:1.5px solid var(--arc-bdr); background:#fff; color:var(--arc-t1); cursor:pointer; }
.arc-btn-primary { background:var(--arc-brand); border-color:var(--arc-brand); color:#fff; }
.arc-btn-primary:hover { background:var(--arc-brand-dark); color:#fff; }
.arc-btn-danger { background:var(--arc-danger); border-color:var(--arc-danger); color:#fff; }
.arc-card { background:var(--arc-surf); border:1px solid var(--arc-bdr); border-radius:16px; box-shadow:0 4px 18px rgba(14,124,107,.06); overflow:hidden; margin-bottom:18px; }
.arc-card-body { padding:18px 20px; }
.arc-settings { display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; }
.arc-settings label { display:block; font-size:.75rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--arc-t2); margin-bottom:6px; }
.arc-settings input { width:110px; border:1.5px solid var(--arc-bdr); border-radius:10px; padding:10px 12px; font-size:.95rem; font-weight:700; }
.arc-note { font-size:.82rem; color:var(--arc-t2); margin-top:10px; }
.arc-table { width:100%; border-collapse:collapse; }
.arc-table th { text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:var(--arc-t2); padding:12px 16px; border-bottom:1px solid var(--arc-bdr); background:#f8fbfa; }
.arc-table td { padding:14px 16px; border-bottom:1px solid #eef4f2; vertical-align:middle; font-size:.9rem; }
.arc-badge { display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:4px 10px; font-size:.75rem; font-weight:700; background:rgba(184,98,10,.1); color:var(--arc-warn); }
.arc-empty { text-align:center; padding:48px 20px; color:var(--arc-t2); }
.arc-row-actions { display:flex; gap:8px; flex-wrap:wrap; }
</style>

<div class="arc-wrap">
    <div class="arc-head">
        <div>
            <div class="arc-eyebrow">User archive</div>
            <h1 class="arc-title">Archived Users</h1>
            <p class="arc-sub">Inactive users moved here. They auto-restore and activate if they log in again. After {{ $days }} days they are permanently removed.</p>
        </div>
        <div class="arc-actions">
            <a href="{{ $backRoute }}" class="arc-btn"><i class="fas fa-arrow-left"></i> Back to users</a>
        </div>
    </div>

    @if(session('success'))
        <div class="arc-card" style="border-color:#9dcdb5; background:#eaf4ef;"><div class="arc-card-body">{{ session('success') }}</div></div>
    @endif
    @if(session('error'))
        <div class="arc-card" style="border-color:#e8aaaa; background:#fcecea;"><div class="arc-card-body">{{ session('error') }}</div></div>
    @endif

    <div class="arc-card">
        <div class="arc-card-body">
            <form method="POST" action="{{ $purgeRoute }}" class="arc-settings">
                @csrf
                <div>
                    <label for="purge_after_days">Auto-delete after (days)</label>
                    <input id="purge_after_days" type="number" min="1" max="365" name="purge_after_days" value="{{ old('purge_after_days', $settings->purge_after_days) }}" required>
                </div>
                <button type="submit" class="arc-btn arc-btn-primary"><i class="fas fa-save"></i> Save retention</button>
            </form>
            <p class="arc-note">Archived accounts older than this setting are permanently deleted daily at 02:00.</p>
        </div>
    </div>

    <div class="arc-card">
        <form method="GET" class="arc-card-body" style="display:flex; gap:10px; flex-wrap:wrap;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search archived users…" style="flex:1; min-width:180px; border:1.5px solid var(--arc-bdr); border-radius:10px; padding:10px 12px;">
            <button class="arc-btn arc-btn-primary" type="submit"><i class="fas fa-search"></i> Search</button>
        </form>

        @if($users->isEmpty())
            <div class="arc-empty">
                <i class="fas fa-box-archive" style="font-size:2rem; color:var(--arc-brand); margin-bottom:10px;"></i>
                <div>No archived users</div>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table class="arc-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Archived</th>
                            <th>Purge in</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            @php
                                $purgeAt = $user->archived_at?->copy()->addDays($days);
                                $daysLeft = $purgeAt ? max(0, now()->diffInDays($purgeAt, false)) : 0;
                            @endphp
                            <tr>
                                <td>
                                    <strong>{{ $user->name }}</strong><br>
                                    <span style="color:var(--arc-t2); font-size:.82rem;">{{ $user->email }}</span>
                                </td>
                                <td>{{ $user->role_label }}</td>
                                <td>
                                    {{ $user->archived_at?->format('M d, Y') }}
                                    @if($user->archivedBy)
                                        <div style="font-size:.75rem; color:var(--arc-t2);">by {{ $user->archivedBy->name }}</div>
                                    @endif
                                </td>
                                <td><span class="arc-badge"><i class="fas fa-clock"></i> {{ (int) $daysLeft }} days</span></td>
                                <td>
                                    <div class="arc-row-actions">
                                        <form method="POST" action="{{ route($restoreRouteName, $user) }}">
                                            @csrf
                                            <button class="arc-btn arc-btn-primary" type="submit"><i class="fas fa-rotate-left"></i> Restore</button>
                                        </form>
                                        <form method="POST" action="{{ route($permanentRouteName, $user) }}" onsubmit="return confirm('Permanently delete {{ addslashes($user->name) }}? This cannot be undone.')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="arc-btn arc-btn-danger" type="submit"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="arc-card-body">{{ $users->links() }}</div>
        @endif
    </div>
</div>
</x-layouts.app>
