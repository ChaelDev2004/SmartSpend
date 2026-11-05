<?php

namespace App\Http\Livewire\Auth;

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember_me = false;

    public function mount(): void
    {
        $this->email = (string) old('email', '');
        $this->remember_me = (bool) old('remember_me', false);
    }

    protected function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required',
        ];
    }

    public function login()
    {
        $this->resetErrorBag();
        $this->validate();

        if (! Auth::attempt(
            ['email' => $this->email, 'password' => $this->password],
            $this->remember_me
        )) {
            $message = 'Invalid email or password. Please try again.';
            $this->addError('email', $message);
            $this->dispatch('swal', icon: 'error', title: 'Login failed', text: $message, showConfirmButton: true);
            return;
        }

        $user = Auth::user();

        // Franchising Admin (dean) accounts are fully removed from login.
        if ($user->isLoginDisabled()) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            $message = \App\Models\User::loginDisabledMessage();
            $this->addError('email', $message);
            $this->dispatch('swal', icon: 'error', title: 'Account removed', text: $message, showConfirmButton: true);
            return;
        }

        // Member roles (guest / working / non_working) are API-only — no web session.
        if ($user->isMemberAccount()) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            $message = \App\Models\User::memberWebAuthBlockedMessage('login');
            $this->addError('email', $message);
            $this->dispatch('swal', icon: 'info', title: 'Use the mobile app', text: $message, showConfirmButton: true);
            return;
        }

        // Archived users who log in are restored and reactivated automatically
        if ($user->archived_at) {
            \App\Services\UserArchiveService::restore($user, true);
            $user = $user->fresh();
            session()->flash('success', 'Welcome back! Your account has been restored and activated.');
        } elseif (($user->status ?? 'active') === 'inactive' || $user->is_active === false) {
            Auth::logout();
            request()->session()->invalidate();
            request()->session()->regenerateToken();

            $message = 'Your account is inactive. Please contact an administrator.';
            $this->addError('email', $message);
            $this->dispatch('swal', icon: 'warning', title: 'Account inactive', text: $message, showConfirmButton: true);
            return;
        }

        request()->session()->regenerate();

        if (method_exists($user, 'recordLogin')) {
            $user->recordLogin();
        }

        try {
            \App\Services\NotificationService::notifySecretariesStaffLoggedIn($user);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Failed to notify secretaries of login', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        if (!session()->has('success')) {
            session()->flash('success', 'Welcome back, ' . $user->name . '!');
        }

        $pendingJoin = session()->pull('pending_class_join_code');
        if ($pendingJoin && $user->role === 'cbma_student') {
            return redirect()->to(url('/student/join/qr/' . strtoupper((string) $pendingJoin)));
        }

        return redirect()->intended(route($user->dashboardRouteName()));
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
