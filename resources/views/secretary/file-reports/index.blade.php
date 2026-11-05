@extends('layouts.secretary')

@section('title', 'File reports')
@section('heading', 'Instructor file reports')
@section('subheading', 'Review instructor filings and send files back')

@section('content')
<style>
    .stats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 0.9rem; margin-bottom: 1.1rem; }
    .stat, .panel { background: #fff; border: 1px solid #d7e4df; border-radius: 16px; }
    .stat { padding: 1rem 1.1rem; }
    .stat span { display: block; color: #5d6f68; font-size: 0.8rem; font-weight: 700; letter-spacing: 0.02em; text-transform: uppercase; }
    .stat strong { display: block; margin-top: 0.25rem; font-size: 1.7rem; }
    .actions { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1.1rem; }
    .btn { display: inline-flex; align-items: center; gap: 0.45rem; text-decoration: none; border-radius: 12px; padding: 0.7rem 0.95rem; font-weight: 700; background: #0e7c6b; color: #fff; border: 0; cursor: pointer; }
    .btn.secondary { background: #fff; color: #102018; border: 1px solid #d7e4df; }
    .btn.sm { padding: 0.45rem 0.7rem; font-size: 0.85rem; }
    .panel { overflow: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 0.85rem 1rem; border-bottom: 1px solid #e6eeeb; vertical-align: middle; }
    th { font-size: 0.75rem; letter-spacing: 0.04em; text-transform: uppercase; color: #5d6f68; }
    .muted { color: #5d6f68; }
    .empty { padding: 1.4rem 1rem 1.5rem; color: #5d6f68; }
    .ok { border: 1px solid #9dcdb5; background: #eaf4ef; padding: 0.85rem 1rem; border-radius: 12px; margin-bottom: 1rem; }
    .badge { display: inline-flex; border-radius: 999px; padding: 0.2rem 0.6rem; font-size: 0.78rem; font-weight: 800; }
    .badge.pending { background: #fff6e8; color: #8a5a00; }
    .badge.handled { background: #e5f6ef; color: #0b6b45; }
    .filters { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-bottom: 1rem; }
    @media (max-width: 560px) { .stats { grid-template-columns: 1fr; } }
</style>

@if(session('success'))
    <div class="ok">{{ session('success') }}</div>
@endif

<div class="stats">
    <div class="stat"><span>Pending</span><strong>{{ $stats['pending'] }}</strong></div>
    <div class="stat"><span>Handled</span><strong>{{ $stats['handled'] }}</strong></div>
    <div class="stat"><span>Files I sent</span><strong>{{ $stats['sent'] }}</strong></div>
</div>

<div class="actions">
    <a class="btn" href="{{ route('secretary.file-reports.create') }}"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send file to instructor</a>
    <a class="btn secondary" href="{{ route('secretary.file-reports.index', ['status' => 'pending']) }}">Pending</a>
    <a class="btn secondary" href="{{ route('secretary.file-reports.index', ['status' => 'handled']) }}">Handled</a>
    <a class="btn secondary" href="{{ route('secretary.file-reports.index') }}">All incoming</a>
</div>

<section class="panel">
    <h2 style="margin:0;padding:1rem 1rem 0.2rem;font-size:1rem;">Incoming from instructors</h2>
    @if($incoming->isEmpty())
        <p class="empty">No instructor file reports yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Report</th>
                    <th>Instructor</th>
                    <th>Status</th>
                    <th>Filed</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($incoming as $report)
                    <tr>
                        <td>
                            <strong>{{ $report->title }}</strong>
                            <div class="muted" style="font-size:0.85rem;">{{ $report->file_name }} · {{ $report->file_size_formatted }}</div>
                        </td>
                        <td>{{ $report->instructor->name ?? '—' }}</td>
                        <td><span class="badge {{ $report->status }}">{{ $report->status_label }}</span></td>
                        <td class="muted">{{ $report->created_at?->format('M j, Y g:i A') }}</td>
                        <td><a class="btn secondary sm" href="{{ route('secretary.file-reports.show', $report) }}">Open</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div style="padding:1rem;">{{ $incoming->links() }}</div>
    @endif
</section>
@endsection
