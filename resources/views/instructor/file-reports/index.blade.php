@extends('layouts.instructor')

@section('title', 'File reports')
@section('subtitle', 'File reports with the secretary and receive returned files')

@section('content')
<style>
    .fr-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:1rem; margin-bottom:1.1rem; }
    .fr-stat, .fr-panel { background:#fff; border:1px solid #e2e8f0; border-radius:16px; box-shadow:0 2px 8px rgba(0,0,0,.04); }
    .fr-stat { padding:1rem 1.1rem; }
    .fr-stat span { display:block; color:#64748b; font-size:.75rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase; }
    .fr-stat strong { display:block; margin-top:.3rem; font-size:1.7rem; color:#0f172a; }
    .fr-actions { display:flex; flex-wrap:wrap; gap:.6rem; margin-bottom:1rem; }
    .fr-btn { display:inline-flex; align-items:center; gap:.4rem; text-decoration:none; border-radius:10px; padding:.7rem .95rem; font-weight:700; background:#0e7c6b; color:#fff; border:0; cursor:pointer; }
    .fr-btn.secondary { background:#fff; color:#0f172a; border:1px solid #e2e8f0; }
    .fr-btn.sm { padding:.4rem .7rem; font-size:.85rem; }
    .fr-tabs { display:flex; gap:.4rem; margin-bottom:1rem; }
    .fr-tab { padding:.55rem .9rem; border-radius:999px; text-decoration:none; font-weight:700; font-size:.9rem; color:#64748b; border:1px solid transparent; }
    .fr-tab.active { background:#e7f5f1; color:#0b5f52; border-color:#b7ddd3; }
    .fr-panel { overflow:auto; }
    table { width:100%; border-collapse:collapse; }
    th, td { text-align:left; padding:.85rem 1rem; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
    th { font-size:.72rem; letter-spacing:.04em; text-transform:uppercase; color:#94a3b8; }
    .muted { color:#64748b; }
    .empty { padding:1.4rem 1rem; color:#64748b; }
    .ok { border:1px solid #a7f3d0; background:#ecfdf5; color:#065f46; padding:.85rem 1rem; border-radius:12px; margin-bottom:1rem; }
    .badge { display:inline-flex; border-radius:999px; padding:.2rem .6rem; font-size:.75rem; font-weight:800; }
    .badge.pending { background:#fff7ed; color:#9a3412; }
    .badge.handled { background:#ecfdf5; color:#047857; }
    @media (max-width:720px) { .fr-grid { grid-template-columns:1fr; } }
</style>

@if(session('success'))
    <div class="ok">{{ session('success') }}</div>
@endif

<div class="fr-grid">
    <div class="fr-stat"><span>Submitted</span><strong>{{ $stats['submitted'] }}</strong></div>
    <div class="fr-stat"><span>Pending</span><strong>{{ $stats['pending'] }}</strong></div>
    <div class="fr-stat"><span>Received</span><strong>{{ $stats['received'] }}</strong></div>
</div>

<div class="fr-actions">
    <a class="fr-btn" href="{{ route('instructor.file-reports.create') }}"><i class="ri-upload-2-line"></i> File a report</a>
</div>

<div class="fr-tabs">
    <a class="fr-tab {{ $tab !== 'received' ? 'active' : '' }}" href="{{ route('instructor.file-reports.index', ['tab' => 'submitted']) }}">My filings</a>
    <a class="fr-tab {{ $tab === 'received' ? 'active' : '' }}" href="{{ route('instructor.file-reports.index', ['tab' => 'received']) }}">Received from secretary</a>
</div>

@if($tab === 'received')
    <section class="fr-panel">
        @if($received->isEmpty())
            <p class="empty">No files received from the secretary yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>File</th>
                        <th>From</th>
                        <th>Received</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($received as $report)
                        <tr>
                            <td>
                                <strong>{{ $report->title }}</strong>
                                <div class="muted" style="font-size:.85rem;">{{ $report->file_name }} · {{ $report->file_size_formatted }}</div>
                            </td>
                            <td>{{ $report->sender->name ?? 'Secretary' }}</td>
                            <td class="muted">{{ $report->created_at?->format('M j, Y g:i A') }}</td>
                            <td><a class="fr-btn secondary sm" href="{{ route('instructor.file-reports.show', $report) }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="padding:1rem;">{{ $received->links() }}</div>
        @endif
    </section>
@else
    <section class="fr-panel">
        @if($submitted->isEmpty())
            <p class="empty">You have not filed a report yet.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th>Report</th>
                        <th>Status</th>
                        <th>Filed</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($submitted as $report)
                        <tr>
                            <td>
                                <strong>{{ $report->title }}</strong>
                                <div class="muted" style="font-size:.85rem;">{{ $report->file_name }} · {{ $report->file_size_formatted }}</div>
                            </td>
                            <td><span class="badge {{ $report->status }}">{{ $report->status_label }}</span></td>
                            <td class="muted">{{ $report->created_at?->format('M j, Y g:i A') }}</td>
                            <td><a class="fr-btn secondary sm" href="{{ route('instructor.file-reports.show', $report) }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div style="padding:1rem;">{{ $submitted->links() }}</div>
        @endif
    </section>
@endif
@endsection
