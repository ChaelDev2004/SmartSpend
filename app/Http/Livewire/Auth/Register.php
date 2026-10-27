<?php

namespace App\Http\Livewire\Auth;

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Register extends Component
{
    public function register()
    {
        $message = User::memberWebAuthBlockedMessage('register');
        $this->addError('email', $message);
        $this->dispatch('swal', icon: 'info', title: 'Use the mobile app', text: $message, showConfirmButton: true);
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
