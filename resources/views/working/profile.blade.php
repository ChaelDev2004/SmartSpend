@extends('layouts.working')

@section('title', 'My Profile')
@section('page-title', 'My Profile')
@section('page-description', 'Manage your account details, photo and preferences')

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">Profile</span>
@endsection

@section('content')
@php
    use Illuminate\Support\Facades\Auth;
    $currentUser  = Auth::user();
    $savedCount   = $currentUser->savedContents()->count();
    $eventsCount  = $currentUser->eventRegistrations()->count();
@endphp

<style>
    /* ============ PROFILE (wp-) ============ */
    .wp-identity {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 1.5rem;
        padding: 1.5rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        background: linear-gradient(135deg, var(--surface) 0%, var(--white) 65%);
        margin-bottom: 2rem;
    }

    .wp-avatar {
        width: 96px;
        height: 96px;
        border-radius: 50%;
        overflow: hidden;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, var(--ink) 0%, var(--ink-soft) 100%);
        color: var(--white);
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 2.25rem;
        letter-spacing: -1px;
        border: 3px solid var(--white);
        box-shadow: var(--shadow-md);
    }

    .wp-avatar img { width: 100%; height: 100%; max-width: 100%; object-fit: cover; display: block; }

    .wp-identity-body { flex: 1 1 200px; min-width: 0; }

    .wp-name {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.35rem;
        letter-spacing: -0.5px;
        color: var(--ink);
        margin: 0 0 0.15rem;
        overflow-wrap: anywhere;
    }

    .wp-email {
        font-size: 0.88rem;
        color: var(--text-secondary);
        margin: 0 0 0.75rem;
        overflow-wrap: anywhere;
    }

    .wp-tags { display: flex; flex-wrap: wrap; gap: 0.4rem; }

    .wp-tag {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        padding: 0.25rem 0.7rem;
        border-radius: var(--radius-pill);
    }

    .wp-tag--role   { background: rgba(255,85,51,0.12); color: #b8331b; }
    .wp-tag--active { background: rgba(0,195,163,0.14); color: #04745f; }

    .wp-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(96px, 100%), 1fr));
        gap: 0.6rem;
        flex: 0 1 220px;
        min-width: 0;
    }

    .wp-stat {
        text-align: center;
        padding: 0.7rem 0.5rem;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        box-shadow: var(--shadow-xs);
    }

    .wp-stat-value {
        display: block;
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.25rem;
        color: var(--ink);
        line-height: 1.2;
    }

    .wp-stat-label {
        display: block;
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    /* ---- Fieldsets ---- */
    .wp-fieldset {
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        margin: 0 0 1.25rem;
        min-width: 0;
    }

    .wp-legend {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        float: none;
        width: auto;
        padding: 0 0 0.25rem;
        margin: 0 0 1.1rem;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        letter-spacing: -0.3px;
        color: var(--ink);
    }

    .wp-legend i { color: var(--accent); font-size: 0.9rem; }

    .wp-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
        gap: 1.1rem;
    }

    .wp-field { min-width: 0; display: flex; flex-direction: column; gap: 0.35rem; }
    .wp-field--full { grid-column: 1 / -1; }

    .wp-label {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: var(--text-secondary);
        margin: 0;
    }

    .wp-req { color: var(--accent); margin-left: 2px; }

    .wp-input,
    .wp-textarea,
    .wp-file {
        width: 100%;
        max-width: 100%;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.9rem;
        color: var(--text-primary);
        background: var(--surface);
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-sm);
        padding: 0.7rem 0.9rem;
        outline: none;
        transition: border-color 0.2s var(--ease), background 0.2s var(--ease), box-shadow 0.2s var(--ease);
    }

    .wp-textarea { resize: vertical; min-height: 84px; line-height: 1.6; }
    .wp-file { padding: 0.55rem 0.75rem; cursor: pointer; font-size: 0.85rem; }

    .wp-input::placeholder, .wp-textarea::placeholder { color: var(--text-muted); }

    .wp-input:focus,
    .wp-textarea:focus,
    .wp-file:focus {
        border-color: var(--ink);
        background: var(--white);
        box-shadow: 0 0 0 3px rgba(13,15,26,0.07);
    }

    .wp-help { font-size: 0.78rem; color: var(--text-muted); }

    .wp-error {
        display: flex;
        align-items: flex-start;
        gap: 0.35rem;
        font-size: 0.78rem;
        font-weight: 500;
        color: #c53030;
    }

    .wp-input[aria-invalid="true"],
    .wp-textarea[aria-invalid="true"],
    .wp-file[aria-invalid="true"] { border-color: #e53e3e; background: #fff7f7; }

    .wp-check {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.75rem 0.9rem;
        background: var(--surface);
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-sm);
    }

    .wp-check input { width: 18px; height: 18px; accent-color: var(--accent); cursor: pointer; flex-shrink: 0; }
    .wp-check label { font-size: 0.86rem; color: var(--text-secondary); margin: 0; cursor: pointer; }

    .wp-form-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        padding-top: 1.25rem;
        margin-top: 0.25rem;
        border-top: 1px solid var(--border);
    }

    /* ---- Account settings ---- */
    .wp-links { display: grid; gap: 0.6rem; }

    .wp-link-row {
        display: flex;
        align-items: center;
        gap: 0.9rem;
        padding: 0.9rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--white);
        text-decoration: none;
        color: inherit;
        transition: all 0.2s var(--ease);
    }

    .wp-link-row:hover {
        border-color: var(--border-strong);
        background: var(--surface);
        transform: translateX(3px);
        color: inherit;
    }

    .wp-link-icon {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: var(--radius-sm);
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--surface-2);
        color: var(--text-secondary);
        font-size: 0.9rem;
    }

    .wp-link-row:hover .wp-link-icon { background: var(--ink); color: var(--white); }

    .wp-link-body { flex: 1; min-width: 0; }
    .wp-link-title { font-weight: 600; font-size: 0.9rem; color: var(--ink); }
    .wp-link-sub { font-size: 0.78rem; color: var(--text-muted); }

    .wp-link-count {
        flex-shrink: 0;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.15rem 0.6rem;
        border-radius: var(--radius-pill);
        background: var(--surface-2);
        color: var(--text-secondary);
    }

    .wp-logout-btn {
        width: 100%;
        justify-content: center;
        background: transparent;
        border: 1.5px solid rgba(229,62,62,0.35);
        color: #c53030;
    }

    .wp-logout-btn:hover { background: #fff5f5; border-color: #e53e3e; color: #9b1c1c; }

    @media (max-width: 575.98px) {
        .wp-identity { padding: 1.15rem; gap: 1rem; }
        .wp-avatar { width: 72px; height: 72px; font-size: 1.7rem; }
        .wp-fieldset { padding: 1.15rem; }
        .wp-stats { flex-basis: 100%; }
        .wp-form-actions > * { width: 100%; justify-content: center; }
    }
</style>

<div class="wp-identity fade-in">
    <div class="wp-avatar">
        @if($currentUser->profile_image)
            <img src="{{ asset('storage/' . $currentUser->profile_image) }}"
                 alt="Profile photo of {{ $currentUser->name }}">
        @else
            <span aria-hidden="true">{{ strtoupper(substr($currentUser->name, 0, 1)) }}</span>
        @endif
    </div>

    <div class="wp-identity-body">
        <h3 class="wp-name">{{ $currentUser->name }}</h3>
        <p class="wp-email">{{ $currentUser->email }}</p>
        <div class="wp-tags">
            <span class="wp-tag wp-tag--role">{{ $currentUser->role }}</span>
            <span class="wp-tag wp-tag--active">Active</span>
        </div>
    </div>

    <div class="wp-stats">
        <div class="wp-stat">
            <span class="wp-stat-value">{{ $savedCount }}</span>
            <span class="wp-stat-label">Saved</span>
        </div>
        <div class="wp-stat">
            <span class="wp-stat-value">{{ $eventsCount }}</span>
            <span class="wp-stat-label">Events</span>
        </div>
    </div>
</div>

<form action="{{ route('working.profile.update') }}" method="POST" enctype="multipart/form-data" class="fade-in fade-in-delay-1">
    @csrf
    @method('PUT')

    <fieldset class="wp-fieldset">
        <legend class="wp-legend"><i class="fas fa-user-edit" aria-hidden="true"></i> Personal Information</legend>

        <div class="wp-grid">
            <div class="wp-field">
                <label class="wp-label" for="wp_name">Full Name <span class="wp-req" aria-hidden="true">*</span></label>
                <input type="text" name="name" id="wp_name" class="wp-input"
                       value="{{ old('name', $currentUser->name) }}" required
                       @error('name') aria-invalid="true" aria-describedby="wp_name_error" @enderror>
                @error('name')
                    <span class="wp-error" id="wp_name_error" role="alert">
                        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}
                    </span>
                @enderror
            </div>

            <div class="wp-field">
                <label class="wp-label" for="wp_email">Email Address <span class="wp-req" aria-hidden="true">*</span></label>
                <input type="email" name="email" id="wp_email" class="wp-input"
                       value="{{ old('email', $currentUser->email) }}" required
                       @error('email') aria-invalid="true" aria-describedby="wp_email_error" @enderror>
                @error('email')
                    <span class="wp-error" id="wp_email_error" role="alert">
                        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}
                    </span>
                @enderror
            </div>

            <div class="wp-field">
                <label class="wp-label" for="wp_phone">Phone Number</label>
                <input type="text" name="phone" id="wp_phone" class="wp-input"
                       value="{{ old('phone', $currentUser->phone ?? '') }}"
                       aria-describedby="wp_phone_help @error('phone') wp_phone_error @enderror">
                <span class="wp-help" id="wp_phone_help">Optional — used so posters can reach you.</span>
                @error('phone')
                    <span class="wp-error" id="wp_phone_error" role="alert">
                        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}
                    </span>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="wp-fieldset">
        <legend class="wp-legend"><i class="fas fa-address-card" aria-hidden="true"></i> About You</legend>

        <div class="wp-grid">
            <div class="wp-field wp-field--full">
                <label class="wp-label" for="wp_address">Address</label>
                <textarea name="address" id="wp_address" class="wp-textarea" rows="2"
                          @error('address') aria-invalid="true" aria-describedby="wp_address_error" @enderror>{{ old('address', $currentUser->profile->address ?? '') }}</textarea>
                @error('address')
                    <span class="wp-error" id="wp_address_error" role="alert">
                        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}
                    </span>
                @enderror
            </div>

            <div class="wp-field wp-field--full">
                <label class="wp-label" for="wp_bio">Bio</label>
                <textarea name="bio" id="wp_bio" class="wp-textarea" rows="4"
                          aria-describedby="wp_bio_help @error('bio') wp_bio_error @enderror">{{ old('bio', $currentUser->profile->bio ?? '') }}</textarea>
                <span class="wp-help" id="wp_bio_help">A short introduction shown on your profile. Max 1000 characters.</span>
                @error('bio')
                    <span class="wp-error" id="wp_bio_error" role="alert">
                        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}
                    </span>
                @enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="wp-fieldset">
        <legend class="wp-legend"><i class="fas fa-image" aria-hidden="true"></i> Profile Photo</legend>

        <div class="wp-grid">
            <div class="wp-field wp-field--full">
                <label class="wp-label" for="wp_profile_image">Profile Image</label>
                <input type="file" name="profile_image" id="wp_profile_image" class="wp-file" accept="image/*"
                       aria-describedby="wp_profile_image_help @error('profile_image') wp_profile_image_error @enderror"
                       @error('profile_image') aria-invalid="true" @enderror>
                <span class="wp-help" id="wp_profile_image_help">Max size: 2MB. Allowed: jpg, png, gif</span>
                @error('profile_image')
                    <span class="wp-error" id="wp_profile_image_error" role="alert">
                        <i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}
                    </span>
                @enderror
            </div>

            @if($currentUser->profile_image)
            <div class="wp-field wp-field--full">
                <div class="wp-check">
                    <input type="checkbox" name="remove_image" value="1" id="removeImage">
                    <label for="removeImage">Remove current profile image</label>
                </div>
            </div>
            @endif
        </div>
    </fieldset>

    <div class="wp-form-actions">
        <a href="{{ route('working.dashboard') }}" class="btn btn-outline">
            <i class="fas fa-arrow-left" aria-hidden="true"></i> Cancel
        </a>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-check" aria-hidden="true"></i> Update Profile
        </button>
    </div>
</form>

<fieldset class="wp-fieldset fade-in fade-in-delay-2" style="margin-top:2rem;">
    <legend class="wp-legend"><i class="fas fa-cog" aria-hidden="true"></i> Account Settings</legend>

    <div class="wp-links">
        <a href="{{ route('working.ads.saved') }}" class="wp-link-row">
            <span class="wp-link-icon"><i class="fas fa-bookmark" aria-hidden="true"></i></span>
            <span class="wp-link-body">
                <span class="wp-link-title d-block">Saved Items</span>
                <span class="wp-link-sub d-block">View your saved ads</span>
            </span>
            <span class="wp-link-count">{{ $savedCount }}</span>
        </a>

        <a href="{{ route('working.events.my-events') }}" class="wp-link-row">
            <span class="wp-link-icon"><i class="fas fa-calendar-check" aria-hidden="true"></i></span>
            <span class="wp-link-body">
                <span class="wp-link-title d-block">Event Registrations</span>
                <span class="wp-link-sub d-block">View your event registrations</span>
            </span>
            <span class="wp-link-count">{{ $eventsCount }}</span>
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn wp-logout-btn">
                <i class="fas fa-sign-out-alt" aria-hidden="true"></i> Logout
            </button>
        </form>
    </div>
</fieldset>
@endsection
