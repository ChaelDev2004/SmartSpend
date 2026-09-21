<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:sub_admin']);
    }

    /**
     * Reports & Analytics page
     */
    public function index(Request $request)
    {
        // ── Date range ──────────────────────────────────────
        $from = $request->input('from', Carbon::now()->subDays(29)->toDateString());
        $to   = $request->input('to',   Carbon::now()->toDateString());

        try {
            $fromDate = Carbon::parse($from)->startOfDay();
            $toDate   = Carbon::parse($to)->endOfDay();
        } catch (\Throwable $e) {
            $fromDate = Carbon::now()->subDays(29)->startOfDay();
            $toDate   = Carbon::now()->endOfDay();
            $from = $fromDate->toDateString();
            $to = $toDate->toDateString();
        }

        if ($fromDate->gt($toDate)) {
            [$fromDate, $toDate] = [$toDate->copy()->startOfDay(), $fromDate->copy()->endOfDay()];
            $from = $fromDate->toDateString();
            $to = $toDate->toDateString();
        }

        // Cap chart loops to one year
        if ($fromDate->diffInDays($toDate) > 365) {
            $fromDate = $toDate->copy()->subDays(365)->startOfDay();
            $from = $fromDate->toDateString();
        }

        // ── Top-level stats ──────────────────────────────────
        $pendingContent  = Content::where('status', 'pending')->count();
        $approvedContent = Content::whereBetween('updated_at', [$fromDate, $toDate])
                                  ->where('status', 'approved')->count();
        $rejectedContent = Content::whereBetween('updated_at', [$fromDate, $toDate])
                                  ->where('status', 'rejected')->count();
        $totalContent    = Content::whereBetween('created_at', [$fromDate, $toDate])->count();

        $totalEvents    = Event::count();
        $upcomingEvents = Event::where('event_date', '>=', now())->count();
        $pastEvents     = Event::where('event_date', '<',  now())->count();

        $totalUsers    = User::count();
        $activeUsers   = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();
        $newUsers      = User::whereBetween('created_at', [$fromDate, $toDate])->count();

     $stats = [
    'pending_content'  => $pendingContent,
    'approved_content' => $approvedContent,
    'rejected_content' => $rejectedContent,
    'total_content'    => $totalContent,
    'total_events'     => $totalEvents,
    'upcoming_events'  => $upcomingEvents,
    'past_events'      => $pastEvents,
    'total_users'      => $totalUsers,
    'active_users'     => $activeUsers,
    'inactive_users'   => $inactiveUsers,
    'new_users'        => $newUsers,
];

        // ── Content daily trend (for line chart) ────────────
        $days       = (int) $fromDate->diffInDays($toDate) + 1;
        $trendDates = $trendPending = $trendApproved = $trendRejected = [];

        for ($i = 0; $i < $days; $i++) {
            $day  = $fromDate->copy()->addDays($i);
            $label = $day->format('M d');

            $trendDates[]    = $label;
            $trendPending[]  = Content::whereDate('created_at', $day)->where('status', 'pending')->count();
            $trendApproved[] = Content::whereDate('updated_at', $day)->where('status', 'approved')->count();
            $trendRejected[] = Content::whereDate('updated_at', $day)->where('status', 'rejected')->count();
        }

        // ── Event distribution by month (current year) ──────
        $eventDist = Event::selectRaw('MONTH(event_date) as month, COUNT(*) as count')
            ->whereYear('event_date', now()->year)
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $eventMonthLabels = $eventDist->map(fn($r) => date('M', mktime(0,0,0,$r->month,1)))->toArray();
        $eventMonthCounts = $eventDist->pluck('count')->toArray();

        // ── Event statuses ───────────────────────────────────
        $eventStatuses = Event::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get();

        $eventStatusLabels = $eventStatuses->pluck('status')->map(fn($s) => ucfirst($s))->toArray();
        $eventStatusCounts = $eventStatuses->pluck('count')->toArray();

        // ── Recent events (for table) ────────────────────────
        $recentEvents = Event::with('creator')
            ->whereBetween('created_at', [$fromDate, $toDate])
            ->latest()
            ->take(15)
            ->get();

        // ── User growth (daily registrations in period) ──────
        $userGrowthDates = $userGrowthCounts = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $fromDate->copy()->addDays($i);
            $userGrowthDates[]  = $day->format('M d');
            $userGrowthCounts[] = User::whereDate('created_at', $day)->count();
        }

        // ── Role counts ──────────────────────────────────────
        $roleCounts = User::selectRaw('role, COUNT(*) as count')
            ->groupBy('role')
            ->orderByDesc('count')
            ->pluck('count', 'role')
            ->toArray();

        return view('subadmin.reports.index', compact(
            'from', 'to', 'stats',
            'trendDates', 'trendPending', 'trendApproved', 'trendRejected',
            'eventMonthLabels', 'eventMonthCounts',
            'eventStatuses', 'eventStatusLabels', 'eventStatusCounts',
            'recentEvents',
            'userGrowthDates', 'userGrowthCounts',
            'roleCounts'
        ));
    }

    /**
     * Export report data as CSV
     */
    public function export(Request $request)
    {
        $from     = $request->input('from', Carbon::now()->subDays(29)->toDateString());
        $to       = $request->input('to',   Carbon::now()->toDateString());
        $fromDate = Carbon::parse($from)->startOfDay();
        $toDate   = Carbon::parse($to)->endOfDay();

        $filename = 'smartspend_report_' . $from . '_to_' . $to . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($fromDate, $toDate, $from, $to) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM for Excel
            fwrite($out, "\xEF\xBB\xBF");

            // ── Report header ────────────────────────────────
            fputcsv($out, ['SmartSpend — Reports & Analytics']);
            fputcsv($out, ['Period:', $from . ' to ' . $to]);
            fputcsv($out, ['Generated:', now()->format('Y-m-d H:i:s')]);
            fputcsv($out, ['Prepared by:', Auth::user()->name]);
            fputcsv($out, []);

            // ── Summary KPIs ─────────────────────────────────
            fputcsv($out, ['=== CONTENT SUMMARY ===']);
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['Total Content (period)',    Content::whereBetween('created_at', [$fromDate, $toDate])->count()]);
            fputcsv($out, ['Pending Content',           Content::where('status', 'pending')->count()]);
            fputcsv($out, ['Approved (period)',         Content::whereBetween('updated_at', [$fromDate, $toDate])->where('status','approved')->count()]);
            fputcsv($out, ['Rejected (period)',         Content::whereBetween('updated_at', [$fromDate, $toDate])->where('status','rejected')->count()]);
            fputcsv($out, []);

            fputcsv($out, ['=== EVENT SUMMARY ===']);
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['Total Events',    Event::count()]);
            fputcsv($out, ['Upcoming Events', Event::where('event_date', '>=', now())->count()]);
            fputcsv($out, ['Past Events',     Event::where('event_date', '<',  now())->count()]);
            fputcsv($out, []);

            fputcsv($out, ['=== USER SUMMARY ===']);
            fputcsv($out, ['Metric', 'Value']);
            fputcsv($out, ['Total Users',          User::count()]);
            fputcsv($out, ['Active Users',         User::where('is_active', true)->count()]);
            fputcsv($out, ['Inactive Users',       User::where('is_active', false)->count()]);
            fputcsv($out, ['New Users (period)',   User::whereBetween('created_at', [$fromDate, $toDate])->count()]);
            fputcsv($out, []);

            // ── Daily content trend ───────────────────────────
            fputcsv($out, ['=== DAILY CONTENT ACTIVITY ===']);
            fputcsv($out, ['Date', 'Pending Created', 'Approved', 'Rejected']);
            $days = (int) $fromDate->diffInDays(Carbon::parse($toDate)) + 1;
            for ($i = 0; $i < $days; $i++) {
                $day = $fromDate->copy()->addDays($i);
                fputcsv($out, [
                    $day->format('Y-m-d'),
                    Content::whereDate('created_at', $day)->where('status', 'pending')->count(),
                    Content::whereDate('updated_at', $day)->where('status', 'approved')->count(),
                    Content::whereDate('updated_at', $day)->where('status', 'rejected')->count(),
                ]);
            }
            fputcsv($out, []);

            // ── Event list ────────────────────────────────────
            fputcsv($out, ['=== EVENTS IN PERIOD ===']);
            fputcsv($out, ['ID', 'Title', 'Event Date', 'Location', 'Creator', 'Status', 'Created At']);
            Event::with('creator')
                ->whereBetween('created_at', [$fromDate, $toDate])
                ->latest()
                ->get()
                ->each(function ($ev) use ($out) {
                    fputcsv($out, [
                        $ev->id,
                        $ev->title,
                        $ev->event_date->format('Y-m-d'),
                        $ev->location ?? '',
                        $ev->creator->name ?? 'N/A',
                        $ev->status,
                        $ev->created_at->format('Y-m-d H:i'),
                    ]);
                });
            fputcsv($out, []);

            // ── User role breakdown ───────────────────────────
            fputcsv($out, ['=== USERS BY ROLE ===']);
            fputcsv($out, ['Role', 'Count', '% of Total']);
            $total = max(User::count(), 1);
            User::selectRaw('role, COUNT(*) as count')
                ->groupBy('role')
                ->orderByDesc('count')
                ->get()
                ->each(function ($r) use ($out, $total) {
                    fputcsv($out, [
                        str_replace('_', ' ', ucfirst($r->role)),
                        $r->count,
                        round(($r->count / $total) * 100, 1) . '%',
                    ]);
                });

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }
}
