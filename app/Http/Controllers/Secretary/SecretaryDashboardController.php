<?php

namespace App\Http\Controllers\Secretary;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use App\Services\InstructorAttendanceScanService;
use Illuminate\Http\Request;

class SecretaryDashboardController extends Controller
{
    public function __construct(private InstructorAttendanceScanService $attendance)
    {
        $this->middleware(['auth', 'role:secretary']);
    }

    public function index()
    {
        $roster = $this->attendance->todayRoster();

        $recent = Attendance::with(['instructor', 'scannedBy'])
            ->latest()
            ->limit(8)
            ->get();

        $people = User::peopleOverviewCounts();

        return view('secretary.dashboard', compact('roster', 'recent', 'people'));
    }

    public function logs(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = $validated['date'] ?? null;

        $logs = Attendance::with(['instructor', 'scannedBy'])
            ->when($date, fn ($query) => $query->whereDate('date', $date))
            ->orderByDesc('date')
            ->orderByDesc('time')
            ->paginate(20)
            ->withQueryString();

        return view('secretary.logs', compact('logs', 'date'));
    }
}
