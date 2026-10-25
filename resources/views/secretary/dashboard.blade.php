@extends('layouts.secretary')

@section('title', 'Today')
@section('heading', 'Today\'s instructor attendance')
@section('subheading', $roster['date_label'])

@section('content')
<style>
    .stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.9rem; margin-bottom: 1.1rem; }
    .stats.overview { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    .overview-label { margin: 0 0 0.55rem; color: #5d6f68; font-size: 0.78rem; font-weight: 800; letter-spacing: 0.04em; text-transform: uppercase; }
    .stat, .panel {
        background: #fff;
        border: 1px solid #d7e4df;
        border-radius: 16px;
    }
    .stat { padding: 1rem 1.1rem; }
    .stat span { display: block; color: #5d6f68; font-size: 0.8rem; font-weight: 700; letter-spacing: 0.02em; text-transform: uppercase; }
    .stat strong { display: block; margin-top: 0.25rem; font-size: 1.7rem; }
    .actions { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1.1rem; }
    .btn {
        display: inline-flex; align-items: center; gap: 0.45rem;
        text-decoration: none; border-radius: 12px; padding: 0.7rem 0.95rem;
        font-weight: 700; background: #0e7c6b; color: #fff;
    }
    .btn.secondary { background: #fff; color: #102018; border: 1px solid #d7e4df; }
    .panel { overflow: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 0.85rem 1rem; border-bottom: 1px solid #e6eeeb; vertical-align: middle; }
    th { font-size: 0.75rem; letter-spacing: 0.04em; text-transform: uppercase; color: #5d6f68; }
    .badge {
        display: inline-flex; align-items: center; border-radius: 999px;
        padding: 0.2rem 0.6rem; font-size: 0.78rem; font-weight: 800;
    }
    .badge.ok { background: #e5f6ef; color: #0b6b45; }
    .badge.wait { background: #fff6e8; color: #8a5a00; }
    .split { display: grid; grid-template-columns: 1.4fr 0.8fr; gap: 1rem; align-items: start; }
    .recent { padding: 0.4rem 0; }
    .recent li { list-style: none; padding: 0.8rem 1rem; border-bottom: 1px solid #e6eeeb; }
    .recent ul { margin: 0; padding: 0; }
    .recent small, .muted { color: #5d6f68; }
    h2 { margin: 0; padding: 1rem 1rem 0.2rem; font-size: 1rem; }
    .empty { padding: 1.4rem 1rem 1.5rem; color: #5d6f68; }
    @media (max-width: 980px) {
        .stats, .stats.overview { grid-template-columns: 1fr 1fr; }
        .split { grid-template-columns: 1fr; }
    }
    @media (max-width: 560px) {
        .stats, .stats.overview { grid-template-columns: 1fr; }
    }
</style>

<p class="overview-label">People</p>
<div class="stats overview">
    <div class="stat"><span>Students</span><strong>{{ number_format($people['students']) }}</strong></div>
    <div class="stat"><span>Instructors</span><strong>{{ number_format($people['instructors']) }}</strong></div>
    <div class="stat"><span>Secretaries</span><strong>{{ number_format($people['secretaries']) }}</strong></div>
    <div class="stat"><span>Sub admins</span><strong>{{ number_format($people['sub_admins']) }}</strong></div>
</div>

<p class="overview-label">Today</p>
<div class="stats">
    <div class="stat"><span>Instructors</span><strong>{{ $roster['total'] }}</strong></div>
    <div class="stat"><span>Present</span><strong>{{ $roster['present'] }}</strong></div>
    <div class="stat"><span>Not scanned</span><strong>{{ $roster['missing'] }}</strong></div>
</div>

<div class="actions">
    <a class="btn" href="{{ route('attendance.scanner') }}"><i class="fas fa-qrcode" aria-hidden="true"></i> Scan instructor QR</a>
    <a class="btn secondary" href="{{ route('secretary.instructors.index') }}"><i class="fas fa-chalkboard-user" aria-hidden="true"></i> Instructors</a>
    <a class="btn secondary" href="{{ route('secretary.report') }}"><i class="fas fa-chart-column" aria-hidden="true"></i> Report</a>
    <a class="btn secondary" href="{{ route('secretary.attendance.logs') }}"><i class="fas fa-clock-rotate-left" aria-hidden="true"></i> Attendance logs</a>
</div>

<div class="split">
    <section class="panel" aria-labelledby="roster-title">
        <h2 id="roster-title">Roster</h2>
        @if(count($roster['rows']) === 0)
            <p class="empty">No active instructors to check in.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col">Instructor</th>
                        <th scope="col">Status</th>
                        <th scope="col">Time</th>
                        <th scope="col">Scanned by</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roster['rows'] as $row)
                        <tr>
                            <td>
                                <strong>{{ $row['name'] }}</strong><br>
                                <span class="muted">{{ $row['email'] }}</span>
                            </td>
                            <td>
                                @if($row['present'])
                                    <span class="badge ok">Present</span>
                                @else
                                    <span class="badge wait">Not scanned</span>
                                @endif
                            </td>
                            <td>{{ $row['time_formatted'] ?? '—' }}</td>
                            <td>{{ $row['scanned_by'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="panel recent" aria-labelledby="recent-title">
        <h2 id="recent-title">Recent scans</h2>
        @if($recent->isEmpty())
            <p class="empty">No attendance has been recorded yet.</p>
        @else
            <ul>
                @foreach($recent as $log)
                    <li>
                        <strong>{{ $log->instructor->name ?? 'Instructor' }}</strong><br>
                        <small>
                            {{ optional($log->date)->format('M j, Y') }}
                            @if($log->time)
                                · {{ \Carbon\Carbon::parse($log->time)->format('g:i A') }}
                            @endif
                            · {{ $log->scannedBy->name ?? 'Staff' }}
                        </small>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection
