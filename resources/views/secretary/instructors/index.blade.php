@extends('layouts.secretary')

@section('title', 'Instructors')
@section('heading', 'Instructors')
@section('subheading', 'Accounts, classes, and activities')

@section('content')
@include('secretary.partials.ui')

@if (session('success'))
    <div class="sec-alert">{{ session('success') }}</div>
@endif

<div class="sec-split">
    <section class="sec-panel" aria-labelledby="create-instructor">
        <h2 id="create-instructor">New instructor account</h2>
        <form method="POST" action="{{ route('secretary.instructors.store') }}" class="sec-form">
            @csrf
            <div class="sec-grid">
                <div class="sec-field">
                    <label for="first_name">First name</label>
                    <input id="first_name" name="first_name" value="{{ old('first_name') }}" required placeholder="Juan" autocomplete="given-name">
                    @error('first_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
                <div class="sec-field">
                    <label for="middle_name">Middle name</label>
                    <input id="middle_name" name="middle_name" value="{{ old('middle_name') }}" placeholder="Santos (optional)" autocomplete="additional-name">
                    @error('middle_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
                <div class="sec-field">
                    <label for="last_name">Last name</label>
                    <input id="last_name" name="last_name" value="{{ old('last_name') }}" required placeholder="Dela Cruz" autocomplete="family-name">
                    @error('last_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
                <div class="sec-field">
                    <label for="extension_name">Extension</label>
                    <input id="extension_name" name="extension_name" value="{{ old('extension_name') }}" placeholder="Jr / Sr / III (optional)" maxlength="20">
                    @error('extension_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="sec-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="login email (not used as name)">
                @error('email') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <div class="sec-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" minlength="11" value="{{ old('phone') }}" required placeholder="11 digits only" autocomplete="tel">
                @error('phone') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <div class="sec-field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
                @error('password') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <div class="sec-field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
            </div>
            <button type="submit">Create account</button>
        </form>
    </section>

    <section class="sec-panel">
        <form method="GET" action="{{ route('secretary.instructors.index') }}" class="sec-row">
            <div class="sec-field" style="flex:1; min-width: 180px;">
                <label for="search">Search</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Name or email">
            </div>
            <button type="submit">Search</button>
        </form>
    </section>
</div>

<section class="sec-panel" style="overflow:auto;">
    <table class="sec-table">
        <thead>
            <tr>
                <th scope="col">Instructor</th>
                <th scope="col">Classes</th>
                <th scope="col">Today</th>
                <th scope="col">Account</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($instructors as $instructor)
                <tr>
                    <td>
                        <a class="sec-link" href="{{ route('secretary.instructors.show', $instructor) }}">{{ $instructor->name }}</a><br>
                        <span class="sec-muted">{{ $instructor->email }}</span>
                    </td>
                    <td>{{ $instructor->taught_classes_count }}</td>
                    <td>
                        @if (in_array($instructor->id, $presentIds, true))
                            <span class="sec-badge ok">Logged today</span>
                        @else
                            <span class="sec-badge wait">Not logged</span>
                        @endif
                    </td>
                    <td>
                        @if ($instructor->is_active)
                            <span class="sec-badge ok">Active</span>
                        @else
                            <span class="sec-badge off">Inactive</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="sec-muted">No instructors match this search.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($instructors->hasPages())
        <div style="padding-top:.8rem;">{{ $instructors->links() }}</div>
    @endif
</section>

<script>
(function () {
    const phone = document.getElementById('phone');
    if (!phone) return;
    phone.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });
    phone.addEventListener('keypress', function (e) {
        if (!/[0-9]/.test(e.key)) e.preventDefault();
    });
    phone.addEventListener('paste', function (e) {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text') || '';
        this.value = text.replace(/\D/g, '').slice(0, 11);
    });
})();
</script>
@endsection
