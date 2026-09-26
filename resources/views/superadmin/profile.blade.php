<x-layouts.app>
@php
    $profile = $user->profile;
    $phone = old('phone', $user->phone ?? ($profile?->phone ?? ''));
    $address = old('address', $profile?->address ?? '');
    $bio = old('bio', $profile?->bio ?? '');
    $avatarUrl = $user->avatar_url;
@endphp

<style>
.sa-profile { max-width: 920px; margin: 1.5rem auto 2.5rem; padding: 0 1rem; }
.sa-hero {
    display: flex; flex-wrap: wrap; align-items: center; gap: 1.25rem;
    padding: 1.5rem; margin-bottom: 1.25rem;
    border-radius: 1rem; background: #fff;
    box-shadow: 0 20px 27px rgba(0,0,0,.05);
}
.sa-avatar {
    width: 96px; height: 96px; border-radius: 1rem; overflow: hidden;
    display: grid; place-items: center; flex-shrink: 0;
    background: linear-gradient(310deg, #7928ca, #ff0080);
    color: #fff; font-size: 2rem; font-weight: 700;
    box-shadow: 0 4px 20px rgba(121,40,202,.25);
}
.sa-avatar img { width: 100%; height: 100%; object-fit: cover; display: block; }
.sa-hero h1 { margin: 0 0 .25rem; font-size: 1.35rem; color: #344767; }
.sa-hero p { margin: 0; color: #67748e; font-size: .9rem; }
.sa-badge {
    display: inline-block; margin-top: .5rem; padding: .2rem .65rem;
    border-radius: .5rem; font-size: .72rem; font-weight: 700;
    background: #fce7f3; color: #9d174d;
}
.sa-card {
    background: #fff; border-radius: 1rem; padding: 1.5rem;
    margin-bottom: 1.1rem; box-shadow: 0 20px 27px rgba(0,0,0,.05);
}
.sa-card h2 { margin: 0 0 1rem; font-size: 1.05rem; color: #344767; }
.sa-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
.sa-field { display: flex; flex-direction: column; gap: .35rem; }
.sa-field-full { grid-column: 1 / -1; }
.sa-label { font-size: .8rem; font-weight: 700; color: #344767; }
.sa-input, .sa-textarea, .sa-file {
    width: 100%; border: 1px solid #d2d6da; border-radius: .75rem;
    padding: .7rem .85rem; font: inherit; background: #fff; color: #344767;
}
.sa-textarea { min-height: 96px; resize: vertical; }
.sa-input:focus, .sa-textarea:focus, .sa-file:focus {
    outline: 0; border-color: #cb0c9f; box-shadow: 0 0 0 2px rgba(203,12,159,.15);
}
.sa-help { font-size: .75rem; color: #67748e; }
.sa-error { font-size: .78rem; color: #ea0606; }
.sa-actions { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.15rem; }
.sa-btn {
    border: 0; border-radius: .75rem; padding: .7rem 1.15rem; font: inherit;
    font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex;
    align-items: center; gap: .45rem; color: #fff;
}
.sa-btn-primary { background: linear-gradient(310deg, #7928ca, #ff0080); }
.sa-btn-ghost { background: #f8f9fa; color: #344767; }
.sa-btn-danger { background: #fff1f2; color: #be123c; }
.sa-alert {
    border-radius: .75rem; padding: .85rem 1rem; margin-bottom: 1rem; font-size: .9rem;
}
.sa-alert-ok { background: #ecfdf5; color: #047857; }
.sa-alert-err { background: #fef2f2; color: #b91c1c; }
@media (max-width: 720px) {
    .sa-grid { grid-template-columns: 1fr; }
}
</style>

<div class="sa-profile">
    <div class="sa-hero">
        <div class="sa-avatar" id="saAvatarPreview">
            @if($avatarUrl)
                <img src="{{ $avatarUrl }}" alt="{{ $user->name }}">
            @else
                <span>{{ $user->initials }}</span>
            @endif
        </div>
        <div>
            <h1>My Profile</h1>
            <p>{{ $user->email }}</p>
            <span class="sa-badge">{{ $user->role_label }}</span>
        </div>
    </div>

    @if(session('success'))
        <div class="sa-alert sa-alert-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="sa-alert sa-alert-err">{{ session('error') }}</div>
    @endif
    @if($errors->any() && !$errors->has('current_password') && !$errors->has('password'))
        <div class="sa-alert sa-alert-err">Please fix the highlighted fields and try again.</div>
    @endif

    <form class="sa-card" action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <h2>Personal information</h2>
        <div class="sa-grid">
            <div class="sa-field">
                <label class="sa-label" for="sa_name">Full name</label>
                <input class="sa-input" id="sa_name" type="text" name="name" value="{{ old('name', $user->name) }}" required>
                @error('name') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
            <div class="sa-field">
                <label class="sa-label" for="sa_email">Email</label>
                <input class="sa-input" id="sa_email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                @error('email') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
            <div class="sa-field">
                <label class="sa-label" for="sa_phone">Phone</label>
                <input class="sa-input" id="sa_phone" type="text" name="phone" value="{{ $phone }}">
                @error('phone') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
            <div class="sa-field">
                <label class="sa-label" for="sa_image">Profile photo</label>
                <input class="sa-file" id="sa_image" type="file" name="profile_image" accept="image/jpeg,image/png,image/gif,image/webp">
                <span class="sa-help">JPG, PNG, GIF or WebP. Max 2MB.</span>
                @error('profile_image') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
            <div class="sa-field sa-field-full">
                <label class="sa-label" for="sa_address">Address</label>
                <textarea class="sa-textarea" id="sa_address" name="address" rows="2">{{ $address }}</textarea>
                @error('address') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
            <div class="sa-field sa-field-full">
                <label class="sa-label" for="sa_bio">Bio</label>
                <textarea class="sa-textarea" id="sa_bio" name="bio" rows="4">{{ $bio }}</textarea>
                @error('bio') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="sa-actions">
            <button type="submit" class="sa-btn sa-btn-primary">Save profile</button>
            @if($user->profile_image)
                <button type="submit" class="sa-btn sa-btn-danger" name="remove_image" value="1">Remove photo</button>
            @endif
        </div>
    </form>

    <form class="sa-card" action="{{ route('profile.password') }}" method="POST">
        @csrf
        @method('PUT')
        <h2>Change password</h2>
        <div class="sa-grid">
            <div class="sa-field sa-field-full">
                <label class="sa-label" for="sa_current">Current password</label>
                <input class="sa-input" id="sa_current" type="password" name="current_password" required autocomplete="current-password">
                @error('current_password') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
            <div class="sa-field">
                <label class="sa-label" for="sa_password">New password</label>
                <input class="sa-input" id="sa_password" type="password" name="password" required minlength="8" autocomplete="new-password">
                @error('password') <span class="sa-error">{{ $message }}</span> @enderror
            </div>
            <div class="sa-field">
                <label class="sa-label" for="sa_password_confirm">Confirm new password</label>
                <input class="sa-input" id="sa_password_confirm" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
            </div>
        </div>
        <div class="sa-actions">
            <button type="submit" class="sa-btn sa-btn-primary">Update password</button>
        </div>
    </form>
</div>

<script>
    (function () {
        var input = document.getElementById('sa_image');
        var preview = document.getElementById('saAvatarPreview');
        if (!input || !preview) return;
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) return;
            var url = URL.createObjectURL(file);
            preview.innerHTML = '<img src="' + url + '" alt="New profile photo">';
        });
    })();
</script>
</x-layouts.app>
