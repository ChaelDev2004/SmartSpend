<?php

namespace App\Http\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $terms = false;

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
        try {
            $this->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $first = collect($e->errors())->flatten()->first() ?? 'Please check the form and try again.';
            $this->dispatch('swal', [
                'icon' => 'error',
                'title' => 'Sign up failed',
                'text' => $first,
            ]);
            throw $e;
        }

        $user = User::create([
            'name' => $this->name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'role' => 'guest',
            'status' => 'active',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        auth()->login($user);
        request()->session()->regenerate();

        session()->flash('success', 'Account created successfully. Awaiting role assignment by an administrator.');

        return redirect()->route('welcome');
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
