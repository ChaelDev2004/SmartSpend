<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DailyStationQrService;
use App\Services\InstructorAttendanceScanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DailyAttendanceQrController extends Controller
{
    public function __construct(
        private DailyStationQrService $qrService,
        private InstructorAttendanceScanService $scanService,
    ) {
        $this->middleware(['auth', 'role:sub_admin']);
    }

    public function show(): View
    {
        $code = $this->qrService->todayCode();
        $summary = $this->scanService->facultyGroupSummary();
        $routePrefix = 'subadmin';

        return view('subadmin.attendance-qr', compact('code', 'summary', 'routePrefix'));
    }

    public function showGroup(string $group): View
    {
        abort_unless(isset(InstructorAttendanceScanService::FACULTY_GROUPS[$group]), 404);

        $roster = $this->scanService->rosterForGroup($group);
        $routePrefix = 'subadmin';

        return view('subadmin.attendance-qr-group', compact('roster', 'routePrefix', 'group'));
    }

    public function generate(): RedirectResponse
    {
        $this->qrService->ensureToday(Auth::user(), false);

        return redirect()
            ->route('subadmin.attendance-qr')
            ->with('success', 'Today\'s attendance QR was generated.');
    }

    public function regenerate(): RedirectResponse
    {
        $this->qrService->ensureToday(Auth::user(), true);

        return redirect()
            ->route('subadmin.attendance-qr')
            ->with('success', 'Today\'s attendance QR was regenerated. The previous code no longer works.');
    }
}
