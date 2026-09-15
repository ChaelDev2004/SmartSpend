@extends($layout)

@section('title', 'Profile Settings')
@section('page-title', 'Profile Settings')
@section('page-description', 'Update your photo, contact details, and password')
@section('subtitle', 'Update your photo, contact details, and password')
@section('icon', 'user')

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">Profile Settings</span>
@endsection

@section('content')
@php
    $profile = $user->profile;
    $phone = old('phone', $user->phone ?? $profile->phone ?? '');
    $address = old('address', $profile->address ?? '');
    $bio = old('bio', $profile->bio ?? '');
    $initial = strtoupper(substr($user->name ?: 'U', 0, 1));
@endphp

<style>
    .ap-wrap { max-width: 920px; margin: 0 auto; }
    .ap-hero {
        display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem;
        padding: 1.35rem 1.5rem; margin-bottom: 1.25rem;
        border: 1px solid #e5e7eb; border-radius: 18px;
        background: linear-gradient(135deg, #fff 0%, #f8fafc 100%);
    }
    .ap-avatar {
        width: 88px; height: 88px; border-radius: 50%; overflow: hidden;
        display: grid; place-items: center; flex-shrink: 0;
        background: #111827; color: #fff; font-size: 2rem; font-weight: 800;
        border: 3px solid #fff; box-shadow: 0 8px 24px rgba(15,23,42,.12);
    }
    .ap-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .ap-hero h1 { margin: 0 0 .2rem; font-size: 1.35rem; }
    .ap-hero p { margin: 0; color: #6b7280; font-size: .9rem; }
    .ap-card {
        background: #fff; border: 1px solid #e5e7eb; border-radius: 18px;
        padding: 1.35rem 1.5rem; margin-bottom: 1.1rem;
    }
    .ap-card h2 { margin: 0 0 1rem; font-size: 1.05rem; }
    .ap-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    .ap-field { display: flex; flex-direction: column; gap: .35rem; }
    .ap-field-full { grid-column: 1 / -1; }
    .ap-label { font-size: .82rem; font-weight: 700; color: #374151; }
    .ap-input, .ap-textarea, .ap-file {
        width: 100%; border: 1.5px solid #d1d5db; border-radius: 12px;
        padding: .7rem .85rem; font: inherit; background: #fff;
    }
    .ap-textarea { min-height: 96px; resize: vertical; }
    .ap-input:focus, .ap-textarea:focus, .ap-file:focus {
        outline: 2px solid #6366f1; outline-offset: 1px; border-color: #6366f1;
    }
    .ap-help { font-size: .75rem; color: #6b7280; }
    .ap-error { font-size: .78rem; color: #b91c1c; }
    .ap-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1rem; }
    .ap-btn {
        border: 0; border-radius: 12px; padding: .7rem 1.15rem; font: inherit;
        font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex;
        align-items: center; gap: .45rem;
    }
    .ap-btn-primary { background: #4f46e5; color: #fff; }
    .ap-btn-ghost { background: #f3f4f6; color: #111827; }
    .ap-btn-danger { background: #fff1f2; color: #be123c; }
    .ap-alert {
        border-radius: 12px; padding: .85rem 1rem; margin-bottom: 1rem; font-size: .9rem;
    }
    .ap-alert-ok { background: #ecfdf5; color: #047857; }
    .ap-alert-err { background: #fef2f2; color: #b91c1c; }
    @media (max-width: 720px) {
        .ap-grid { grid-template-columns: 1fr; }
        .ap-hero { padding: 1.1rem; }
        .ap-card { padding: 1.1rem; }
    }
</style>

<div class="ap-wrap">
    <div class="ap-hero">
        <div class="ap-avatar" id="apAvatarPreview">
            @if($user->profile_image)
                <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}">
            @else
                <span>{{ $initial }}</span>
            @endif
        </div>
        <div>
            <h1>Profile Settings</h1>
            <p>{{ $user->email }} · {{ $user->role_label }}</p>
        </div>
    </div>

    @if(session('success'))
        <div class="ap-alert ap-alert-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="ap-alert ap-alert-err">{{ session('error') }}</div>
    @endif
    @if($errors->any() && !$errors->has('current_password') && !$errors->has('password'))
        <div class="ap-alert ap-alert-err">Please fix the highlighted fields and try again.</div>
    @endif

    <form class="ap-card" action="{{ route('account.profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <h2>Personal information</h2>
        <div class="ap-grid">
            <div class="ap-field">
                <label class="ap-label" for="ap_name">Full name</label>
                <input class="ap-input" id="ap_name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                @error('name') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
            <div class="ap-field">
                <label class="ap-label" for="ap_email">Email</label>
                <input class="ap-input" id="ap_email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                @error('email') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
            <div class="ap-field">
                <label class="ap-label" for="ap_phone">Phone</label>
                <input class="ap-input" id="ap_phone" type="text" name="phone" value="{{ $phone }}">
                @error('phone') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
            <div class="ap-field">
                <label class="ap-label" for="ap_image">Profile photo</label>
                <input class="ap-file" id="ap_image" type="file" name="profile_image" accept="image/*">
                <span class="ap-help">JPG, PNG, GIF or WebP. Max 2MB.</span>
                @error('profile_image') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
            <div class="ap-field ap-field-full">
                <label class="ap-label" for="ap_address">Address</label>
                <textarea class="ap-textarea" id="ap_address" name="address" rows="2">{{ $address }}</textarea>
                @error('address') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
            <div class="ap-field ap-field-full">
                <label class="ap-label" for="ap_bio">Bio</label>
                <textarea class="ap-textarea" id="ap_bio" name="bio" rows="4">{{ $bio }}</textarea>
                @error('bio') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="ap-actions">
            <button type="submit" class="ap-btn ap-btn-primary">Save profile</button>
            @if($user->profile_image)
                <button type="submit" class="ap-btn ap-btn-danger" name="remove_image" value="1">Remove photo</button>
            @endif
        </div>
    </form>

    <form class="ap-card" action="{{ route('account.password.update') }}" method="POST">
        @csrf
        @method('PUT')
        <h2>Change password</h2>
        <div class="ap-grid">
            <div class="ap-field ap-field-full">
                <label class="ap-label" for="ap_current">Current password</label>
                <input class="ap-input" id="ap_current" type="password" name="current_password" required autocomplete="current-password">
                @error('current_password') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
            <div class="ap-field">
                <label class="ap-label" for="ap_password">New password</label>
                <input class="ap-input" id="ap_password" type="password" name="password" required minlength="8" autocomplete="new-password">
                @error('password') <span class="ap-error">{{ $message }}</span> @enderror
            </div>
            <div class="ap-field">
                <label class="ap-label" for="ap_password_confirm">Confirm new password</label>
                <input class="ap-input" id="ap_password_confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </div>
        </div>
        <div class="ap-actions">
            <button type="submit" class="ap-btn ap-btn-primary">Update password</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var input = document.getElementById('ap_image');
        var preview = document.getElementById('apAvatarPreview');
        if (!input || !preview) return;
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) return;
            var url = URL.createObjectURL(file);
            preview.innerHTML = '<img src="' + url + '" alt="New profile photo">';
        });
    })();
</script>
@endsection
