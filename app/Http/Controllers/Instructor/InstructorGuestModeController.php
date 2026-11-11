<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\User;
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

        session([User::guestModeSessionKey() => true]);

        return redirect()
            ->route('guest.contents.index')
            ->with('success', 'Guest mode on. Browse content, events, and posts like a guest. Exit anytime to return to instructor tools.');
    }

    public function exit(): RedirectResponse
    {
        session()->forget(User::guestModeSessionKey());

        return redirect()
            ->route('instructor.dashboard')
            ->with('success', 'Returned to instructor mode.');
    }
}
