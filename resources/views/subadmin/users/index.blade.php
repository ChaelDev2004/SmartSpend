@extends('layouts.sub-admin')

@section('title', 'User Management')
@section('icon', 'users')
@section('subtitle', 'Manage accounts, roles and permissions')

{{-- ═══════════════════════════════════════
     HEADER ACTIONS
═══════════════════════════════════════ --}}
@section('header-actions')
    <a href="{{ route('subadmin.users.archive') }}" class="btn-act sec" style="text-decoration:none;">
        <i class="fas fa-box-archive"></i> Archive
        @if(($archivedUsersCount ?? 0) > 0)
            <span style="background:rgba(14,124,107,.12); color:#0e7c6b; border-radius:999px; padding:2px 8px; font-size:.72rem; font-weight:800;">{{ $archivedUsersCount }}</span>
        @endif
    </a>
    <a href="{{ route('subadmin.users.create') }}" class="btn-act pri" style="text-decoration:none;">
        <i class="fas fa-user-plus"></i> Add User
    </a>
    <a href="{{ route('subadmin.users.export') }}" class="btn-act sec" style="text-decoration:none;">
        <i class="fas fa-file-csv"></i> Export CSV
    </a>
    <button onclick="showImportModal()" class="btn-act sec" style="text-decoration:none;">
        <i class="fas fa-upload"></i> Import Users
    </button>
@endsection

{{-- ═══════════════════════════════════════
     PAGE STYLES
═══════════════════════════════════════ --}}
@push('styles')
<style>
/* ── Stagger reveal ── */
@keyframes fadeUp {
    from { opacity:0; transform:translateY(14px); }
    to   { opacity:1; transform:translateY(0); }
}
.rv { opacity:0; animation:fadeUp .38s cubic-bezier(.4,0,.2,1) forwards; }
.d1{animation-delay:.04s}.d2{animation-delay:.08s}
.d3{animation-delay:.12s}.d4{animation-delay:.16s}

/* ── KPI strip ── */
.um-kpis {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px; margin-bottom: 20px;
}
@media(max-width:991px){ .um-kpis{ grid-template-columns:repeat(2,1fr); } }
@media(max-width:499px){ .um-kpis{ grid-template-columns:1fr; } }

.umk {
    background: var(--surf); border: 1px solid var(--bdr);
    border-radius: 14px; padding: 16px 18px;
    box-shadow: var(--sh-xs);
    display: flex; align-items: center; gap: 14px;
    position: relative; overflow: hidden;
    transition: transform .2s var(--ease), box-shadow .2s var(--ease),
                background .28s, border-color .28s;
}
.umk:hover { transform:translateY(-2px); box-shadow:var(--sh-sm); }
.umk::after {
    content:''; position:absolute; bottom:0; left:0; right:0;
    height:3px; border-radius:99px;
}
.umk-0::after{background:#6366f1;} .umk-1::after{background:#10b981;}
.umk-2::after{background:#ef4444;} .umk-3::after{background:#0ea5e9;}

.umk-icon {
    width:44px; height:44px; border-radius:12px;
    display:flex; align-items:center; justify-content:center;
    font-size:1.05rem; flex-shrink:0;
}
.umk-0 .umk-icon { background:rgba(99,102,241,.1);  color:#6366f1; }
.umk-1 .umk-icon { background:rgba(16,185,129,.1);  color:#10b981; }
.umk-2 .umk-icon { background:rgba(239,68,68,.1);   color:#ef4444; }
.umk-3 .umk-icon { background:rgba(14,165,233,.1);  color:#0ea5e9; }
[data-theme="dark"] .umk-0 .umk-icon { background:rgba(99,102,241,.2); }
[data-theme="dark"] .umk-1 .umk-icon { background:rgba(16,185,129,.2); }
[data-theme="dark"] .umk-2 .umk-icon { background:rgba(239,68,68,.2);  }
[data-theme="dark"] .umk-3 .umk-icon { background:rgba(14,165,233,.2); }

.umk-val  { font-family:'Sora',sans-serif; font-size:1.6rem; font-weight:800; color:var(--t1); line-height:1; letter-spacing:-1px; }
.umk-lbl  { font-size:.67rem; font-weight:700; text-transform:uppercase; letter-spacing:.07em; color:var(--t3); margin-top:3px; }
.umk-ghost {
    position:absolute; right:12px; top:8px;
    font-family:'Sora',sans-serif; font-size:3rem; font-weight:900;
    color:var(--t1); opacity:.04; pointer-events:none; user-select:none;
}

/* ── Filter card ── */
.filter-card {
    background:var(--surf); border:1px solid var(--bdr);
    border-radius:14px; padding:14px 18px; margin-bottom:16px;
    box-shadow:var(--sh-xs);
    transition:background .28s, border-color .28s;
}
.filter-card form { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.f-input {
    background:var(--surf2); border:1px solid var(--bdr);
    border-radius:var(--rsm); padding:8px 12px;
    font-size:.83rem; color:var(--t1); outline:none;
    font-family:'DM Sans',sans-serif;
    transition:border-color .15s, background .28s, color .28s;
    flex:1; min-width:150px;
}
.f-input:focus { border-color:var(--brand); background:var(--surf); }
.f-input::placeholder { color:var(--t3); }
.f-select {
    background:var(--surf2); border:1px solid var(--bdr);
    border-radius:var(--rsm); padding:8px 10px;
    font-size:.83rem; color:var(--t1); outline:none;
    font-family:'DM Sans',sans-serif; cursor:pointer;
    transition:border-color .15s, background .28s, color .28s;
}
.f-select:focus { border-color:var(--brand); }

/* ── Main card ── */
.um-card {
    background:var(--surf); border:1px solid var(--bdr);
    border-radius:16px; box-shadow:var(--sh-sm); overflow:hidden;
    transition:background .28s, border-color .28s;
}
.um-card-head {
    padding:13px 18px;
    border-bottom:1px solid var(--bdr2);
    background:var(--surf2);
    display:flex; align-items:center; justify-content:space-between;
    flex-wrap:wrap; gap:10px;
    transition:background .28s, border-color .28s;
}
.um-card-head h6 {
    font-family:'Sora',sans-serif; font-size:.88rem; font-weight:700;
    color:var(--t1); margin:0; transition:color .28s;
}

/* ── Table ── */
.um-table { width:100%; border-collapse:separate; border-spacing:0; }
.um-table thead th {
    font-size:.63rem; font-weight:700; text-transform:uppercase;
    letter-spacing:.08em; color:var(--t3);
    padding:.7rem 1rem; background:var(--surf2);
    border-bottom:1px solid var(--bdr); white-space:nowrap;
    transition:background .28s, color .28s, border-color .28s;
}
.um-table tbody td {
    padding:.85rem 1rem; font-size:.84rem; color:var(--t1);
    border-top:1px solid var(--bdr2); vertical-align:middle;
    transition:background .12s, color .28s;
}
.um-table tbody tr:hover td { background:var(--surf2); }

/* ── Avatar ── */
.um-av {
    width:36px; height:36px; border-radius:50%;
    display:flex; align-items:center; justify-content:center;
    font-family:'Sora',sans-serif; font-weight:700; font-size:.8rem;
    color:#fff; overflow:hidden; flex-shrink:0;
    background:linear-gradient(135deg,var(--brand),var(--brand-lt));
}
.um-av img { width:100%; height:100%; object-fit:cover; }

/* ── Role chip ── */
.role-chip {
    font-size:.62rem; font-weight:700; padding:3px 9px;
    border-radius:99px; display:inline-block;
    text-transform:capitalize; white-space:nowrap;
}
.rc-admin  { background:rgba(99,102,241,.1);  color:#6366f1; border:1px solid rgba(99,102,241,.2); }
.rc-student{ background:rgba(16,185,129,.1);  color:#10b981; border:1px solid rgba(16,185,129,.2); }
.rc-working{ background:rgba(14,165,233,.1);  color:#0ea5e9; border:1px solid rgba(14,165,233,.2); }
.rc-franc  { background:rgba(245,158,11,.1);  color:#f59e0b; border:1px solid rgba(245,158,11,.2); }
.rc-guest  { background:rgba(107,114,128,.1); color:#6b7280; border:1px solid rgba(107,114,128,.2); }
.rc-other  { background:rgba(139,92,246,.1);  color:#8b5cf6; border:1px solid rgba(139,92,246,.2); }

/* ── Status pill ── */
.status-pill {
    display:inline-flex; align-items:center; gap:5px;
    font-size:.65rem; font-weight:700; padding:3px 9px;
    border-radius:99px;
    transition:background .2s, color .2s;
}
.status-pill::before { content:''; width:6px; height:6px; border-radius:50%; }
.sp-active   { background:rgba(16,185,129,.1); color:#10b981; } .sp-active::before   { background:#10b981; }
.sp-inactive { background:rgba(239,68,68,.1);  color:#ef4444; } .sp-inactive::before { background:#ef4444; }
.sp-pending  { background:rgba(245,158,11,.1); color:#f59e0b; } .sp-pending::before  { background:#f59e0b; }
.sp-suspended{ background:rgba(139,92,246,.1); color:#8b5cf6; } .sp-suspended::before{ background:#8b5cf6; }

/* ── Action buttons ── */
.act-grp { display:flex; align-items:center; gap:5px; }
.ab {
    width:30px; height:30px; border-radius:8px; border:none; cursor:pointer;
    display:flex; align-items:center; justify-content:center;
    font-size:.75rem; text-decoration:none;
    transition:all .15s var(--ease);
}
.ab-view  { background:rgba(59,130,246,.1);  color:#3b82f6; } .ab-view:hover  { background:#3b82f6; color:#fff; }
.ab-edit  { background:rgba(245,158,11,.1);  color:#f59e0b; } .ab-edit:hover  { background:#f59e0b; color:#fff; }
.ab-on    { background:rgba(16,185,129,.1);  color:#10b981; } .ab-on:hover    { background:#10b981; color:#fff; }
.ab-off   { background:rgba(107,114,128,.1); color:#6b7280; } .ab-off:hover   { background:#6b7280; color:#fff; }
.ab-suspend { background:rgba(139,92,246,.1); color:#8b5cf6; } .ab-suspend:hover { background:#8b5cf6; color:#fff; }
.ab-del   { background:rgba(239,68,68,.1);   color:#ef4444; } .ab-del:hover   { background:#ef4444; color:#fff; }
.ab.loading { opacity:.5; pointer-events:none; }
.ab.loading i { animation:spin .6s linear infinite; }
@keyframes spin { to { transform:rotate(360deg); } }

/* ── Bulk bar ── */
.bulk-bar   { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.bulk-select {
    background:var(--surf); border:1px solid var(--bdr);
    border-radius:var(--rsm); padding:5px 10px;
    font-size:.8rem; color:var(--t1); outline:none;
    font-family:'DM Sans',sans-serif; cursor:pointer;
}
.results-count { font-size:.78rem; color:var(--t3); font-weight:500; }
input[type="checkbox"] { width:15px; height:15px; accent-color:var(--brand); cursor:pointer; }

/* ── Empty state ── */
.um-empty { padding:48px 24px; text-align:center; }
.um-empty i  { font-size:2.5rem; color:var(--t3); margin-bottom:12px; display:block; }
.um-empty h5 { font-family:'Sora',sans-serif; font-size:1rem; font-weight:700; color:var(--t1); margin:0 0 6px; }
.um-empty p  { font-size:.83rem; color:var(--t3); margin:0; }

/* ── Pagination ── */
.pagination .page-link {
    border-radius:var(--rsm) !important; margin:0 2px;
    border:1px solid var(--bdr); color:var(--t1);
    background:var(--surf); font-size:.82rem; font-weight:500;
    transition:all .15s;
}
.pagination .page-link:hover { background:var(--brand); color:#fff; border-color:var(--brand); }
.pagination .page-item.active .page-link { background:var(--brand); border-color:var(--brand); color:#fff; }

/* ── Modals ── */
#deleteModal, #importModal {
    display:none; position:fixed; inset:0;
    background:rgba(0,0,0,.5); backdrop-filter:blur(4px);
    z-index:2000; align-items:center; justify-content:center;
}

.modal-content {
    background:var(--surf); border:1px solid var(--bdr);
    border-radius:18px; padding:28px 32px;
    max-width:520px; width:90%; box-shadow:var(--sh-xl);
    animation:fadeUp .2s var(--ease);
}

/* ── Toast ── */
#umToast {
    position:fixed; bottom:22px; right:22px; z-index:9999;
    min-width:260px; border-radius:12px; overflow:hidden;
    box-shadow:var(--sh-lg); display:none;
    animation:toastIn .22s var(--ease);
}
@keyframes toastIn { from{opacity:0;transform:translateY(10px)} to{opacity:1;transform:none} }
.ut-head { display:flex; align-items:center; gap:8px; padding:10px 14px; font-size:.82rem; font-weight:700; }
.ut-ok   { background:rgba(16,185,129,.15); color:#10b981; }
.ut-err  { background:rgba(239,68,68,.15);  color:#ef4444; }
.ut-warn { background:rgba(245,158,11,.15); color:#f59e0b; }
.ut-info { background:rgba(59,130,246,.15); color:#3b82f6; }
.ut-body { padding:8px 14px; font-size:.8rem; color:var(--t2); background:var(--surf); border:1px solid var(--bdr); border-top:none; }

/* Import file input */
.file-input {
    border:2px dashed var(--bdr);
    border-radius:12px; padding:20px;
    text-align:center; cursor:pointer;
    transition:all .2s;
}
.file-input:hover { border-color:var(--brand); background:rgba(99,102,241,.05); }

.um-faculty-tabs {
    display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px;
}
.um-faculty-tab {
    display:inline-flex; align-items:center; gap:8px;
    padding:8px 14px; border-radius:999px;
    border:1px solid var(--bdr); background:var(--surf);
    color:var(--t2); text-decoration:none; font-size:.8rem; font-weight:700;
}
.um-faculty-tab:hover { border-color:var(--brand); color:var(--brand); }
.um-faculty-tab.active { background:var(--brand); border-color:var(--brand); color:#fff; }
.um-faculty-count {
    min-width:20px; height:20px; padding:0 6px; border-radius:999px;
    display:inline-flex; align-items:center; justify-content:center;
    font-size:.7rem; background:rgba(0,0,0,.06);
}
.um-faculty-tab.active .um-faculty-count { background:rgba(255,255,255,.2); }
.um-login-pill {
    display:inline-flex; padding:3px 9px; border-radius:999px;
    font-size:.72rem; font-weight:700;
}
.um-login-pill.yes { background:rgba(16,185,129,.12); color:#059669; }
.um-login-pill.no { background:rgba(239,68,68,.12); color:#dc2626; }
</style>
@endpush

{{-- ═══════════════════════════════════════
     CONTENT
═══════════════════════════════════════ --}}
@section('content')

{{-- KPI strip --}}
<div class="um-kpis rv d1">
    <div class="umk umk-0">
        <div class="umk-icon"><i class="fas fa-users"></i></div>
        <div>
            <div class="umk-val">{{ $totalUsers }}</div>
            <div class="umk-lbl">Total Users</div>
        </div>
        <div class="umk-ghost">{{ $totalUsers }}</div>
    </div>
    <div class="umk umk-1">
        <div class="umk-icon"><i class="fas fa-user-check"></i></div>
        <div>
            <div class="umk-val">{{ $activeUsers }}</div>
            <div class="umk-lbl">Active</div>
        </div>
        <div class="umk-ghost">{{ $activeUsers }}</div>
    </div>
    <div class="umk umk-2">
        <div class="umk-icon"><i class="fas fa-user-xmark"></i></div>
        <div>
            <div class="umk-val">{{ $inactiveUsers }}</div>
            <div class="umk-lbl">Inactive</div>
        </div>
        <div class="umk-ghost">{{ $inactiveUsers }}</div>
    </div>
    <div class="umk umk-3">
        <div class="umk-icon"><i class="fas fa-user-shield"></i></div>
        <div>
            <div class="umk-val">{{ $roleCounts['sub_admin'] ?? 0 }}</div>
            <div class="umk-lbl">Admins</div>
        </div>
        <div class="umk-ghost">{{ $roleCounts['sub_admin'] ?? 0 }}</div>
    </div>
</div>

@php
    $facultyGroups = $facultyGroups ?? \App\Models\User::facultyGroups();
    $facultyCounts = $facultyCounts ?? [];
    $facultyKey = $facultyKey ?? request('faculty');
@endphp

{{-- Faculty tabs --}}
<div class="um-faculty-tabs rv d2">
    <a href="{{ route('subadmin.users.index') }}" class="um-faculty-tab {{ empty($facultyKey) ? 'active' : '' }}">
        All faculty
        <span class="um-faculty-count">{{ array_sum($facultyCounts) ?: $totalUsers }}</span>
    </a>
    @foreach($facultyGroups as $key => $group)
        <a href="{{ route('subadmin.users.index', ['faculty' => $key]) }}"
           class="um-faculty-tab {{ ($facultyKey ?? '') === $key ? 'active' : '' }}">
            {{ $group['label'] }}
            <span class="um-faculty-count">{{ $facultyCounts[$key] ?? 0 }}</span>
        </a>
    @endforeach
</div>

{{-- Filter bar --}}
<div class="filter-card rv d2">
    <form action="{{ route('subadmin.users.index') }}" method="GET">
        @if(!empty($facultyKey))
            <input type="hidden" name="faculty" value="{{ $facultyKey }}">
        @endif
        <i class="fas fa-search" style="color:var(--t3); font-size:.82rem; flex-shrink:0;"></i>

        <input type="text" name="search" class="f-input"
               placeholder="Search by name, email, ID…"
               value="{{ request('search') }}">

        <select name="status" class="f-select">
            <option value="">All Status</option>
            <option value="active"   {{ request('status') == 'active'   ? 'selected' : '' }}>Active</option>
            <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
            <option value="pending"  {{ request('status') == 'pending'  ? 'selected' : '' }}>Pending</option>
            <option value="suspended"{{ request('status') == 'suspended'? 'selected' : '' }}>Suspended</option>
        </select>

        <button type="submit" class="btn-act pri" style="white-space:nowrap;">
            <i class="fas fa-filter"></i> Filter
        </button>

        @if(request()->hasAny(['search','faculty','status']))
            <a href="{{ route('subadmin.users.index') }}" class="btn-act sec"
               style="text-decoration:none; white-space:nowrap;">
                <i class="fas fa-rotate-left"></i> Clear
            </a>
        @endif
    </form>
</div>

{{-- Users table --}}
<div class="um-card rv d3">
    <div class="um-card-head">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h6>
                <i class="fas fa-users" style="color:var(--brand); margin-right:6px;"></i>
                {{ !empty($facultyKey) && isset($facultyGroups[$facultyKey]) ? $facultyGroups[$facultyKey]['label'] : 'All Faculty' }}
            </h6>
            <span class="results-count">
                {{ $users->total() }} {{ Str::plural('user', $users->total()) }}
                @if(request()->hasAny(['search','faculty','status']))
                    <span style="color:var(--brand);">(filtered)</span>
                @endif
            </span>
        </div>

        <div class="bulk-bar">
            <select id="bulkAction" class="bulk-select">
                <option value="">Bulk Actions</option>
                <option value="activate">Activate Selected</option>
                <option value="deactivate">Deactivate Selected</option>
                <option value="suspend">Suspend Selected</option>
                <option value="archive">Archive Selected</option>
            </select>
            <button type="button" id="applyBulk" class="btn-act pri"
                    style="padding:6px 12px; font-size:.78rem;">
                <i class="fas fa-bolt"></i> Apply
            </button>
            <span id="selectedCount" style="font-size:.75rem; color:var(--t3); display:none;">
                <span id="selNum">0</span> selected
            </span>
        </div>
    </div>

    @if($users->count() > 0)
        <div style="overflow-x:auto;">
            <table class="um-table" id="usersTable">
                <thead>
                    <tr>
                        <th style="width:42px; padding-left:18px;">
                            <input type="checkbox" id="selectAll" title="Select all">
                        </th>
                        <th>User</th>
                        <th>Role</th>
                        <th>ID / Email</th>
                        <th>Logged today</th>
                        <th>Login history</th>
                        <th>Status</th>
                        <th style="text-align:right; padding-right:18px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    <tr id="user-row-{{ $user->id }}">

                        <td style="padding-left:18px;">
                            <input type="checkbox" class="user-cb" value="{{ $user->id }}">
                        </td>

                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <div class="um-av">
                                    @if($user->profile_image)
                                        <img src="{{ asset('storage/'.$user->profile_image) }}"
                                             alt="{{ $user->name }}">
                                    @else
                                        {{ strtoupper(substr($user->name,0,1)) }}
                                    @endif
                                </div>
                                <div>
                                    <div style="font-weight:700; font-size:.84rem; color:var(--t1); line-height:1.2;">
                                        {{ $user->name }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            @php
                                $rc = match($user->role) {
                                    'sub_admin'         => 'rc-admin',
                                    'cbma_student'      => 'rc-student',
                                    'working'           => 'rc-working',
                                    'guest'             => 'rc-guest',
                                    default             => 'rc-other',
                                };
                            @endphp
                            <span class="role-chip {{ $rc }}">
                                {{ $user->role_label }}
                            </span>
                        </td>

                        <td>
                            <div style="font-size:.83rem; color:var(--t1); font-weight:500;">
                                {{ $user->student_id ?? $user->employee_id ?? '—' }}
                            </div>
                            <div style="font-size:.72rem; color:var(--t3);">{{ $user->email }}</div>
                        </td>

                        <td>
                            @if($user->loggedInToday())
                                <span class="um-login-pill yes">Yes</span>
                            @else
                                <span class="um-login-pill no">No</span>
                            @endif
                        </td>

                        <td>
                            @if($user->last_login_at)
                                <div style="font-size:.83rem; color:var(--t1); font-weight:600;">
                                    {{ $user->last_login_at->format('M d, Y') }}
                                </div>
                                <div style="font-size:.72rem; color:var(--t3);">
                                    {{ $user->last_login_at->format('h:i A') }}
                                </div>
                            @else
                                <div style="font-size:.83rem; color:var(--t3);">Never</div>
                            @endif
                        </td>

                        <td>
                            @php
                                $statusClass = match($user->status) {
                                    'active' => 'sp-active',
                                    'inactive' => 'sp-inactive',
                                    'pending' => 'sp-pending',
                                    'suspended' => 'sp-suspended',
                                    default => 'sp-inactive'
                                };
                                $statusText = match($user->status) {
                                    'active' => 'Active',
                                    'inactive' => 'Inactive',
                                    'pending' => 'Pending',
                                    'suspended' => 'Suspended',
                                    default => 'Unknown'
                                };
                            @endphp
                            <span class="status-pill {{ $statusClass }}"
                                  id="status-badge-{{ $user->id }}">
                                {{ $statusText }}
                            </span>
                        </td>

                        <td style="text-align:right; padding-right:14px;">
                            <div class="act-grp" style="justify-content:flex-end;">

                                <a href="{{ route('subadmin.users.show', $user->id) }}"
                                   class="ab ab-view" title="View profile">
                                    <i class="fas fa-eye"></i>
                                </a>

                                <a href="{{ route('subadmin.users.edit', $user->id) }}"
                                   class="ab ab-edit" title="Edit user">
                                    <i class="fas fa-pen"></i>
                                </a>

                                {{-- Toggle status button based on current status --}}
                                @if($user->status === 'active')
                                    <button type="button"
                                            class="ab ab-off toggle-status-btn"
                                            data-user-id="{{ $user->id }}"
                                            data-current-status="active"
                                            data-new-status="inactive"
                                            data-user-name="{{ addslashes($user->name) }}"
                                            data-url="{{ url('subadmin/users/'.$user->id.'/update-status') }}"
                                            title="Deactivate user">
                                        <i class="fas fa-ban"></i>
                                    </button>
                                @elseif($user->status === 'inactive')
                                    <button type="button"
                                            class="ab ab-on toggle-status-btn"
                                            data-user-id="{{ $user->id }}"
                                            data-current-status="inactive"
                                            data-new-status="active"
                                            data-user-name="{{ addslashes($user->name) }}"
                                            data-url="{{ url('subadmin/users/'.$user->id.'/update-status') }}"
                                            title="Activate user">
                                        <i class="fas fa-check"></i>
                                    </button>
                                @endif

                                @if($user->status !== 'suspended')
                                    <button type="button"
                                            class="ab ab-suspend suspend-user-btn"
                                            data-user-id="{{ $user->id }}"
                                            data-user-name="{{ addslashes($user->name) }}"
                                            data-url="{{ url('subadmin/users/'.$user->id.'/suspend') }}"
                                            title="Suspend user">
                                        <i class="fas fa-pause-circle"></i>
                                    </button>
                                @endif

                                @php
                                    $canArchive = ($user->is_active === false) || (($user->status ?? 'active') === 'inactive');
                                @endphp
                                @if($canArchive && $user->id !== auth()->id())
                                    <button type="button"
                                            class="ab ab-del delete-user-btn"
                                            data-user-id="{{ $user->id }}"
                                            data-user-name="{{ addslashes($user->name) }}"
                                            data-url="{{ route('subadmin.users.delete', $user->id) }}"
                                            title="Archive user">
                                        <i class="fas fa-box-archive"></i>
                                    </button>
                                @else
                                    <button type="button"
                                            class="ab ab-del"
                                            disabled
                                            title="{{ $user->id === auth()->id() ? 'Cannot archive yourself' : 'Deactivate user before archiving' }}"
                                            style="opacity:.45; cursor:not-allowed;">
                                        <i class="fas fa-box-archive"></i>
                                    </button>
                                @endif

                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="padding:14px 18px; border-top:1px solid var(--bdr2);">
            {{ $users->appends(request()->query())->links() }}
        </div>

    @else
        <div class="um-empty">
            <i class="fas fa-users-slash"></i>
            <h5>No users found</h5>
            <p>
                @if(request()->hasAny(['search','faculty','status']))
                    Try adjusting your search or filter criteria.
                @else
                    Get started by adding your first user.
                @endif
            </p>
            @if(!request()->hasAny(['search','faculty','status']))
                <a href="{{ route('subadmin.users.create') }}" class="btn-act pri"
                   style="text-decoration:none; display:inline-flex; margin-top:14px;">
                    <i class="fas fa-user-plus"></i> Add User
                </a>
            @endif
        </div>
    @endif
</div>

{{-- Archive confirmation modal --}}
<div id="deleteModal">
    <div class="modal-content">
        <div style="width:52px; height:52px; border-radius:14px; background:rgba(14,124,107,.1);
                    display:flex; align-items:center; justify-content:center; margin-bottom:16px;">
            <i class="fas fa-box-archive" style="color:#0e7c6b; font-size:1.3rem;"></i>
        </div>
        <h5 style="font-family:'Sora',sans-serif; font-size:1rem; font-weight:800;
                   color:var(--t1); margin:0 0 8px;">Archive User</h5>
        <p id="deleteModalMsg"
           style="font-size:.85rem; color:var(--t2); margin:0 0 20px; line-height:1.6;"></p>
        <div style="display:flex; gap:10px; justify-content:flex-end;">
            <button id="cancelDelete" class="btn-act sec" style="cursor:pointer;">
                Cancel
            </button>
            <button id="confirmDelete" class="btn-act"
                    style="background:#0e7c6b; color:#fff;
                           box-shadow:0 4px 12px rgba(14,124,107,.25); cursor:pointer;">
                <i class="fas fa-box-archive"></i> Archive
            </button>
        </div>
    </div>
</div>

{{-- Suspend confirmation modal --}}
<div id="suspendModal">
    <div class="modal-content">
        <div style="width:52px; height:52px; border-radius:14px; background:rgba(139,92,246,.1);
                    display:flex; align-items:center; justify-content:center; margin-bottom:16px;">
            <i class="fas fa-pause-circle" style="color:#8b5cf6; font-size:1.3rem;"></i>
        </div>
        <h5 style="font-family:'Sora',sans-serif; font-size:1rem; font-weight:800;
                   color:var(--t1); margin:0 0 8px;">Suspend User</h5>
        <p id="suspendModalMsg"
           style="font-size:.85rem; color:var(--t2); margin:0 0 20px; line-height:1.6;"></p>
        <div style="display:flex; gap:10px; justify-content:flex-end;">
            <button id="cancelSuspend" class="btn-act sec" style="cursor:pointer;">
                Cancel
            </button>
            <button id="confirmSuspend" class="btn-act"
                    style="background:#8b5cf6; color:#fff;
                           box-shadow:0 4px 12px rgba(139,92,246,.25); cursor:pointer;">
                <i class="fas fa-pause-circle"></i> Suspend
            </button>
        </div>
    </div>
</div>

{{-- Import modal --}}
<div id="importModal">
    <div class="modal-content">
        <div style="width:52px; height:52px; border-radius:14px; background:rgba(99,102,241,.1);
                    display:flex; align-items:center; justify-content:center; margin-bottom:16px;">
            <i class="fas fa-upload" style="color:#6366f1; font-size:1.3rem;"></i>
        </div>
        <h5 style="font-family:'Sora',sans-serif; font-size:1rem; font-weight:800;
                   color:var(--t1); margin:0 0 8px;">Import Users</h5>
        <p style="font-size:.85rem; color:var(--t2); margin:0 0 20px; line-height:1.6;">
            Upload a CSV file with user data. Format: name, email, role, status
        </p>
        <form id="importForm" enctype="multipart/form-data">
            @csrf
            <div class="file-input" onclick="document.getElementById('importFile').click()">
                <i class="fas fa-file-csv" style="font-size:2rem; color:var(--brand); margin-bottom:10px; display:block;"></i>
                <span id="fileName" style="color:var(--t3);">Click or drag CSV file here</span>
                <input type="file" id="importFile" name="csv_file" accept=".csv" style="display:none;" required>
            </div>
            <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:20px;">
                <button type="button" onclick="closeImportModal()" class="btn-act sec">Cancel</button>
                <button type="submit" class="btn-act pri">
                    <i class="fas fa-upload"></i> Import
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Toast --}}
<div id="umToast">
    <div class="ut-head" id="utHead"></div>
    <div class="ut-body" id="utBody"></div>
</div>

@endsection

{{-- ═══════════════════════════════════════
     SCRIPTS
═══════════════════════════════════════ --}}
@push('scripts')
<script>
/* ── CSRF token ── */
const CSRF = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

/* ══════════════════════════════════════════
   TOAST HELPER
══════════════════════════════════════════ */
let _toastTimer;
function toast(type, title, msg) {
    const el   = document.getElementById('umToast');
    const head = document.getElementById('utHead');
    const body = document.getElementById('utBody');
    const icon = { ok:'check-circle', err:'exclamation-circle', warn:'exclamation-triangle', info:'info-circle' };
    head.className   = 'ut-head ut-' + type;
    head.innerHTML   = `<i class="fas fa-${icon[type]||'bell'}"></i> ${title}`;
    body.textContent = msg;
    el.style.display = 'block';
    clearTimeout(_toastTimer);
    _toastTimer = setTimeout(() => { el.style.display = 'none'; }, 4500);
}

/* ══════════════════════════════════════════
   UPDATE STATUS (Activate/Deactivate)
══════════════════════════════════════════ */
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.toggle-status-btn');
    if (!btn) return;

    const userId = btn.dataset.userId;
    const currentStatus = btn.dataset.currentStatus;
    const newStatus = btn.dataset.newStatus;
    const name = btn.dataset.userName;
    const url = btn.dataset.url;
    const action = newStatus === 'active' ? 'activate' : 'deactivate';

    if (!confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} user "${name}"?`)) return;

    btn.classList.add('loading');
    btn.innerHTML = '<i class="fas fa-spinner"></i>';

    fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': CSRF,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ _token: CSRF, status: newStatus })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) throw new Error(data.message || 'Action failed');

        btn.classList.remove('loading');

        if (newStatus === 'active') {
            // Change button to deactivate
            btn.classList.remove('ab-on');
            btn.classList.add('ab-off');
            btn.innerHTML = '<i class="fas fa-ban"></i>';
            btn.title = 'Deactivate user';
            btn.dataset.currentStatus = 'inactive';
            btn.dataset.newStatus = 'inactive';
        } else {
            // Change button to activate
            btn.classList.remove('ab-off');
            btn.classList.add('ab-on');
            btn.innerHTML = '<i class="fas fa-check"></i>';
            btn.title = 'Activate user';
            btn.dataset.currentStatus = 'active';
            btn.dataset.newStatus = 'active';
        }

        // Update status badge
        const badge = document.getElementById('status-badge-' + userId);
        if (badge) {
            if (newStatus === 'active') {
                badge.className = 'status-pill sp-active';
                badge.textContent = 'Active';
            } else {
                badge.className = 'status-pill sp-inactive';
                badge.textContent = 'Inactive';
            }
        }

        toast('ok', 'Status Updated', data.message || `User ${action}d successfully.`);
    })
    .catch(err => {
        btn.classList.remove('loading');
        btn.innerHTML = `<i class="fas fa-${newStatus === 'active' ? 'check' : 'ban'}"></i>`;
        toast('err', 'Error', err.message || 'Could not update status.');
    });
});

/* ══════════════════════════════════════════
   SUSPEND USER
══════════════════════════════════════════ */
let _suspendUrl = null;
let _suspendRow = null;

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.suspend-user-btn');
    if (!btn) return;

    _suspendUrl = btn.dataset.url;
    _suspendRow = document.getElementById('user-row-' + btn.dataset.userId);

    document.getElementById('suspendModalMsg').textContent =
        `Suspend user "${btn.dataset.userName}"? They will not be able to access the system until unsuspended.`;
    document.getElementById('suspendModal').style.display = 'flex';
});

document.getElementById('cancelSuspend')?.addEventListener('click', () => {
    document.getElementById('suspendModal').style.display = 'none';
    _suspendUrl = _suspendRow = null;
});

document.getElementById('confirmSuspend')?.addEventListener('click', () => {
    if (!_suspendUrl) return;

    const btn = document.getElementById('confirmSuspend');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner" style="animation:spin .6s linear infinite"></i> Suspending…';

    fetch(_suspendUrl, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': CSRF,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ _token: CSRF })
    })
    .then(r => r.json())
    .then(data => {
        document.getElementById('suspendModal').style.display = 'none';
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-pause-circle"></i> Suspend';

        if (data.success) {
            // Update status badge
            const badge = document.getElementById('status-badge-' + data.user_id);
            if (badge) {
                badge.className = 'status-pill sp-suspended';
                badge.textContent = 'Suspended';
            }

            // Remove suspend button
            const suspendBtn = _suspendRow?.querySelector('.suspend-user-btn');
            if (suspendBtn) suspendBtn.remove();

            toast('info', 'Suspended', data.message);
        } else {
            toast('err', 'Error', data.message || 'Failed to suspend user.');
        }

        _suspendUrl = _suspendRow = null;
    })
    .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-pause-circle"></i> Suspend';
        document.getElementById('suspendModal').style.display = 'none';
        toast('err', 'Error', 'Could not suspend user.');
    });
});

/* ══════════════════════════════════════════
   ARCHIVE USER
══════════════════════════════════════════ */
let _delUrl = null;
let _delRow = null;

document.addEventListener('click', function(e) {
    const btn = e.target.closest('.delete-user-btn');
    if (!btn) return;

    _delUrl = btn.dataset.url;
    _delRow = document.getElementById('user-row-' + btn.dataset.userId);

    document.getElementById('deleteModalMsg').textContent =
        `Move "${btn.dataset.userName}" to archive? They can be restored later, or permanently removed after the retention period.`;
    document.getElementById('deleteModal').style.display = 'flex';
});

document.getElementById('cancelDelete')?.addEventListener('click', () => {
    document.getElementById('deleteModal').style.display = 'none';
    _delUrl = _delRow = null;
});

document.getElementById('confirmDelete')?.addEventListener('click', () => {
    if (!_delUrl) return;

    const btn = document.getElementById('confirmDelete');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner" style="animation:spin .6s linear infinite"></i> Archiving…';

    fetch(_delUrl, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    })
    .then(async r => {
        const data = await r.json().catch(() => ({}));
        if (!r.ok || data.success === false) {
            throw new Error(data.message || 'Archive failed');
        }
        return data;
    })
    .then((data) => {
        document.getElementById('deleteModal').style.display = 'none';
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-box-archive"></i> Archive';

        if (_delRow) {
            _delRow.style.transition = 'opacity .3s, transform .3s';
            _delRow.style.opacity = '0';
            _delRow.style.transform = 'translateX(20px)';
            setTimeout(() => _delRow?.remove(), 320);
        }
        toast('ok', 'Archived', data.message || 'User moved to archive.');
        _delUrl = _delRow = null;
    })
    .catch((err) => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-box-archive"></i> Archive';
        document.getElementById('deleteModal').style.display = 'none';
        toast('err', 'Error', err.message || 'Could not archive user. Please try again.');
    });
});

/* Backdrop click closes modals */
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
document.getElementById('suspendModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});
document.getElementById('importModal')?.addEventListener('click', function(e) {
    if (e.target === this) this.style.display = 'none';
});

/* ══════════════════════════════════════════
   SELECT ALL / BULK ACTIONS
══════════════════════════════════════════ */
const _selAll = document.getElementById('selectAll');
const _selCount = document.getElementById('selectedCount');
const _selNum = document.getElementById('selNum');

function _updateCount() {
    const n = document.querySelectorAll('.user-cb:checked').length;
    _selNum.textContent = n;
    _selCount.style.display = n > 0 ? 'inline' : 'none';
    if (_selAll) _selAll.indeterminate = n > 0 && n < document.querySelectorAll('.user-cb').length;
}

_selAll?.addEventListener('change', function() {
    document.querySelectorAll('.user-cb').forEach(cb => cb.checked = this.checked);
    _updateCount();
});

document.addEventListener('change', e => {
    if (e.target.classList.contains('user-cb')) _updateCount();
});

document.getElementById('applyBulk')?.addEventListener('click', function() {
    const action = document.getElementById('bulkAction').value;
    const ids = [...document.querySelectorAll('.user-cb:checked')].map(cb => cb.value);

    if (!ids.length) { toast('warn', 'Notice', 'Select at least one user.'); return; }
    if (!action) { toast('warn', 'Notice', 'Choose a bulk action first.'); return; }

    let confirmMsg = '';
    if (action === 'archive') confirmMsg = `Archive ${ids.length} selected inactive user(s)? Active users will be skipped.`;
    if (action === 'suspend') confirmMsg = `Suspend ${ids.length} selected user(s)?`;
    if (action === 'activate') confirmMsg = `Activate ${ids.length} selected user(s)?`;
    if (action === 'deactivate') confirmMsg = `Deactivate ${ids.length} selected user(s)?`;

    if (confirmMsg && !confirm(confirmMsg)) return;

    this.disabled = true;
    this.innerHTML = '<i class="fas fa-spinner" style="animation:spin .6s linear infinite"></i>';

    fetch('{{ route("subadmin.users.bulk-actions") }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': CSRF,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
        body: JSON.stringify({ _token: CSRF, action, user_ids: ids })
    })
    .then(r => r.json())
    .then(data => {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-bolt"></i> Apply';
        if (data.success) {
            toast('ok', 'Done', data.message);
            setTimeout(() => location.reload(), 1200);
        } else {
            toast('err', 'Error', data.message || 'Action failed.');
        }
    })
    .catch(() => {
        this.disabled = false;
        this.innerHTML = '<i class="fas fa-bolt"></i> Apply';
        toast('err', 'Error', 'Bulk action failed.');
    });
});

/* ══════════════════════════════════════════
   IMPORT USERS
══════════════════════════════════════════ */
function showImportModal() {
    document.getElementById('importModal').style.display = 'flex';
}

function closeImportModal() {
    document.getElementById('importModal').style.display = 'none';
}

document.getElementById('importFile')?.addEventListener('change', function(e) {
    const fileName = e.target.files[0]?.name || 'Click or drag CSV file here';
    document.getElementById('fileName').textContent = fileName;
});

document.getElementById('importForm')?.addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner" style="animation:spin .6s linear infinite"></i> Importing...';

    fetch('', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json',
        },
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-upload"></i> Import';

        if (data.success) {
            toast('ok', 'Import Successful', data.message);
            setTimeout(() => {
                closeImportModal();
                location.reload();
            }, 1500);
        } else {
            toast('err', 'Import Failed', data.message || 'Please check your CSV format.');
        }
    })
    .catch(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="fas fa-upload"></i> Import';
        toast('err', 'Error', 'Import failed. Please try again.');
    });
});
</script>
@endpush
