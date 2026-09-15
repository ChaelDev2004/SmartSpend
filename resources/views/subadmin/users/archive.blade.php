@extends('layouts.sub-admin')

@section('title', 'Archived Users')
@section('icon', 'box-archive')
@section('subtitle', 'Restore accounts or permanently remove expired archives')

@section('header-actions')
    <a href="{{ route('subadmin.users.index') }}" class="btn-act sec" style="text-decoration:none;">
        <i class="fas fa-arrow-left"></i> Back to Users
    </a>
@endsection

@push('styles')
<style>
.arc-card {
    background: var(--surf); border: 1px solid var(--bdr);
    border-radius: 16px; box-shadow: var(--sh-sm); overflow: hidden; margin-bottom: 16px;
}
.arc-body { padding: 16px 18px; }
.arc-settings { display:flex; align-items:flex-end; gap:12px; flex-wrap:wrap; }
.arc-settings label {
    display:block; font-size:.67rem; font-weight:700; text-transform:uppercase;
    letter-spacing:.07em; color:var(--t3); margin-bottom:6px;
}
.arc-settings input {
    width:110px; background:var(--surf2); border:1px solid var(--bdr);
    border-radius:var(--rsm); padding:8px 12px; color:var(--t1); font-weight:700;
}
.arc-note { font-size:.8rem; color:var(--t2); margin-top:10px; }
.arc-table { width:100%; border-collapse:collapse; }
.arc-table th {
    text-align:left; font-size:.67rem; text-transform:uppercase; letter-spacing:.07em;
    color:var(--t3); padding:12px 16px; border-bottom:1px solid var(--bdr2); background:var(--surf2);
}
.arc-table td { padding:14px 16px; border-bottom:1px solid var(--bdr2); font-size:.85rem; color:var(--t1); vertical-align:middle; }
.arc-badge {
    display:inline-flex; align-items:center; gap:6px; border-radius:999px;
    padding:4px 10px; font-size:.72rem; font-weight:700;
    background:rgba(245,158,11,.12); color:#d97706;
}
.arc-empty { text-align:center; padding:48px 20px; color:var(--t2); }
.arc-actions { display:flex; gap:8px; flex-wrap:wrap; }
</style>
@endpush

@section('content')
@if(session('success'))
    <div class="arc-card" style="border-color:rgba(16,185,129,.35); background:rgba(16,185,129,.08);">
        <div class="arc-body">{{ session('success') }}</div>
    </div>
@endif
@if(session('error'))
    <div class="arc-card" style="border-color:rgba(239,68,68,.35); background:rgba(239,68,68,.08);">
        <div class="arc-body">{{ session('error') }}</div>
    </div>
@endif

<div class="arc-card">
    <div class="arc-body">
        <form method="POST" action="{{ route('subadmin.users.archive.settings') }}" class="arc-settings">
            @csrf
            <div>
                <label for="purge_after_days">Auto-delete after (days)</label>
                <input id="purge_after_days" type="number" min="1" max="365" name="purge_after_days"
                       value="{{ old('purge_after_days', $settings->purge_after_days) }}" required>
            </div>
            <button type="submit" class="btn-act pri" style="cursor:pointer;">
                <i class="fas fa-save"></i> Save retention
            </button>
        </form>
        <p class="arc-note">
            Archived inactive users stay here for {{ $days }} days, then are permanently deleted.
            If they log in before then, they return to User Management as active.
        </p>
    </div>
</div>

<div class="arc-card">
    <form method="GET" class="arc-body" style="display:flex; gap:10px; flex-wrap:wrap;">
        <input type="text" name="search" value="{{ request('search') }}" class="f-input"
               placeholder="Search archived users…" style="flex:1; min-width:180px;">
        <button class="btn-act pri" type="submit" style="cursor:pointer;">
            <i class="fas fa-search"></i> Search
        </button>
    </form>

    @if($users->isEmpty())
        <div class="arc-empty">
            <i class="fas fa-box-archive" style="font-size:2rem; color:var(--brand); margin-bottom:10px;"></i>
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
                                <span style="color:var(--t2); font-size:.8rem;">{{ $user->email }}</span>
                            </td>
                            <td>{{ ucfirst(str_replace('_', ' ', $user->role)) }}</td>
                            <td>
                                {{ $user->archived_at?->format('M d, Y') }}
                                @if($user->archivedBy)
                                    <div style="font-size:.72rem; color:var(--t3);">by {{ $user->archivedBy->name }}</div>
                                @endif
                            </td>
                            <td><span class="arc-badge"><i class="fas fa-clock"></i> {{ (int) $daysLeft }} days</span></td>
                            <td>
                                <div class="arc-actions">
                                    <form method="POST" action="{{ route('subadmin.users.restore', $user) }}">
                                        @csrf
                                        <button class="btn-act pri" type="submit" style="cursor:pointer;">
                                            <i class="fas fa-rotate-left"></i> Restore
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('subadmin.users.permanent-delete', $user) }}"
                                          onsubmit="return confirm('Permanently delete {{ addslashes($user->name) }}? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn-act" type="submit"
                                                style="background:#ef4444; color:#fff; cursor:pointer;">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="arc-body">{{ $users->links() }}</div>
    @endif
</div>
@endsection
