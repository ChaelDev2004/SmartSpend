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
        $this->middleware(['auth', 'role:super_admin,admin,sub_admin']);
    }

    public function show(): View
    {
        $code = $this->qrService->todayCode();
        $summary = $this->scanService->facultyGroupSummary();
        $routePrefix = $this->routePrefix();

        return view($this->viewName(), compact('code', 'summary', 'routePrefix'));
    }

    public function showGroup(string $group): View
    {
        abort_unless(isset(InstructorAttendanceScanService::FACULTY_GROUPS[$group]), 404);

        $roster = $this->scanService->rosterForGroup($group);
        $routePrefix = $this->routePrefix();

        return view($this->groupViewName(), compact('roster', 'routePrefix', 'group'));
    }

    public function generate(): RedirectResponse
    {
        $this->qrService->ensureToday(Auth::user(), false);

        return redirect()
            ->route($this->routePrefix() . '.attendance-qr')
            ->with('success', 'Today\'s attendance QR was generated.');
    }

    public function regenerate(): RedirectResponse
    {
        $this->qrService->ensureToday(Auth::user(), true);

        return redirect()
            ->route($this->routePrefix() . '.attendance-qr')
            ->with('success', 'Today\'s attendance QR was regenerated. The previous code no longer works.');
    }

    private function routePrefix(): string
    {
        return Auth::user()?->role === 'sub_admin' ? 'subadmin' : 'superadmin';
    }

    private function viewName(): string
    {
        return Auth::user()?->role === 'sub_admin'
            ? 'subadmin.attendance-qr'
            : 'superadmin.attendance-qr';
    }

    private function groupViewName(): string
    {
        return Auth::user()?->role === 'sub_admin'
            ? 'subadmin.attendance-qr-group'
            : 'superadmin.attendance-qr-group';
    }
}
