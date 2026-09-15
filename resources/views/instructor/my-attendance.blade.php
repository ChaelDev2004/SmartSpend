@extends('layouts.instructor')

@section('title', 'My Attendance')
@section('subtitle', 'Track your attendance records')

@section('content')
<style>
    :root { --accent:#6366f1; --emerald:#10b981; --rose:#f43f5e; --amber:#f59e0b; }

    .att-card {
        background: white; border-radius: 16px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(0,0,0,.05);
        overflow: hidden;
    }

    .att-stat {
        background: white; border-radius: 16px;
        padding: 20px 22px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(0,0,0,.05);
        position: relative; overflow: hidden;
        transition: transform .2s, box-shadow .2s;
    }
    .att-stat:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0,0,0,.09); }
    .att-stat::before { content:''; position:absolute; top:0;left:0;right:0; height:3px; }
    .att-stat.indigo::before  { background: linear-gradient(90deg,#6366f1,#818cf8); }
    .att-stat.emerald::before { background: linear-gradient(90deg,#10b981,#34d399); }
    .att-stat.amber::before   { background: linear-gradient(90deg,#f59e0b,#fbbf24); }
    .att-stat.rose::before    { background: linear-gradient(90deg,#f43f5e,#fb7185); }

    .att-stat-icon {
        width:44px; height:44px; border-radius:11px;
        display:flex; align-items:center; justify-content:center;
        font-size:20px; flex-shrink:0; margin-bottom:14px;
    }
    .att-stat-icon.indigo  { background:#eef2ff; color:#6366f1; }
    .att-stat-icon.emerald { background:#d1fae5; color:#059669; }
    .att-stat-icon.amber   { background:#fef3c7; color:#d97706; }
    .att-stat-icon.rose    { background:#ffe4e6; color:#f43f5e; }

    .att-stat-label { font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.8px; color:#94a3b8; }
    .att-stat-value { font-size:32px; font-weight:800; color:#0f172a; line-height:1.1; margin:6px 0 3px; }
    .att-stat-sub   { font-size:12px; color:#64748b; }

    /* filter bar */
    .filter-bar {
        display:flex; align-items:center; gap:10px; flex-wrap:wrap;
        padding:16px 20px; border-bottom:1px solid #f1f5f9;
        background:#fafafa;
    }
    .filter-bar select, .filter-bar input {
        padding:7px 12px; border:1px solid #e2e8f0; border-radius:9px;
        font-size:13px; color:#374151; background:white;
        transition:border .2s;
    }
    .filter-bar select:focus, .filter-bar input:focus {
        outline:none; border-color:#6366f1;
        box-shadow:0 0 0 3px rgba(99,102,241,.1);
    }
    .filter-btn {
        padding:7px 18px; background:#6366f1; color:white;
        border:none; border-radius:9px; font-size:13px; font-weight:600;
        cursor:pointer; transition:all .2s;
    }
    .filter-btn:hover { background:#4f46e5; transform:translateY(-1px); }

    /* table */
    .att-table { width:100%; border-collapse:collapse; }
    .att-table thead tr { background:#f8fafc; }
    .att-table thead th {
        padding:10px 18px; text-align:left;
        font-size:10px; font-weight:700; color:#94a3b8;
        text-transform:uppercase; letter-spacing:.8px;
    }
    .att-table tbody tr { border-top:1px solid #f1f5f9; transition:background .15s; }
    .att-table tbody tr:hover { background:#fafafa; }
    .att-table tbody td { padding:12px 18px; font-size:13px; color:#374151; }

    .badge {
        display:inline-flex; align-items:center; gap:4px;
        padding:3px 10px; border-radius:20px;
        font-size:11px; font-weight:600;
    }
    .badge-present { background:#d1fae5; color:#059669; }
    .badge-today   { background:#eef2ff; color:#6366f1; }

    /* today banner */
    .today-banner {
        display:flex; align-items:center; gap:12px;
        padding:14px 20px; border-radius:12px; margin-bottom:20px;
        font-size:14px; font-weight:500;
    }
    .today-banner.present { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
    .today-banner.absent  { background:#fef3c7; color:#92400e; border:1px solid #fde68a; }

    @keyframes fadeUp { from{opacity:0;transform:translateY(12px)} to{opacity:1;transform:translateY(0)} }
    .fu { animation:fadeUp .45s ease-out both; }
    .d1{animation-delay:.05s} .d2{animation-delay:.1s} .d3{animation-delay:.15s} .d4{animation-delay:.2s}
</style>

{{-- Today banner --}}
<div class="today-banner {{ $presentToday ? 'present' : 'absent' }} fu">
    <i class="ri-{{ $presentToday ? 'checkbox-circle' : 'time' }}-line" style="font-size:20px;"></i>
    <span>
        @if($presentToday)
            You are marked <strong>present</strong> today — {{ now()->format('l, F j, Y') }}
        @else
            You have <strong>not been marked present</strong> yet today — {{ now()->format('l, F j, Y') }}
        @endif
    </span>
</div>

{{-- Stat Cards --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
    <div class="att-stat indigo fu d1">
        <div class="att-stat-icon indigo"><i class="ri-calendar-check-line"></i></div>
        <div class="att-stat-label">Days Present</div>
        <div class="att-stat-value">{{ $daysThisMonth }}</div>
        <div class="att-stat-sub">This month</div>
    </div>
    <div class="att-stat emerald fu d2">
        <div class="att-stat-icon emerald"><i class="ri-briefcase-line"></i></div>
        <div class="att-stat-label">Working Days</div>
        <div class="att-stat-value">{{ $workingDays }}</div>
        <div class="att-stat-sub">Mon–Fri this month</div>
    </div>
    <div class="att-stat amber fu d3">
        <div class="att-stat-icon amber"><i class="ri-percent-line"></i></div>
        <div class="att-stat-label">Attendance Rate</div>
        <div class="att-stat-value">
            {{ $workingDays > 0 ? round(($daysThisMonth / $workingDays) * 100) : 0 }}%
        </div>
        <div class="att-stat-sub">Based on working days</div>
    </div>
    <div class="att-stat rose fu d4">
        <div class="att-stat-icon rose"><i class="ri-close-circle-line"></i></div>
        <div class="att-stat-label">Absences</div>
        <div class="att-stat-value">{{ max($workingDays - $daysThisMonth, 0) }}</div>
        <div class="att-stat-sub">Missed working days</div>
    </div>
</div>

{{-- Attendance Table --}}
<div class="att-card fu d3">
    {{-- Filter bar --}}
    <form method="GET" action="{{ route('instructor.attendance.mine') }}" class="filter-bar">
        <label style="font-size:13px;font-weight:600;color:#374151;">Filter:</label>
        <select name="month">
            @for($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>
                    {{ Carbon\Carbon::create()->month($m)->format('F') }}
                </option>
            @endfor
        </select>
        <select name="year">
            @for($y = now()->year; $y >= now()->year - 3; $y--)
                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
            @endfor
        </select>
        <button type="submit" class="filter-btn">
            <i class="ri-filter-line"></i> Apply
        </button>
        <span style="font-size:12px;color:#94a3b8;margin-left:auto;">
            Showing {{ $attendancesPaginated->total() }} record(s)
        </span>
    </form>

    {{-- Table --}}
    <div class="overflow-x-auto">
        <table class="att-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Date</th>
                    <th>Day</th>
                    <th>Time In</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($attendancesPaginated as $i => $record)
                <tr>
                    <td style="color:#94a3b8;font-size:12px;">
                        {{ $attendancesPaginated->firstItem() + $i }}
                    </td>
                    <td style="font-weight:600;color:#0f172a;">
                        {{ \Carbon\Carbon::parse($record->date)->format('F j, Y') }}
                    </td>
                    <td style="color:#64748b;">
                        {{ \Carbon\Carbon::parse($record->date)->format('l') }}
                    </td>
                    <td>
                        @if($record->time)
                            <span style="font-family:monospace;font-size:13px;font-weight:600;color:#374151;">
                                {{ \Carbon\Carbon::parse($record->time)->format('g:i A') }}
                            </span>
                        @else
                            <span style="color:#94a3b8;">—</span>
                        @endif
                    </td>
                    <td>
                        @if(\Carbon\Carbon::parse($record->date)->isToday())
                            <span class="badge badge-today">
                                <i class="ri-radio-button-line" style="font-size:10px;"></i> Today
                            </span>
                        @else
                            <span class="badge badge-present">
                                <i class="ri-check-line" style="font-size:10px;"></i> Present
                            </span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align:center;padding:48px 20px;color:#94a3b8;">
                        <i class="ri-calendar-line" style="font-size:32px;display:block;margin-bottom:8px;"></i>
                        No attendance records found for this period.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($attendancesPaginated->hasPages())
    <div style="padding:14px 18px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:between;">
        {{ $attendancesPaginated->appends(['month' => $month, 'year' => $year])->links() }}
    </div>
    @endif
</div>

@endsection
