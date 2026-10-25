<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('livewire.auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required','email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            // Role-based redirect
            return $this->redirectTo(Auth::user());
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    protected function redirectTo($user)
    {
        // Super Admin
        if ($user->role === 'super_admin') {
            return route('super-admin.dashboard');
        }

        // Admin / Dean (dean uses the admin dashboard)
        if ($user->isAdminAccount()) {
            return route('admin.dashboard');
        }

        // Guest, working, and non-working share one member dashboard
        if (in_array($user->role, \App\Models\User::memberRoles(), true)) {
            return route('nonWorking.dashboard');
        }

        // CBMA Students
        if ($user->role === 'cbma_student') {
            return route('student.dashboard');
        }

        // Instructor Admin
        if ($user->role === 'instructor_admin') {
            return route('instructor.dashboard');
        }

        // Sub Admin
        if ($user->role === 'sub_admin') {
            return route('sub-admin.dashboard');
        }

        if ($user->role === 'secretary') {
            return route('secretary.dashboard');
        }

        // Default fallback
        return route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
