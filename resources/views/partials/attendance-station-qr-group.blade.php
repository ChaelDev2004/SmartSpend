@php
    $backRoute = route($routePrefix . '.attendance-qr');
@endphp

<style>
    .daqg {
        --ink: #0f172a;
        --muted: #64748b;
        --line: #e2e8f0;
        --accent: #0e7c6b;
        font-family: Manrope, system-ui, sans-serif;
        color: var(--ink);
        max-width: 1100px;
        margin: 1.5rem auto 3rem;
        padding: 0 1rem;
    }
    .daqg-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: 0 10px 30px rgba(15,23,42,.05);
        padding: 1.25rem;
    }
    .daqg-top {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .daqg-kicker {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 6px;
    }
    .daqg h1 { margin: 0 0 .35rem; font-size: 1.55rem; }
    .daqg .sub { color: var(--muted); margin: 0; }
    .daqg-btn {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        text-decoration: none;
        background: #f1f5f9;
        color: var(--ink);
        border-radius: 12px;
        padding: .65rem 1rem;
        font-weight: 700;
    }
    .daqg-stats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .75rem;
        margin-bottom: 1rem;
    }
    .daqg-stat {
        background: #f8fafc;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: .9rem 1rem;
    }
    .daqg-stat strong { display: block; font-size: 1.35rem; }
    .daqg-stat span { color: var(--muted); font-size: .82rem; }
    .daqg-table { width: 100%; border-collapse: collapse; }
    .daqg-table th, .daqg-table td {
        text-align: left;
        padding: .75rem .55rem;
        border-bottom: 1px solid var(--line);
        font-size: .92rem;
        vertical-align: top;
    }
    .daqg-table th {
        color: var(--muted);
        font-size: .75rem;
        text-transform: uppercase;
        letter-spacing: .04em;
    }
    .daqg-pill {
        display: inline-flex;
        padding: .2rem .55rem;
        border-radius: 999px;
        font-size: .75rem;
        font-weight: 700;
    }
    .daqg-pill.ok { background: #d1fae5; color: #065f46; }
    .daqg-pill.miss { background: #fee2e2; color: #991b1b; }
    .daqg-muted { color: var(--muted); font-size: .85rem; }
</style>

<div class="daqg">
    <section class="daqg-card">
        <div class="daqg-top">
            <div>
                <div class="daqg-kicker">Faculty group</div>
                <h1>{{ $roster['group_label'] }}</h1>
                <p class="sub">{{ $roster['date_label'] }} — who logged in today</p>
            </div>
            <a class="daqg-btn" href="{{ $backRoute }}"><i class="fas fa-arrow-left"></i> Back to QR</a>
        </div>

        <div class="daqg-stats">
            <div class="daqg-stat"><strong>{{ $roster['total'] }}</strong><span>Members</span></div>
            <div class="daqg-stat"><strong>{{ $roster['present'] }}</strong><span>Logged today</span></div>
            <div class="daqg-stat"><strong>{{ $roster['missing'] }}</strong><span>Not yet</span></div>
        </div>

        <div style="overflow-x:auto;">
            <table class="daqg-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Details</th>
                        <th>Status</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roster['rows'] as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['name'] }}</strong>
                                <div class="daqg-muted">{{ $row['role_label'] }}</div>
                            </td>
                            <td>
                                <div>{{ $row['email'] }}</div>
                                @if(!empty($row['student_id']))
                                    <div class="daqg-muted">Student ID: {{ $row['student_id'] }}</div>
                                @endif
                                @if(!empty($row['employee_id']))
                                    <div class="daqg-muted">Employee ID: {{ $row['employee_id'] }}</div>
                                @endif
                                @if(!empty($row['phone']))
                                    <div class="daqg-muted">Phone: {{ $row['phone'] }}</div>
                                @endif
                            </td>
                            <td>
                                @if($row['present'])
                                    <span class="daqg-pill ok">Logged today</span>
                                @else
                                    <span class="daqg-pill miss">Not logged</span>
                                @endif
                            </td>
                            <td>{{ $row['time_formatted'] ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No members found in this group.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
