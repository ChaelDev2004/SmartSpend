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

        if (! Auth::attempt($credentials)) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        $user = Auth::user();

        if ($user->isLoginDisabled()) {
            $message = \App\Models\User::loginDisabledMessage();
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => $message])
                ->onlyInput('email');
        }

        if ($user->isMemberAccount()) {
            $message = \App\Models\User::memberWebAuthBlockedMessage('login');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => $message])
                ->onlyInput('email')
                ->with('info', $message);
        }

        $request->session()->regenerate();

        try {
            \App\Services\NotificationService::notifySecretariesStaffLoggedIn($user);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to notify secretaries of login', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        return redirect()->intended($this->redirectTo($user));
    }

    protected function redirectTo($user)
    {
        return route($user->dashboardRouteName());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
