@extends('layouts.sub-admin')

@section('title', 'Reports & Analytics')
@section('icon', 'chart-bar')
@section('subtitle', 'Insights, trends and printable reports')

@section('header-actions')
    {{-- Date range form --}}
    <form method="GET" action="{{ route('subadmin.reports.index') }}" id="filterForm"
          style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <div style="display:flex; align-items:center; gap:6px; background:var(--surf); border:1px solid var(--bdr); border-radius:var(--rsm); padding:5px 10px; box-shadow:var(--sh-xs);">
            <i class="fas fa-calendar-alt" style="color:var(--t3); font-size:.8rem;"></i>
            <input type="date" name="from" value="{{ $from }}"
                   style="border:none; background:transparent; font-size:.82rem; color:var(--t1); outline:none; font-family:'DM Sans',sans-serif; width:130px;">
            <span style="color:var(--t3); font-size:.75rem;">→</span>
            <input type="date" name="to" value="{{ $to }}"
                   style="border:none; background:transparent; font-size:.82rem; color:var(--t1); outline:none; font-family:'DM Sans',sans-serif; width:130px;">
        </div>
        <button type="submit" class="btn-act pri" style="padding:7px 14px;">
            <i class="fas fa-filter"></i> Apply
        </button>
        <a href="{{ route('subadmin.reports.index') }}" class="btn-act sec" style="padding:7px 14px; text-decoration:none;">
            <i class="fas fa-rotate-left"></i> Reset
        </a>
    </form>
@endsection

@push('styles')
<style>
/* ══════════════════════════════════════════════════
   SCREEN STYLES
══════════════════════════════════════════════════ */
@keyframes fadeUp {
    from { opacity:0; transform:translateY(16px); }
    to   { opacity:1; transform:translateY(0); }
}
.rv { opacity:0; animation: fadeUp .4s cubic-bezier(.4,0,.2,1) forwards; }
.d1{animation-delay:.04s} .d2{animation-delay:.08s} .d3{animation-delay:.12s}
.d4{animation-delay:.16s} .d5{animation-delay:.20s} .d6{animation-delay:.24s}
.d7{animation-delay:.28s} .d8{animation-delay:.32s} .d9{animation-delay:.36s}
.d10{animation-delay:.40s} .d11{animation-delay:.44s} .d12{animation-delay:.48s}

/* ── Print bar (top of page) ── */
.print-bar {
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 10px;
    background: var(--surf); border: 1px solid var(--bdr);
    border-radius: 14px; padding: 12px 18px;
    margin-bottom: 20px; box-shadow: var(--sh-xs);
    transition: background .28s, border-color .28s;
}
.print-bar-left { display:flex; align-items:center; gap:10px; }
.print-bar-left .report-badge {
    background: linear-gradient(135deg, var(--brand), var(--brand-lt));
    color: #fff; font-size: .68rem; font-weight: 700;
    padding: 3px 10px; border-radius: 99px; letter-spacing: .05em;
    text-transform: uppercase;
}
.print-bar-left .date-range {
    font-size: .8rem; color: var(--t2); font-weight: 500;
}
.print-bar-left .date-range strong { color: var(--t1); }
.print-bar-right { display:flex; gap:8px; }
.pb-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 7px 14px; border-radius: var(--rsm);
    font-size: .8rem; font-weight: 600; cursor: pointer;
    font-family: 'DM Sans', sans-serif; border: none;
    transition: all .15s var(--ease); text-decoration: none;
}
.pb-btn.print-btn  { background:var(--brand); color:#fff; box-shadow:0 4px 12px rgba(99,102,241,.25); }
.pb-btn.print-btn:hover  { background:var(--brand-dk); transform:translateY(-1px); }
.pb-btn.export-btn { background:var(--surf); border:1px solid var(--bdr); color:var(--t1); box-shadow:var(--sh-xs); }
.pb-btn.export-btn:hover { background:var(--surf2); }

/* ── Summary KPI strip ── */
.kpi-strip {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 10px; margin-bottom: 20px;
}
@media(max-width:1199px){ .kpi-strip{ grid-template-columns:repeat(3,1fr); } }
@media(max-width:767px) { .kpi-strip{ grid-template-columns:repeat(2,1fr); } }
@media(max-width:480px) { .kpi-strip{ grid-template-columns:1fr; } }

.ks {
    background: var(--surf); border: 1px solid var(--bdr);
    border-radius: 14px; padding: 14px 16px;
    box-shadow: var(--sh-xs);
    transition: transform .2s var(--ease), box-shadow .2s var(--ease),
                background .28s, border-color .28s;
    position: relative; overflow: hidden;
}
.ks:hover { transform:translateY(-2px); box-shadow:var(--sh-sm); }
.ks::after { content:''; position:absolute; bottom:0; left:0; right:0; height:3px; border-radius:99px; }
.ks-0::after{background:#6366f1;} .ks-1::after{background:#10b981;} .ks-2::after{background:#ef4444;}
.ks-3::after{background:#0ea5e9;} .ks-4::after{background:#f59e0b;} .ks-5::after{background:#8b5cf6;}

.ks-val { font-family:'Sora',sans-serif; font-size:1.5rem; font-weight:800; color:var(--t1); line-height:1; letter-spacing:-1px; }
.ks-lbl { font-size:.62rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em; color:var(--t3); margin-top:3px; }
.ks-delta { font-size:.7rem; font-weight:600; margin-top:6px; }
.ks-delta.up   { color:#10b981; } .ks-delta.dn  { color:#ef4444; } .ks-delta.neu { color:var(--t3); }

/* ── Chart grid layouts ── */
.cg-2  { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:18px; }
.cg-3  { display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; margin-bottom:18px; }
.cg-13 { display:grid; grid-template-columns:2fr 1fr; gap:14px; margin-bottom:18px; }
.cg-31 { display:grid; grid-template-columns:1fr 2fr; gap:14px; margin-bottom:18px; }
@media(max-width:1099px){ .cg-2,.cg-13,.cg-31{ grid-template-columns:1fr; } }
@media(max-width:899px) { .cg-3{ grid-template-columns:1fr 1fr; } }
@media(max-width:599px) { .cg-3{ grid-template-columns:1fr; } }

/* ── Report card ── */
.rc {
    background: var(--surf); border:1px solid var(--bdr);
    border-radius:16px; box-shadow:var(--sh-sm); overflow:hidden;
    transition: box-shadow .2s var(--ease), background .28s, border-color .28s;
}
.rc:hover { box-shadow:var(--sh-md); }
.rc-head {
    padding:13px 18px 11px;
    border-bottom:1px solid var(--bdr2);
    background:var(--surf2);
    display:flex; align-items:center; justify-content:space-between;
    transition: background .28s, border-color .28s;
}
.rc-head h6 {
    font-family:'Sora',sans-serif; font-size:.87rem; font-weight:700;
    color:var(--t1); margin:0; display:flex; align-items:center; gap:7px;
    transition: color .28s;
}
.rc-head .rc-sub { font-size:.7rem; color:var(--t3); font-weight:500; }
.rc-body { padding:16px 18px; }

/* ── Data table ── */
.dt { width:100%; border-collapse:separate; border-spacing:0; }
.dt thead th {
    font-size:.62rem; font-weight:700; text-transform:uppercase; letter-spacing:.08em;
    color:var(--t3); padding:.6rem .9rem; background:var(--surf2);
    border-bottom:1px solid var(--bdr); white-space:nowrap;
    transition: background .28s, color .28s, border-color .28s;
}
.dt tbody td {
    padding:.75rem .9rem; font-size:.83rem; color:var(--t1);
    border-top:1px solid var(--bdr2); vertical-align:middle;
    transition: background .12s, color .28s;
}
.dt tbody tr:hover td { background:var(--surf2); }
.dt .num { font-family:'Sora',sans-serif; font-weight:700; color:var(--t1); }

/* ── Progress bar in table ── */
.tpb { height:5px; background:var(--bdr); border-radius:99px; overflow:hidden; min-width:80px; }
.tpb-fill { height:100%; border-radius:99px; transition:width .5s var(--ease); }

/* ── Chip ── */
.chip-sm { font-size:.62rem; font-weight:700; padding:2px 8px; border-radius:99px; display:inline-flex; align-items:center; gap:4px; }
.chip-sm::before { content:''; width:5px; height:5px; border-radius:50%; }
.cok  { background:rgba(16,185,129,.1);  color:#10b981; } .cok::before  { background:#10b981; }
.cerr { background:rgba(239,68,68,.1);   color:#ef4444; } .cerr::before { background:#ef4444; }
.cwrn { background:rgba(245,158,11,.1);  color:#f59e0b; } .cwrn::before { background:#f59e0b; }
.cinf { background:rgba(59,130,246,.1);  color:#3b82f6; } .cinf::before { background:#3b82f6; }

/* ── Legend strip ── */
.leg { display:flex; align-items:center; gap:12px; flex-wrap:wrap; margin-top:8px; }
.leg-i { display:flex; align-items:center; gap:5px; font-size:.72rem; font-weight:600; color:var(--t2); }
.leg-d { width:8px; height:8px; border-radius:50%; flex-shrink:0; }

/* ── Section separator ── */
.sec-sep {
    display:flex; align-items:center; gap:10px;
    margin:24px 0 16px;
}
.sec-sep h4 {
    font-family:'Sora',sans-serif; font-size:.95rem; font-weight:800;
    color:var(--t1); margin:0; white-space:nowrap;
    transition:color .28s;
}
.sec-sep::after {
    content:''; flex:1; height:1px;
    background:linear-gradient(90deg, var(--bdr), transparent);
}

/* ══════════════════════════════════════════════════
   PRINT STYLES  ← the important part
══════════════════════════════════════════════════ */
@media print {
    /* Hide layout chrome */
    #topbar, #sidebar, .print-bar .print-bar-right,
    #sidebarToggle, .ph-wrap .d-flex.gap-2,
    .breadcrumb, .page-sub,
    .toast-stack, .ss-al { display:none !important; }

    /* Reset body */
    body, #main {
        margin: 0 !important; padding: 0 !important;
        background: #fff !important; color: #111 !important;
        font-family: 'DM Sans', sans-serif !important;
    }
    #main { margin-left:0 !important; margin-top:0 !important; }
    .cw   { max-width:100% !important; }

    /* Print header */
    .print-header { display:block !important; }

    /* Force all chart cards to be visible, no hover transform */
    .rv { opacity:1 !important; animation:none !important; }
    .rc,.ks,.kpi-strip,.cg-2,.cg-3,.cg-13,.cg-31 { box-shadow:none !important; transform:none !important; }
    .rc { border:1px solid #ddd !important; page-break-inside:avoid; }

    /* Two-col grid prints side-by-side */
    .cg-2, .cg-13, .cg-31 { grid-template-columns:1fr 1fr !important; }
    .cg-3 { grid-template-columns:1fr 1fr 1fr !important; }
    .kpi-strip { grid-template-columns:repeat(3,1fr) !important; }

    /* Colors for print */
    :root {
        --surf:  #fff;
        --surf2: #f9f9f9;
        --bdr:   #e0e0e0;
        --bdr2:  #ebebeb;
        --t1:    #111;
        --t2:    #444;
        --t3:    #888;
    }

    /* Page settings */
    @page {
        margin: 18mm 15mm;
        size: A4 landscape;
    }
    @page :first {
        margin-top: 10mm;
    }

    /* Canvas charts → printed at fixed size */
    canvas { max-height: 200px !important; }

    .rc-head { background: #f5f5f5 !important; }
    .dt thead th { background:#f5f5f5 !important; }

    /* Page break helpers */
    .pb-before { page-break-before: always; }
    .pb-avoid  { page-break-inside: avoid; }

    /* Section separators */
    .sec-sep::after { background: #ccc; }
}

/* Print header — hidden on screen */
.print-header { display:none; }
</style>
@endpush

@section('content')

{{-- ════════════════════════════════════════════
     PRINT HEADER (shown only when printing)
════════════════════════════════════════════ --}}
<div class="print-header" style="margin-bottom:24px; padding-bottom:16px; border-bottom:2px solid #ddd;">
    <div style="display:flex; align-items:flex-start; justify-content:space-between;">
        <div>
            <div style="font-family:'Sora',sans-serif; font-size:1.4rem; font-weight:800; color:#111; letter-spacing:-.5px;">
                SmartSpend — Reports &amp; Analytics
            </div>
            <div style="font-size:.82rem; color:#555; margin-top:3px;">
                Report period: <strong>{{ \Carbon\Carbon::parse($from)->format('M d, Y') }}</strong>
                to <strong>{{ \Carbon\Carbon::parse($to)->format('M d, Y') }}</strong>
            </div>
        </div>
        <div style="text-align:right; font-size:.75rem; color:#777;">
            <div>Generated: {{ now()->format('M d, Y H:i') }}</div>
            <div>Prepared by: {{ Auth::user()->name }}</div>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════
     PRINT CONTROL BAR
════════════════════════════════════════════ --}}
<div class="print-bar rv d1">
    <div class="print-bar-left">
        <span class="report-badge"><i class="fas fa-file-chart-column me-1"></i>Analytics Report</span>
        <span class="date-range">
            Period: <strong>{{ \Carbon\Carbon::parse($from)->format('M d, Y') }}</strong>
            &nbsp;→&nbsp;
            <strong>{{ \Carbon\Carbon::parse($to)->format('M d, Y') }}</strong>
            <span style="color:var(--t3); margin-left:6px;">({{ \Carbon\Carbon::parse($from)->diffInDays($to) + 1 }} days)</span>
        </span>
    </div>
    <div class="print-bar-right">
        <a href="{{ route('subadmin.reports.export', request()->query()) }}"
           class="pb-btn export-btn">
            <i class="fas fa-file-csv"></i> Export CSV
        </a>
        <button onclick="window.print()" class="pb-btn print-btn">
            <i class="fas fa-print"></i> Print / PDF
        </button>
    </div>
</div>

{{-- ════════════════════════════════════════════
     KPI SUMMARY STRIP
════════════════════════════════════════════ --}}
<div class="kpi-strip rv d2">
    <div class="ks ks-0">
        <div class="ks-val">{{ $stats['total_content'] }}</div>
        <div class="ks-lbl">Total Content</div>
        <div class="ks-delta neu"><i class="fas fa-layer-group me-1"></i>In period</div>
    </div>
    <div class="ks ks-1">
        <div class="ks-val">{{ $stats['approved_content'] }}</div>
        <div class="ks-lbl">Approved</div>
        <div class="ks-delta up">
            <i class="fas fa-arrow-up me-1"></i>
            {{ $stats['total_content'] > 0 ? round(($stats['approved_content']/$stats['total_content'])*100) : 0 }}% rate
        </div>
    </div>
    <div class="ks ks-2">
        <div class="ks-val">{{ $stats['rejected_content'] }}</div>
        <div class="ks-lbl">Rejected</div>
        <div class="ks-delta {{ $stats['rejected_content'] > 0 ? 'dn' : 'up' }}">
            <i class="fas fa-{{ $stats['rejected_content'] > 0 ? 'arrow-down' : 'check' }} me-1"></i>
            {{ $stats['total_content'] > 0 ? round(($stats['rejected_content']/$stats['total_content'])*100) : 0 }}%
        </div>
    </div>
    <div class="ks ks-3">
        <div class="ks-val">{{ $stats['total_events'] }}</div>
        <div class="ks-lbl">Events</div>
        <div class="ks-delta neu">
            <i class="fas fa-calendar me-1"></i>{{ $stats['upcoming_events'] }} upcoming
        </div>
    </div>
    <div class="ks ks-4">
        <div class="ks-val">{{ $stats['total_users'] }}</div>
        <div class="ks-lbl">Total Users</div>
        <div class="ks-delta up">
            <i class="fas fa-user-check me-1"></i>{{ $stats['active_users'] }} active
        </div>
    </div>
    <div class="ks ks-5">
        <div class="ks-val">{{ $stats['new_users'] }}</div>
        <div class="ks-lbl">New Users</div>
        <div class="ks-delta {{ $stats['new_users'] > 0 ? 'up' : 'neu' }}">
            <i class="fas fa-user-plus me-1"></i>In period
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════
     SECTION 1 — CONTENT ANALYTICS
════════════════════════════════════════════ --}}
<div class="sec-sep rv d3">
    <h4><i class="fas fa-file-alt" style="color:var(--brand); margin-right:8px;"></i>Content Analytics</h4>
</div>

<div class="cg-13 rv d4">

    {{-- Daily content creation trend --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-chart-area" style="color:#6366f1;"></i> Daily Content Activity</h6>
            <span class="rc-sub">Approvals vs Submissions</span>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:220px;">
                <canvas id="contentTrend"></canvas>
            </div>
            <div class="leg">
                <span class="leg-i"><span class="leg-d" style="background:#6366f1;"></span>Submitted</span>
                <span class="leg-i"><span class="leg-d" style="background:#10b981;"></span>Approved</span>
                <span class="leg-i"><span class="leg-d" style="background:#ef4444;"></span>Rejected</span>
            </div>
        </div>
    </div>

    {{-- Content status breakdown --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-chart-pie" style="color:#f59e0b;"></i> Status Breakdown</h6>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:180px;">
                <canvas id="contentPie"></canvas>
            </div>
            <div class="leg" style="justify-content:center; margin-top:10px;">
                <span class="leg-i"><span class="leg-d" style="background:#6366f1;"></span>Pending ({{ $stats['pending_content'] }})</span>
                <span class="leg-i"><span class="leg-d" style="background:#10b981;"></span>Approved ({{ $stats['approved_content'] }})</span>
                <span class="leg-i"><span class="leg-d" style="background:#ef4444;"></span>Rejected ({{ $stats['rejected_content'] }})</span>
            </div>
        </div>
    </div>

</div>

{{-- Content summary table --}}
<div class="rc rv d5" style="margin-bottom:18px;">
    <div class="rc-head">
        <h6><i class="fas fa-table" style="color:#6366f1;"></i> Content Summary by Status</h6>
        <span class="rc-sub">Period: {{ \Carbon\Carbon::parse($from)->format('M d') }} – {{ \Carbon\Carbon::parse($to)->format('M d, Y') }}</span>
    </div>
    <div style="overflow-x:auto;">
        <table class="dt">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Count</th>
                    <th>% of Total</th>
                    <th>Share</th>
                    <th>Trend</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $contentRows = [
                        ['status'=>'Pending',  'count'=>$stats['pending_content'],  'cls'=>'cwrn', 'color'=>'#f59e0b'],
                        ['status'=>'Approved', 'count'=>$stats['approved_content'], 'cls'=>'cok',  'color'=>'#10b981'],
                        ['status'=>'Rejected', 'count'=>$stats['rejected_content'], 'cls'=>'cerr', 'color'=>'#ef4444'],
                    ];
                    $cTotal = max($stats['total_content'], 1);
                @endphp
                @foreach($contentRows as $row)
                <tr>
                    <td><span class="chip-sm {{ $row['cls'] }}">{{ $row['status'] }}</span></td>
                    <td><span class="num">{{ $row['count'] }}</span></td>
                    <td style="color:var(--t2);">{{ round(($row['count']/$cTotal)*100, 1) }}%</td>
                    <td>
                        <div class="tpb">
                            <div class="tpb-fill" style="width:{{ round(($row['count']/$cTotal)*100) }}%; background:{{ $row['color'] }};"></div>
                        </div>
                    </td>
                    <td style="color:var(--t3); font-size:.75rem;">—</td>
                </tr>
                @endforeach
                <tr style="font-weight:700;">
                    <td><span style="color:var(--t1); font-weight:700;">Total</span></td>
                    <td><span class="num">{{ $stats['total_content'] }}</span></td>
                    <td>100%</td>
                    <td>—</td>
                    <td>—</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

{{-- ════════════════════════════════════════════
     SECTION 2 — EVENT ANALYTICS
════════════════════════════════════════════ --}}
<div class="sec-sep rv d6 pb-before" style="margin-top:32px;">
    <h4><i class="fas fa-calendar-alt" style="color:#0ea5e9; margin-right:8px;"></i>Event Analytics</h4>
</div>

<div class="cg-3 rv d7">

    {{-- Events by month --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-chart-bar" style="color:#0ea5e9;"></i> Events by Month</h6>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:190px;">
                <canvas id="eventsByMonth"></canvas>
            </div>
        </div>
    </div>

    {{-- Event status donut --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-circle-half-stroke" style="color:#10b981;"></i> Event Statuses</h6>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:160px;">
                <canvas id="eventStatusPie"></canvas>
            </div>
            <div class="leg" style="justify-content:center; margin-top:10px; flex-wrap:wrap;">
                @foreach($eventStatuses as $es)
                <span class="leg-i">
                    <span class="leg-d" style="background:{{ ['approved'=>'#10b981','pending'=>'#f59e0b','cancelled'=>'#ef4444','completed'=>'#0ea5e9'][$es->status] ?? '#6366f1' }};"></span>
                    {{ ucfirst($es->status) }} ({{ $es->count }})
                </span>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Upcoming vs past --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-chart-line" style="color:#f59e0b;"></i> Upcoming vs Past</h6>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:160px;">
                <canvas id="upcomingPast"></canvas>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-top:12px;">
                <div style="background:rgba(14,165,233,.07); border-radius:10px; padding:10px; text-align:center; border:1px solid var(--bdr);">
                    <div style="font-family:'Sora',sans-serif; font-size:1.4rem; font-weight:800; color:#0ea5e9;">{{ $stats['upcoming_events'] }}</div>
                    <div style="font-size:.62rem; font-weight:700; color:var(--t3); text-transform:uppercase; letter-spacing:.06em;">Upcoming</div>
                </div>
                <div style="background:rgba(107,114,128,.07); border-radius:10px; padding:10px; text-align:center; border:1px solid var(--bdr);">
                    <div style="font-family:'Sora',sans-serif; font-size:1.4rem; font-weight:800; color:var(--t2);">{{ $stats['past_events'] }}</div>
                    <div style="font-size:.62rem; font-weight:700; color:var(--t3); text-transform:uppercase; letter-spacing:.06em;">Past</div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Events detail table --}}
<div class="rc rv d8" style="margin-bottom:18px;">
    <div class="rc-head">
        <h6><i class="fas fa-table" style="color:#0ea5e9;"></i> Recent Events Detail</h6>
        <span class="rc-sub">Latest {{ count($recentEvents) }} events</span>
    </div>
    <div style="overflow-x:auto;">
        <table class="dt">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Title</th>
                    <th>Date</th>
                    <th>Location</th>
                    <th>Creator</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentEvents as $i => $ev)
                <tr>
                    <td style="color:var(--t3);">{{ $i+1 }}</td>
                    <td style="font-weight:600; max-width:220px;">{{ Str::limit($ev->title, 40) }}</td>
                    <td style="white-space:nowrap; font-size:.78rem;">
                        {{ $ev->event_date->format('M d, Y') }}<br>
                        <span style="color:var(--t3);">{{ $ev->event_date->diffForHumans() }}</span>
                    </td>
                    <td style="color:var(--t2);">{{ $ev->location ?? '—' }}</td>
                    <td style="color:var(--t2);">{{ $ev->creator->name ?? 'N/A' }}</td>
                    <td>
                        <span class="chip-sm {{ $ev->status==='approved'?'cok':($ev->status==='cancelled'?'cerr':'cwrn') }}">
                            {{ ucfirst($ev->status) }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align:center; color:var(--t3); padding:24px;">No events in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ════════════════════════════════════════════
     SECTION 3 — USER ANALYTICS
════════════════════════════════════════════ --}}
<div class="sec-sep rv d9 pb-before" style="margin-top:32px;">
    <h4><i class="fas fa-users" style="color:#f59e0b; margin-right:8px;"></i>User Analytics</h4>
</div>

<div class="cg-2 rv d10">

    {{-- User growth chart --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-user-plus" style="color:#f59e0b;"></i> User Registrations Over Time</h6>
            <span class="rc-sub">Daily new registrations</span>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:210px;">
                <canvas id="userGrowth"></canvas>
            </div>
            <div class="leg">
                <span class="leg-i"><span class="leg-d" style="background:#f59e0b;"></span>New Registrations</span>
            </div>
        </div>
    </div>

    {{-- Role distribution --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-user-tag" style="color:#8b5cf6;"></i> Users by Role</h6>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:180px;">
                <canvas id="roleBar"></canvas>
            </div>
            <div style="margin-top:12px; overflow-x:auto;">
                <table class="dt">
                    <thead><tr><th>Role</th><th>Count</th><th>Share</th></tr></thead>
                    <tbody>
                        @foreach($roleCounts as $role => $count)
                        <tr>
                            <td style="text-transform:capitalize;">{{ str_replace('_',' ',$role) }}</td>
                            <td><span class="num">{{ $count }}</span></td>
                            <td>
                                <div class="tpb">
                                    <div class="tpb-fill" style="width:{{ $stats['total_users']>0?round(($count/$stats['total_users'])*100):0 }}%; background:#8b5cf6;"></div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

{{-- User activity heatmap substitute — daily active rate --}}
<div class="rc rv d11" style="margin-bottom:18px;">
    <div class="rc-head">
        <h6><i class="fas fa-chart-column" style="color:#f59e0b;"></i> Active vs Inactive Users</h6>
        <span class="rc-sub">Full user base</span>
    </div>
    <div class="rc-body">
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:14px;">
            @php
                $userMetrics = [
                    ['label'=>'Total Users',    'val'=>$stats['total_users'],   'color'=>'#f59e0b', 'icon'=>'users'],
                    ['label'=>'Active',         'val'=>$stats['active_users'],  'color'=>'#10b981', 'icon'=>'user-check'],
                    ['label'=>'Inactive',       'val'=>$stats['inactive_users'],'color'=>'#ef4444', 'icon'=>'user-xmark'],
                    ['label'=>'New This Period','val'=>$stats['new_users'],     'color'=>'#6366f1', 'icon'=>'user-plus'],
                    ['label'=>'Admins',         'val'=>$roleCounts['sub_admin']   ?? 0, 'color'=>'#0ea5e9','icon'=>'user-shield'],
                    ['label'=>'Students',       'val'=>$roleCounts['cbma_student'] ?? 0,'color'=>'#8b5cf6','icon'=>'graduation-cap'],
                ];
            @endphp
            @foreach($userMetrics as $um)
            <div style="background:var(--surf2); border:1px solid var(--bdr); border-radius:12px; padding:14px 16px; display:flex; align-items:center; gap:12px; transition:background .28s,border-color .28s;">
                <div style="width:38px; height:38px; border-radius:10px; background:{{ $um['color'] }}1a; display:flex; align-items:center; justify-content:center; color:{{ $um['color'] }}; font-size:.9rem; flex-shrink:0;">
                    <i class="fas fa-{{ $um['icon'] }}"></i>
                </div>
                <div>
                    <div style="font-family:'Sora',sans-serif; font-size:1.3rem; font-weight:800; color:var(--t1); line-height:1;">{{ $um['val'] }}</div>
                    <div style="font-size:.65rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--t3); margin-top:2px;">{{ $um['label'] }}</div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════
     SECTION 4 — COMBINED OVERVIEW
════════════════════════════════════════════ --}}
<div class="sec-sep rv d12 pb-before" style="margin-top:32px;">
    <h4><i class="fas fa-layer-group" style="color:#8b5cf6; margin-right:8px;"></i>Combined Platform Overview</h4>
</div>

<div class="cg-2 rv d12">

    {{-- Radar: overall health --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-radar" style="color:#8b5cf6;"></i> Platform Health Radar</h6>
            <span class="rc-sub">Normalized 0–100</span>
        </div>
        <div class="rc-body">
            <div style="position:relative; height:240px;">
                <canvas id="platformRadar"></canvas>
            </div>
        </div>
    </div>

    {{-- Summary report card --}}
    <div class="rc">
        <div class="rc-head">
            <h6><i class="fas fa-file-lines" style="color:#8b5cf6;"></i> Executive Summary</h6>
        </div>
        <div class="rc-body" style="font-size:.85rem; line-height:1.7; color:var(--t2);">
            <p style="margin:0 0 10px;">
                During the period <strong style="color:var(--t1);">{{ \Carbon\Carbon::parse($from)->format('M d, Y') }}</strong>
                through <strong style="color:var(--t1);">{{ \Carbon\Carbon::parse($to)->format('M d, Y') }}</strong>,
                the platform processed
                <strong style="color:#6366f1;">{{ $stats['total_content'] }} content items</strong>,
                of which
                <strong style="color:#10b981;">{{ $stats['approved_content'] }} ({{ $stats['total_content']>0?round(($stats['approved_content']/$stats['total_content'])*100):0 }}%) were approved</strong>
                and <strong style="color:#ef4444;">{{ $stats['rejected_content'] }} were rejected</strong>.
            </p>
            <p style="margin:0 0 10px;">
                A total of <strong style="color:#0ea5e9;">{{ $stats['total_events'] }} events</strong> were recorded,
                with <strong style="color:#0ea5e9;">{{ $stats['upcoming_events'] }} upcoming</strong>
                and {{ $stats['past_events'] }} already completed.
            </p>
            <p style="margin:0 0 14px;">
                The user base stands at <strong style="color:#f59e0b;">{{ $stats['total_users'] }} users</strong>,
                with a <strong style="color:#10b981;">{{ $stats['total_users']>0?round(($stats['active_users']/$stats['total_users'])*100):0 }}% active rate</strong>.
                <strong style="color:#6366f1;">{{ $stats['new_users'] }} new users</strong> registered in this period.
            </p>
            <hr style="border-color:var(--bdr); margin:12px 0;">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px;">
                @php
                    $apRate   = $stats['total_content']>0 ? round(($stats['approved_content']/$stats['total_content'])*100) : 0;
                    $actRate  = $stats['total_users']>0   ? round(($stats['active_users']/$stats['total_users'])*100)       : 0;
                    $upRate   = $stats['total_events']>0  ? round(($stats['upcoming_events']/$stats['total_events'])*100)   : 0;
                @endphp
                <div style="background:rgba(16,185,129,.07); border-radius:10px; padding:10px 12px; border:1px solid var(--bdr);">
                    <div style="font-family:'Sora',sans-serif; font-size:1.2rem; font-weight:800; color:#10b981;">{{ $apRate }}%</div>
                    <div style="font-size:.63rem; font-weight:700; color:var(--t3); text-transform:uppercase; letter-spacing:.06em;">Approval Rate</div>
                </div>
                <div style="background:rgba(245,158,11,.07); border-radius:10px; padding:10px 12px; border:1px solid var(--bdr);">
                    <div style="font-family:'Sora',sans-serif; font-size:1.2rem; font-weight:800; color:#f59e0b;">{{ $actRate }}%</div>
                    <div style="font-size:.63rem; font-weight:700; color:var(--t3); text-transform:uppercase; letter-spacing:.06em;">User Activity</div>
                </div>
                <div style="background:rgba(14,165,233,.07); border-radius:10px; padding:10px 12px; border:1px solid var(--bdr);">
                    <div style="font-family:'Sora',sans-serif; font-size:1.2rem; font-weight:800; color:#0ea5e9;">{{ $upRate }}%</div>
                    <div style="font-size:.63rem; font-weight:700; color:var(--t3); text-transform:uppercase; letter-spacing:.06em;">Events Upcoming</div>
                </div>
                <div style="background:rgba(99,102,241,.07); border-radius:10px; padding:10px 12px; border:1px solid var(--bdr);">
                    <div style="font-family:'Sora',sans-serif; font-size:1.2rem; font-weight:800; color:#6366f1;">{{ $stats['pending_content'] }}</div>
                    <div style="font-size:.63rem; font-weight:700; color:var(--t3); text-transform:uppercase; letter-spacing:.06em;">Awaiting Review</div>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Print footer --}}
<div style="display:none;" id="printFooter"
     style="margin-top:32px; padding-top:12px; border-top:1px solid #ddd;
            font-size:.72rem; color:#888; display:flex; justify-content:space-between;">
    <span>SmartSpend Admin System — Confidential</span>
    <span>Page <span class="page-num"></span></span>
</div>

@endsection

{{-- ════════════════════════════════════════════
     CHART SCRIPTS
════════════════════════════════════════════ --}}
@push('scripts')
<script>
/* ─── Theme helper ─── */
function cc() {
    const dark = document.documentElement.dataset.theme === 'dark';
    return {
        grid:   dark ? 'rgba(255,255,255,.07)' : 'rgba(0,0,0,.06)',
        lbl:    dark ? '#8b92b8' : '#64748b',
    };
}

/* ─── Palette ─── */
const C = {
    indigo:'#6366f1', indigoA:'rgba(99,102,241,.15)',
    emerald:'#10b981',emeraldA:'rgba(16,185,129,.15)',
    sky:'#0ea5e9',    skyA:'rgba(14,165,233,.15)',
    amber:'#f59e0b',  amberA:'rgba(245,158,11,.15)',
    red:'#ef4444',    redA:'rgba(239,68,68,.15)',
    violet:'#8b5cf6', violetA:'rgba(139,92,246,.15)',
};

Chart.defaults.font.family = "'DM Sans', sans-serif";
Chart.defaults.font.size   = 11;

/* ─── Data from controller ─── */
const trendDates    = {!! json_encode($trendDates) !!};
const trendPending  = {!! json_encode($trendPending) !!};
const trendApproved = {!! json_encode($trendApproved) !!};
const trendRejected = {!! json_encode($trendRejected) !!};

const evMonthLabels = {!! json_encode($eventMonthLabels) !!};
const evMonthCounts = {!! json_encode($eventMonthCounts) !!};

const evStatusLabels = {!! json_encode($eventStatusLabels) !!};
const evStatusCounts = {!! json_encode($eventStatusCounts) !!};

const userGrowthDates  = {!! json_encode($userGrowthDates) !!};
const userGrowthCounts = {!! json_encode($userGrowthCounts) !!};

const roleLabels = {!! json_encode(array_keys($roleCounts)) !!}.map(r=>r.replace('_',' ').replace(/\b\w/g,c=>c.toUpperCase()));
const roleValues = {!! json_encode(array_values($roleCounts)) !!};

/* ─── Charts registry ─── */
const _C = {};

function buildAll() {
    const t = cc();

    /* 1 — Content Trend (multi-line) */
    _C.contentTrend = new Chart(document.getElementById('contentTrend'), {
        type:'line',
        data:{
            labels: trendDates,
            datasets:[
                { label:'Submitted', data:trendPending,  borderColor:C.indigo,  backgroundColor:C.indigoA,  tension:.4, fill:true, pointRadius:3, borderWidth:2 },
                { label:'Approved',  data:trendApproved, borderColor:C.emerald, backgroundColor:C.emeraldA, tension:.4, fill:true, pointRadius:3, borderWidth:2 },
                { label:'Rejected',  data:trendRejected, borderColor:C.red,     backgroundColor:C.redA,     tension:.4, fill:true, pointRadius:3, borderWidth:2 },
            ]
        },
        options:{
            responsive:true, maintainAspectRatio:false,
            plugins:{legend:{display:false}},
            scales:{
                x:{grid:{color:t.grid},ticks:{color:t.lbl,maxTicksLimit:10}},
                y:{beginAtZero:true,grid:{color:t.grid},ticks:{color:t.lbl,stepSize:1}}
            }
        }
    });

    /* 2 — Content Pie */
    _C.contentPie = new Chart(document.getElementById('contentPie'), {
        type:'doughnut',
        data:{
            labels:['Pending','Approved','Rejected'],
            datasets:[{
                data:[{{ $stats['pending_content'] }},{{ $stats['approved_content'] }},{{ $stats['rejected_content'] }}],
                backgroundColor:[C.indigo,C.emerald,C.red],
                borderWidth:0, hoverOffset:6
            }]
        },
        options:{
            responsive:true,maintainAspectRatio:false,cutout:'70%',
            plugins:{legend:{display:false}}
        }
    });

    /* 3 — Events by Month */
    _C.evMonth = new Chart(document.getElementById('eventsByMonth'), {
        type:'bar',
        data:{
            labels:evMonthLabels,
            datasets:[{
                label:'Events',data:evMonthCounts,
                backgroundColor:C.skyA,borderColor:C.sky,borderWidth:2,borderRadius:6
            }]
        },
        options:{
            responsive:true,maintainAspectRatio:false,
            plugins:{legend:{display:false}},
            scales:{
                x:{grid:{display:false},ticks:{color:t.lbl}},
                y:{beginAtZero:true,grid:{color:t.grid},ticks:{color:t.lbl,stepSize:1}}
            }
        }
    });

    /* 4 — Event Status Pie */
    const statusPalette = {approved:C.emerald,pending:C.amber,cancelled:C.red,completed:C.sky};
    _C.evStatus = new Chart(document.getElementById('eventStatusPie'), {
        type:'doughnut',
        data:{
            labels:evStatusLabels,
            datasets:[{
                data:evStatusCounts,
                backgroundColor:evStatusLabels.map(l=>statusPalette[l.toLowerCase()]||C.indigo),
                borderWidth:0,hoverOffset:5
            }]
        },
        options:{
            responsive:true,maintainAspectRatio:false,cutout:'65%',
            plugins:{legend:{display:false}}
        }
    });

    /* 5 — Upcoming vs Past (horizontal bar) */
    _C.upcomingPast = new Chart(document.getElementById('upcomingPast'), {
        type:'bar',
        data:{
            labels:['Upcoming','Past'],
            datasets:[{
                data:[{{ $stats['upcoming_events'] }},{{ $stats['past_events'] }}],
                backgroundColor:[C.skyA,C.indigoA],
                borderColor:[C.sky,C.indigo],
                borderWidth:2,borderRadius:8
            }]
        },
        options:{
            indexAxis:'y',
            responsive:true,maintainAspectRatio:false,
            plugins:{legend:{display:false}},
            scales:{
                x:{beginAtZero:true,grid:{color:t.grid},ticks:{color:t.lbl}},
                y:{grid:{display:false},ticks:{color:t.lbl}}
            }
        }
    });

    /* 6 — User Growth (filled area) */
    _C.userGrowth = new Chart(document.getElementById('userGrowth'), {
        type:'line',
        data:{
            labels:userGrowthDates,
            datasets:[{
                label:'New Users',data:userGrowthCounts,
                borderColor:C.amber,
                backgroundColor: ctx => {
                    const g = ctx.chart.ctx.createLinearGradient(0,0,0,200);
                    g.addColorStop(0,'rgba(245,158,11,.22)');
                    g.addColorStop(1,'rgba(245,158,11,0)');
                    return g;
                },
                tension:.45,fill:true,pointRadius:4,
                pointBackgroundColor:C.amber,borderWidth:2
            }]
        },
        options:{
            responsive:true,maintainAspectRatio:false,
            plugins:{legend:{display:false}},
            scales:{
                x:{grid:{color:t.grid},ticks:{color:t.lbl,maxTicksLimit:10}},
                y:{beginAtZero:true,grid:{color:t.grid},ticks:{color:t.lbl,stepSize:1}}
            }
        }
    });

    /* 7 — Role Distribution (horizontal bar) */
    const roleColors = ['#6366f1','#10b981','#f59e0b','#0ea5e9','#ef4444','#8b5cf6','#ec4899'];
    _C.roleBar = new Chart(document.getElementById('roleBar'), {
        type:'bar',
        data:{
            labels:roleLabels,
            datasets:[{
                data:roleValues,
                backgroundColor:roleLabels.map((_,i)=>roleColors[i%roleColors.length]+'33'),
                borderColor:roleLabels.map((_,i)=>roleColors[i%roleColors.length]),
                borderWidth:2,borderRadius:6
            }]
        },
        options:{
            indexAxis:'y',
            responsive:true,maintainAspectRatio:false,
            plugins:{legend:{display:false}},
            scales:{
                x:{beginAtZero:true,grid:{color:t.grid},ticks:{color:t.lbl}},
                y:{grid:{display:false},ticks:{color:t.lbl}}
            }
        }
    });

    /* 8 — Platform Health Radar */
    const tot   = Math.max({{ $stats['total_content'] }},1);
    const utot  = Math.max({{ $stats['total_users'] }},1);
    const etot  = Math.max({{ $stats['total_events'] }},1);
    _C.radar = new Chart(document.getElementById('platformRadar'), {
        type:'radar',
        data:{
            labels:['Approval Rate','User Activity','Event Coverage','New Growth','Content Volume'],
            datasets:[{
                label:'Platform',
                data:[
                    Math.round(({{ $stats['approved_content'] }}/tot)*100),
                    Math.round(({{ $stats['active_users'] }}/utot)*100),
                    Math.min(Math.round(({{ $stats['upcoming_events'] }}/etot)*100),100),
                    Math.min({{ $stats['new_users'] }},100),
                    Math.min({{ $stats['total_content'] }},100),
                ],
                backgroundColor:'rgba(139,92,246,.15)',
                borderColor:C.violet,
                borderWidth:2,
                pointBackgroundColor:C.violet,
                pointRadius:5,
            }]
        },
        options:{
            responsive:true,maintainAspectRatio:false,
            plugins:{legend:{display:false}},
            scales:{
                r:{
                    beginAtZero:true,max:100,
                    grid:{color:t.grid},
                    pointLabels:{color:t.lbl,font:{size:11}},
                    ticks:{display:false}
                }
            }
        }
    });
}

document.addEventListener('DOMContentLoaded', buildAll);

/* ─── Theme sync ─── */
document.getElementById('themeBtn')?.addEventListener('click', () => {
    requestAnimationFrame(() => {
        const t = cc();
        Object.values(_C).forEach(ch => {
            if (ch.options.scales) {
                Object.values(ch.options.scales).forEach(ax => {
                    if (ax.grid)        ax.grid.color        = t.grid;
                    if (ax.ticks)       ax.ticks.color       = t.lbl;
                    if (ax.pointLabels) ax.pointLabels.color = t.lbl;
                });
            }
            ch.update('none');
        });
    });
});

/* ─── Show print footer on print ─── */
window.addEventListener('beforeprint', () => {
    document.getElementById('printFooter').style.display = 'flex';
});
window.addEventListener('afterprint', () => {
    document.getElementById('printFooter').style.display = 'none';
});
</script>
@endpush
