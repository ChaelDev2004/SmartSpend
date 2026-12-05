@extends('layouts.secretary')

@section('title', 'Attendance logs')
@section('heading', 'Attendance logs')
@section('subheading', 'Instructor check-ins recorded by staff')

@section('content')
<style>
    .toolbar, .panel {
        background: var(--sec-surface);
        border: 1px solid var(--sec-line);
        border-radius: 16px;
    }
    .toolbar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.7rem;
        align-items: end;
        padding: 1rem;
        margin-bottom: 1rem;
    }
    label { display: block; font-size: 0.78rem; font-weight: 800; color: var(--sec-muted); margin-bottom: 0.3rem; }
    input[type="date"] {
        border: 1px solid var(--sec-line);
        border-radius: 10px;
        padding: 0.6rem 0.7rem;
        font: inherit;
        background: var(--sec-surface);
        color: var(--sec-ink);
    }
    button, .clear {
        border: 0;
        border-radius: 10px;
        padding: 0.65rem 0.9rem;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
    }
    button { background: var(--sec-accent); color: var(--sec-on-accent); }
    .clear { background: var(--sec-surface-2); color: var(--sec-ink); }
    .panel { overflow: auto; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 0.85rem 1rem; border-bottom: 1px solid var(--sec-line); }
    th { font-size: 0.75rem; letter-spacing: 0.04em; text-transform: uppercase; color: var(--sec-muted); }
    .empty { padding: 1.5rem 1rem; color: var(--sec-muted); }
    .pager { display: flex; gap: 0.6rem; align-items: center; padding: 0.9rem 1rem; }
    .pager a { color: var(--sec-accent); font-weight: 700; }
</style>

<form class="toolbar" method="GET" action="{{ route('secretary.attendance.logs') }}">
    <div>
        <label for="log-date">Date</label>
        <input id="log-date" type="date" name="date" value="{{ $date }}">
    </div>
    <button type="submit">Filter</button>
    @if($date)
        <a class="clear" href="{{ route('secretary.attendance.logs') }}">Clear</a>
    @endif
</form>

<section class="panel" aria-labelledby="logs-title">
    <h2 id="logs-title" class="visually-hidden" style="position:absolute;width:1px;height:1px;overflow:hidden;">Attendance records</h2>
    <table>
        <thead>
            <tr>
                <th scope="col">Instructor</th>
                <th scope="col">Date</th>
                <th scope="col">Time</th>
                <th scope="col">Scanned by</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ $log->instructor->name ?? 'Instructor' }}</td>
                    <td>{{ $log->dateFormatted('M j, Y') ?? '—' }}</td>
                    <td>{{ $log->timeFormatted() ?? '—' }}</td>
                    <td>{{ $log->scannedBy->name ?? 'Staff' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="empty">No attendance records for this filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @if($logs->hasPages())
        <nav class="pager" aria-label="Attendance log pages">
            @if($logs->onFirstPage())
                <span>Previous</span>
            @else
                <a href="{{ $logs->previousPageUrl() }}">Previous</a>
            @endif
            <span>Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
            @if($logs->hasMorePages())
                <a href="{{ $logs->nextPageUrl() }}">Next</a>
            @else
                <span>Next</span>
            @endif
        </nav>
    @endif
</section>
@endsection
