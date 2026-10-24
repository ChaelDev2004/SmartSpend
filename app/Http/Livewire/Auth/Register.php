<?php

namespace App\Http\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $terms = false;

    public function mount(): void
    {
        $this->name = (string) old('name', '');
        $this->email = (string) old('email', '');
        $this->terms = (bool) old('terms', false);
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|min:3|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'terms' => 'accepted',
        ];
    }

    protected function messages(): array
    {
        return [
            'terms.accepted' => 'You must agree to the Terms and Conditions.',
            'password.confirmed' => 'Password confirmation does not match.',
        ];
    }

    public function register()
    {
        $this->resetErrorBag();

        try {
            $this->validate();
        } catch (ValidationException $e) {
            $first = collect($e->errors())->flatten()->first() ?? 'Please check the form and try again.';
            $this->dispatch('swal', icon: 'error', title: 'Sign up failed', text: $first, showConfirmButton: true);
            throw $e;
        }

        try {
            // Plain password — User model casts password with "hashed"
            $user = User::create([
                'name' => trim($this->name),
                'email' => strtolower(trim($this->email)),
                'password' => $this->password,
                'role' => 'guest',
                'status' => 'active',
                'is_active' => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
        } catch (\Throwable $e) {
            report($e);
            $message = 'Could not create your account. Please try again.';
            $this->addError('email', $message);
            $this->dispatch('swal', icon: 'error', title: 'Sign up failed', text: $message, showConfirmButton: true);
            return;
        }

        Auth::login($user);
        request()->session()->regenerate();

        session()->flash('success', 'Account created successfully. Awaiting role assignment by an administrator.');

        return redirect()->route('nonWorking.dashboard');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
