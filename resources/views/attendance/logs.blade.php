<x-layouts.app>
<style>
.al { --ink:#102018; --muted:#5a736e; --line:#d7e4e1; --surf:#fff; --panel:#f3f9f7; --accent:#0e7c6b; max-width:1180px; margin:0 auto; padding:28px 20px 64px; font-family:Manrope,sans-serif; color:var(--ink); }
.al-hero { border:1px solid var(--line); border-radius:20px; background:radial-gradient(120% 90% at 100% 0%, rgba(14,124,107,.15), transparent 55%), var(--surf); padding:22px 24px; margin-bottom:16px; box-shadow:0 10px 28px rgba(16,32,24,.06); }
.al-eyebrow { font-size:.72rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--accent); }
.al-hero h1 { margin:6px 0 6px; font-size:clamp(1.4rem,2.3vw,1.85rem); letter-spacing:-.03em; }
.al-hero p { margin:0; color:var(--muted); }
.al-chips { display:flex; gap:8px; flex-wrap:wrap; margin-top:14px; }
.al-chip { display:inline-flex; align-items:center; gap:8px; border:1px solid var(--line); background:#fff; color:var(--ink); border-radius:999px; padding:8px 12px; text-decoration:none; font-weight:700; font-size:.82rem; }
.al-chip.active { background:var(--accent); border-color:var(--accent); color:#fff; }
.al-chip span { opacity:.8; font-weight:800; }
.al-filters { background:var(--surf); border:1px solid var(--line); border-radius:18px; padding:16px; margin-bottom:16px; box-shadow:0 8px 22px rgba(16,32,24,.04); }
.al-grid { display:grid; grid-template-columns:repeat(6,minmax(0,1fr)); gap:10px; }
@media (max-width:1100px){ .al-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } }
@media (max-width:700px){ .al-grid { grid-template-columns:1fr 1fr; } }
.al-field label { display:block; font-size:.7rem; font-weight:800; letter-spacing:.05em; text-transform:uppercase; color:var(--muted); margin-bottom:6px; }
.al-field input, .al-field select { width:100%; border:1px solid var(--line); border-radius:12px; padding:10px 12px; background:var(--panel); font:inherit; }
.al-actions { display:flex; gap:8px; flex-wrap:wrap; align-items:end; }
.al-btn { border:0; border-radius:12px; padding:10px 14px; background:var(--accent); color:#fff; font-weight:800; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:7px; }
.al-btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); }
.al-card { background:var(--surf); border:1px solid var(--line); border-radius:18px; overflow:hidden; box-shadow:0 8px 22px rgba(16,32,24,.05); }
.al-table { width:100%; border-collapse:collapse; }
.al-table th { text-align:left; font-size:.72rem; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); padding:12px 14px; background:#f8fbfa; border-bottom:1px solid var(--line); }
.al-table td { padding:13px 14px; border-bottom:1px solid #eef4f2; vertical-align:middle; font-size:.9rem; }
.al-name { font-weight:800; }
.al-sub { color:var(--muted); font-size:.8rem; }
.al-badge { display:inline-flex; border-radius:999px; padding:3px 9px; font-size:.72rem; font-weight:800; background:rgba(14,124,107,.12); color:var(--accent); }
.al-empty { text-align:center; padding:48px 16px; color:var(--muted); }
.al-pager { padding:14px; display:flex; justify-content:flex-end; }
@media (max-width:700px){
  .al-table thead { display:none; }
  .al-table tr { display:block; border-bottom:1px solid var(--line); padding:12px 14px; }
  .al-table td { display:flex; justify-content:space-between; gap:12px; border:0; padding:4px 0; }
  .al-table td::before { content:attr(data-label); color:var(--muted); font-weight:700; font-size:.75rem; text-transform:uppercase; }
}
</style>

@php
    $defaultAvatar = \App\Models\User::defaultAvatarUrl();
    $groupQuery = array_filter([
        'date' => $filters['date'] ?? null,
        'date_from' => $filters['date_from'] ?? null,
        'date_to' => $filters['date_to'] ?? null,
        'q' => $filters['q'] ?? null,
    ], fn ($v) => filled($v));
@endphp

<div class="al">
    <header class="al-hero">
        <div class="al-eyebrow">Dean / Admin · Attendance</div>
        <h1>Attendance logs</h1>
        <p>Filter check-ins by faculty group, role, person, and date.</p>
        <div class="al-chips">
            <a class="al-chip {{ ($filters['group'] ?? 'all') === 'all' && empty($filters['role']) ? 'active' : '' }}"
               href="{{ route('attendance.logs', $groupQuery) }}">All <span>{{ $summary['total'] }}</span></a>
            @foreach($summary['groups'] as $chip)
                <a class="al-chip {{ ($filters['group'] ?? '') === $chip['key'] ? 'active' : '' }}"
                   href="{{ route('attendance.logs', array_merge($groupQuery, ['group' => $chip['key']])) }}">
                    <i class="fas {{ $chip['icon'] }}"></i>
                    {{ $chip['label'] }}
                    <span>{{ $chip['count'] }}</span>
                </a>
            @endforeach
        </div>
    </header>

    <form method="GET" action="{{ route('attendance.logs') }}" class="al-filters">
        <input type="hidden" name="group" value="{{ $filters['group'] ?? 'all' }}">
        <div class="al-grid">
            <div class="al-field">
                <label for="role">Role</label>
                <select id="role" name="role">
                    <option value="">All roles in group</option>
                    @foreach(\App\Services\InstructorAttendanceScanService::CHECK_IN_ROLES as $role)
                        <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>
                            {{ \App\Models\User::formatRoleLabel($role) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="al-field">
                <label for="user_id">Person</label>
                <select id="user_id" name="user_id">
                    <option value="">Everyone</option>
                    @foreach($people as $person)
                        <option value="{{ $person->id }}" @selected((int)($filters['user_id'] ?? 0) === (int)$person->id)>
                            {{ $person->name }} ({{ \App\Models\User::formatRoleLabel($person->role) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="al-field">
                <label for="q">Search</label>
                <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name or email">
            </div>
            <div class="al-field">
                <label for="date">Exact date</label>
                <input id="date" type="date" name="date" value="{{ $filters['date'] ?? '' }}">
            </div>
            <div class="al-field">
                <label for="date_from">From</label>
                <input id="date_from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="al-field">
                <label for="date_to">To</label>
                <input id="date_to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </div>
        </div>
        <div class="al-actions" style="margin-top:12px;">
            <button type="submit" class="al-btn"><i class="fas fa-filter"></i> Apply filters</button>
            <a href="{{ route('attendance.logs') }}" class="al-btn ghost">Reset</a>
            @if(\Illuminate\Support\Facades\Route::has('superadmin.attendance-qr') && auth()->user()?->role === 'admin')
                <a href="{{ route('superadmin.attendance-qr') }}" class="al-btn ghost"><i class="fas fa-qrcode"></i> Attendance QR</a>
            @endif
        </div>
    </form>

    <div class="al-card">
        <table class="al-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Person</th>
                    <th>Role</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Recorded</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php $person = $log->instructor; @endphp
                    <tr>
                        <td data-label="#">{{ $logs->firstItem() + $loop->index }}</td>
                        <td data-label="Person">
                            <div class="al-name">{{ $person->name ?? 'N/A' }}</div>
                            <div class="al-sub">{{ $person->email ?? '' }}</div>
                        </td>
                        <td data-label="Role">
                            <span class="al-badge">{{ $person?->role_label ?? 'Unknown' }}</span>
                        </td>
                        <td data-label="Date">
                            {{ $log->dateFormatted('M j, Y') ?? '—' }}
                        </td>
                        <td data-label="Time">
                            {{ $log->timeFormatted() ?? '—' }}
                        </td>
                        <td data-label="Recorded">
                            <div>{{ $log->scannedAtFormatted() ?? '—' }}</div>
                            <div class="al-sub">{{ $log->scannedAt()?->diffForHumans() }}</div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="al-empty">
                                <div style="font-size:2rem;margin-bottom:8px;">📋</div>
                                <strong>No attendance records match these filters.</strong>
                                <div>Try another faculty group, person, or date range.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($logs->hasPages())
            <div class="al-pager">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
</x-layouts.app>
