<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class InstructorGuestModeController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:instructor_admin,instructor']);
    }

    public function enter(): RedirectResponse
    {
        $user = Auth::user();

        if (! $user || ! $user->isInstructorAccount()) {
            abort(403, 'Only instructors can switch into guest mode.');
        }

        $user->enterGuestMode();

        return redirect()
            ->route('guest.events.index')
            ->with('success', 'Guest mode on. Browse events and apply for franchise to earn. Exit anytime to return to instructor tools.');
    }

    public function exit(): RedirectResponse
    {
        Auth::user()?->exitGuestMode();

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Returned to instructor mode.');
    }
}
