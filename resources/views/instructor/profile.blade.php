@extends('layouts.instructor')

@section('title', 'My Profile')
@section('subtitle', 'Manage your account information')

@section('content')

<style>
    .profile-grid {
        display: grid;
        grid-template-columns: 300px 1fr;
        gap: 20px;
        align-items: start;
    }

    @media (max-width: 900px) {
        .profile-grid { grid-template-columns: 1fr; }
    }

    /* ── Identity Card ── */
    .identity-card {
        background: white;
        border-radius: 20px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
        position: sticky;
        top: 84px;
    }

    .identity-banner {
        height: 90px;
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #312e81 100%);
        position: relative;
        overflow: hidden;
    }

    .identity-banner::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image:
            radial-gradient(circle at 20% 50%, rgba(99,102,241,0.3) 0%, transparent 50%),
            radial-gradient(circle at 80% 20%, rgba(139,92,246,0.2) 0%, transparent 40%);
    }

    .identity-banner::after {
        content: '';
        position: absolute;
        inset: 0;
        background-image: repeating-linear-gradient(
            45deg, transparent, transparent 20px,
            rgba(255,255,255,0.02) 20px, rgba(255,255,255,0.02) 21px
        );
    }

    .identity-body { padding: 0 20px 24px; }

    .identity-avatar-wrap {
        margin-top: -38px;
        margin-bottom: 14px;
        position: relative;
        display: inline-block;
    }

    .identity-avatar {
        width: 76px; height: 76px;
        border-radius: 18px;
        border: 3px solid white;
        box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        overflow: hidden;
        display: flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white;
        font-size: 28px;
        font-weight: 800;
    }

    .identity-avatar img { width: 100%; height: 100%; object-fit: cover; }

    .identity-online {
        position: absolute;
        bottom: 4px; right: 4px;
        width: 14px; height: 14px;
        background: #22c55e;
        border-radius: 50%;
        border: 2px solid white;
        box-shadow: 0 0 8px rgba(34,197,94,0.5);
    }

    .identity-name {
        font-size: 18px; font-weight: 800; color: #0f172a;
        letter-spacing: -0.3px; margin-bottom: 3px;
    }

    .identity-role {
        display: inline-flex; align-items: center; gap: 5px;
        background: #eef2ff; color: #4f46e5;
        font-size: 11px; font-weight: 700;
        padding: 3px 10px; border-radius: 20px;
        border: 1px solid rgba(99,102,241,0.2);
        text-transform: uppercase; letter-spacing: 0.6px;
        margin-bottom: 14px;
    }

    .identity-meta {
        display: flex; align-items: center; gap: 8px;
        font-size: 12px; color: #64748b; margin-bottom: 5px;
    }
    .identity-meta i { color: #94a3b8; font-size: 14px; width: 16px; }

    .identity-divider { height: 1px; background: #f1f5f9; margin: 14px 0; }

    .identity-stats {
        display: grid; grid-template-columns: 1fr 1fr;
        gap: 8px; margin-bottom: 16px;
    }

    .id-stat {
        background: #f8fafc; border-radius: 10px;
        padding: 10px 12px; border: 1px solid #f1f5f9; text-align: center;
    }
    .id-stat-val { font-size: 18px; font-weight: 800; color: #0f172a; }
    .id-stat-lbl { font-size: 10px; color: #94a3b8; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 1px; }

    .btn-upload-avatar {
        display: flex; align-items: center; justify-content: center; gap: 7px;
        width: 100%; padding: 9px; border-radius: 10px;
        border: 1px dashed #cbd5e1; background: none;
        color: #64748b; font-size: 12px; font-weight: 600;
        cursor: pointer; transition: all 0.2s;
    }
    .btn-upload-avatar:hover { border-color: #6366f1; color: #6366f1; background: #eef2ff; }

    /* ── Right Panel ── */
    .profile-panel {
        background: white;
        border-radius: 20px;
        border: 1px solid #e2e8f0;
        overflow: hidden;
    }

    .profile-tabs {
        display: flex;
        border-bottom: 1px solid #e2e8f0;
        padding: 0 20px;
        background: #fafbfc;
        overflow-x: auto;
    }

    .profile-tab {
        display: flex; align-items: center; gap: 7px;
        padding: 14px 16px;
        font-size: 13px; font-weight: 600; color: #94a3b8;
        cursor: pointer; border: none; background: none;
        border-bottom: 2px solid transparent;
        margin-bottom: -1px; transition: all 0.2s;
        white-space: nowrap;
    }
    .profile-tab:hover { color: #374151; }
    .profile-tab.active { color: #6366f1; border-bottom-color: #6366f1; }
    .profile-tab i { font-size: 15px; }

    .tab-panel { display: none; padding: 24px; }
    .tab-panel.active { display: block; animation: fadeUp 0.2s ease; }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(6px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* ── Form Elements ── */
    .form-section-title {
        font-size: 11px; font-weight: 700; color: #0f172a;
        text-transform: uppercase; letter-spacing: 0.7px;
        margin-bottom: 16px; padding-bottom: 10px;
        border-bottom: 1px solid #f1f5f9;
        display: flex; align-items: center; gap: 8px;
    }
    .form-section-title i { color: #6366f1; font-size: 15px; }

    .form-row {
        display: grid; grid-template-columns: 1fr 1fr;
        gap: 14px; margin-bottom: 14px;
    }
    @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
    .form-row.full { grid-template-columns: 1fr; }

    .form-group { display: flex; flex-direction: column; gap: 5px; }

    .form-label {
        font-size: 11px; font-weight: 700; color: #374151;
        text-transform: uppercase; letter-spacing: 0.6px;
    }
    .form-label .required { color: #ef4444; margin-left: 2px; }

    .form-control {
        padding: 9px 12px;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        font-size: 13px; color: #1e293b;
        background: white; outline: none;
        transition: border-color 0.2s, box-shadow 0.2s;
        font-family: inherit;
    }
    .form-control:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
    textarea.form-control { resize: vertical; min-height: 90px; }

    .form-hint { font-size: 11px; color: #94a3b8; margin-top: 2px; }

    .input-icon-wrap { position: relative; }
    .input-icon-wrap .form-control { padding-left: 36px; }
    .input-icon-wrap .input-icon {
        position: absolute; left: 11px; top: 50%;
        transform: translateY(-50%);
        color: #94a3b8; font-size: 15px; pointer-events: none;
    }

    .input-pass-wrap { position: relative; }
    .input-pass-wrap .form-control { padding-right: 40px; }
    .pass-toggle {
        position: absolute; right: 10px; top: 50%;
        transform: translateY(-50%);
        background: none; border: none;
        color: #94a3b8; cursor: pointer; font-size: 16px;
        transition: color 0.2s; padding: 2px;
    }
    .pass-toggle:hover { color: #374151; }

    .form-actions {
        display: flex; align-items: center; justify-content: flex-end;
        gap: 10px; margin-top: 20px; padding-top: 16px;
        border-top: 1px solid #f1f5f9;
    }

    .btn-cancel {
        padding: 9px 18px; border-radius: 10px;
        border: 1px solid #e2e8f0; background: white;
        color: #64748b; font-size: 13px; font-weight: 600;
        cursor: pointer; transition: all 0.2s;
    }
    .btn-cancel:hover { background: #f1f5f9; color: #374151; }

    .btn-save {
        display: flex; align-items: center; gap: 7px;
        padding: 9px 20px; border-radius: 10px; border: none;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white; font-size: 13px; font-weight: 700;
        cursor: pointer; transition: all 0.2s;
        box-shadow: 0 4px 12px rgba(99,102,241,0.3);
    }
    .btn-save:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(99,102,241,0.4); }

    /* ── Instructor badge on section ── */
    .instructor-only-badge {
        display: inline-flex; align-items: center; gap: 4px;
        background: #fef3c7; color: #92400e;
        font-size: 10px; font-weight: 700;
        padding: 2px 8px; border-radius: 20px;
        border: 1px solid #fde68a;
        text-transform: uppercase; letter-spacing: 0.5px;
        margin-left: 8px;
    }

    /* ── Security ── */
    .security-info {
        background: #fafbff;
        border: 1px solid rgba(99,102,241,0.15);
        border-radius: 12px;
        padding: 14px 16px;
        display: flex; align-items: flex-start; gap: 12px;
        margin-bottom: 20px;
    }
    .security-info i { color: #6366f1; font-size: 18px; flex-shrink: 0; margin-top: 1px; }
    .security-info-text { font-size: 12px; color: #475569; line-height: 1.6; }

    .strength-bar { height: 4px; background: #e2e8f0; border-radius: 2px; margin-top: 6px; overflow: hidden; }
    .strength-fill { height: 100%; border-radius: 2px; width: 0%; transition: width 0.4s, background 0.4s; }
    .strength-label { font-size: 10px; font-weight: 600; margin-top: 4px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; }

    /* ── Avatar tab ── */
    .avatar-upload-zone {
        border: 2px dashed #cbd5e1; border-radius: 16px;
        padding: 36px 24px; text-align: center;
        cursor: pointer; transition: all 0.2s;
        background: #fafbfc; margin-bottom: 20px;
    }
    .avatar-upload-zone:hover,
    .avatar-upload-zone.drag-over { border-color: #6366f1; background: #eef2ff; }

    .avatar-upload-icon {
        width: 56px; height: 56px; border-radius: 14px;
        background: #eef2ff; color: #6366f1;
        display: flex; align-items: center; justify-content: center;
        font-size: 24px; margin: 0 auto 12px;
    }
    .avatar-upload-title { font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
    .avatar-upload-sub   { font-size: 12px; color: #94a3b8; }

    .avatar-preview-row {
        display: flex; align-items: center; gap: 16px;
        padding: 16px; background: #f8fafc;
        border-radius: 12px; border: 1px solid #e2e8f0;
        margin-bottom: 20px;
    }
    .avatar-preview-img {
        width: 64px; height: 64px; border-radius: 14px;
        overflow: hidden; border: 2px solid #e2e8f0;
        display: flex; align-items: center; justify-content: center;
        background: linear-gradient(135deg, #6366f1, #8b5cf6);
        color: white; font-size: 22px; font-weight: 800; flex-shrink: 0;
    }
    .avatar-preview-img img { width: 100%; height: 100%; object-fit: cover; }
    .avatar-preview-name { font-size: 14px; font-weight: 700; color: #1e293b; }
    .avatar-preview-hint { font-size: 11px; color: #94a3b8; margin-top: 3px; }

    /* Alerts */
    .alert-success {
        display: flex; align-items: center; gap: 10px;
        padding: 12px 14px; background: #d1fae5;
        border: 1px solid #6ee7b7; border-radius: 10px;
        color: #065f46; font-size: 13px; font-weight: 600;
        margin-bottom: 20px;
    }
    .alert-error {
        display: flex; align-items: flex-start; gap: 10px;
        padding: 12px 14px; background: #fee2e2;
        border: 1px solid #fca5a5; border-radius: 10px;
        color: #991b1b; font-size: 13px; font-weight: 600;
        margin-bottom: 20px;
    }
</style>

@if(session('success'))
    <div class="alert-success">
        <i class="ri-checkbox-circle-fill" style="font-size:16px;"></i>
        {{ session('success') }}
    </div>
@endif

@if($errors->any())
    <div class="alert-error">
        <i class="ri-error-warning-fill" style="font-size:16px; flex-shrink:0;"></i>
        <div>@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    </div>
@endif

<div class="profile-grid">

    <!-- ════════════════════
         LEFT — Identity Card
    ════════════════════ -->
    <div class="identity-card">
        <div class="identity-banner"></div>
        <div class="identity-body">

            <div class="identity-avatar-wrap">
                <div class="identity-avatar">
                    @if($user->profile_image && file_exists(public_path('storage/' . $user->profile_image)))
                        <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}">
                    @else
                        {{ substr($user->name, 0, 1) }}
                    @endif
                </div>
                <div class="identity-online"></div>
            </div>

            <div class="identity-name">{{ $user->name }}</div>

            <div class="identity-role">
                <i class="ri-shield-check-fill" style="font-size:10px;"></i>
                Instructor
            </div>

            <div class="identity-meta">
                <i class="ri-mail-line"></i> {{ $user->email }}
            </div>

            @if($profile->phone)
            <div class="identity-meta">
                <i class="ri-phone-line"></i> {{ $profile->phone }}
            </div>
            @endif

            @if($profile->department)
            <div class="identity-meta">
                <i class="ri-building-line"></i> {{ $profile->department }}
            </div>
            @endif

            @if($profile->specialization)
            <div class="identity-meta">
                <i class="ri-bookmark-line"></i> {{ $profile->specialization }}
            </div>
            @endif

            @if($profile->city || $profile->province)
            <div class="identity-meta">
                <i class="ri-map-pin-line"></i>
                {{ collect([$profile->city, $profile->province])->filter()->implode(', ') }}
            </div>
            @endif

            @if($profile->bio)
            <div style="font-size:12px; color:#64748b; line-height:1.6; margin-top:10px; padding-top:10px; border-top:1px solid #f1f5f9;">
                {{ $profile->bio }}
            </div>
            @endif

            <div class="identity-divider"></div>

            @php
                $classCount   = \App\Models\ClassRoom::where('instructor_id', $user->id)->count();
                $studentCount = \App\Models\ClassRoom::where('instructor_id', $user->id)
                    ->withCount('students')->get()->sum('students_count');
            @endphp

            <div class="identity-stats">
                <div class="id-stat">
                    <div class="id-stat-val">{{ $classCount }}</div>
                    <div class="id-stat-lbl">Classes</div>
                </div>
                <div class="id-stat">
                    <div class="id-stat-val">{{ $studentCount }}</div>
                    <div class="id-stat-lbl">Students</div>
                </div>
            </div>

            <button class="btn-upload-avatar" onclick="switchTab('avatar')">
                <i class="ri-camera-line"></i> Change Profile Photo
            </button>

        </div>
    </div>

    <!-- ════════════════════
         RIGHT — Tabbed Panel
    ════════════════════ -->
    <div class="profile-panel">

        <div class="profile-tabs">
            <button class="profile-tab active" onclick="switchTab('info')"       id="tab-info">
                <i class="ri-user-line"></i> Account
            </button>
            <button class="profile-tab"        onclick="switchTab('instructor')" id="tab-instructor">
                <i class="ri-graduation-cap-line"></i> Instructor Info
            </button>
            <button class="profile-tab"        onclick="switchTab('security')"   id="tab-security">
                <i class="ri-lock-line"></i> Security
            </button>
            <button class="profile-tab"        onclick="switchTab('avatar')"     id="tab-avatar">
                <i class="ri-camera-line"></i> Photo
            </button>
        </div>

        <!-- ── Tab: Account (user table) ── -->
        <div class="tab-panel active" id="panel-info">
            <form method="POST" action="{{ route('instructor.profile.update') }}">
                @csrf
                @method('PATCH')

                <div class="form-section-title">
                    <i class="ri-user-settings-line"></i>
                    Account Information
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Full Name <span class="required">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="input-icon ri-user-line"></i>
                            <input type="text" name="name" class="form-control"
                                   value="{{ old('name', $user->name) }}"
                                   placeholder="Your full name" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address <span class="required">*</span></label>
                        <div class="input-icon-wrap">
                            <i class="input-icon ri-mail-line"></i>
                            <input type="email" name="email" class="form-control"
                                   value="{{ old('email', $user->email) }}"
                                   placeholder="your@email.com" required>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="this.closest('form').reset()">Discard</button>
                    <button type="submit" class="btn-save">
                        <i class="ri-save-line"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>

        <!-- ── Tab: Instructor Info (instructor_profiles table) ── -->
        <div class="tab-panel" id="panel-instructor">
            <form method="POST" action="{{ route('instructor.profile.instructor') }}">
                @csrf
                @method('PATCH')

                <div class="form-section-title">
                    <i class="ri-building-line"></i>
                    Department & Role
                    <span class="instructor-only-badge">
                        <i class="ri-graduation-cap-fill" style="font-size:9px;"></i>
                        Instructor Only
                    </span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Department</label>
                        <div class="input-icon-wrap">
                            <i class="input-icon ri-building-line"></i>
                            <input type="text" name="department" class="form-control"
                                   value="{{ old('department', $profile->department) }}"
                                   placeholder="e.g. Financial Accounting">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Employee / Faculty ID</label>
                        <div class="input-icon-wrap">
                            <i class="input-icon ri-id-card-line"></i>
                            <input type="text" name="employee_id" class="form-control"
                                   value="{{ old('employee_id', $profile->employee_id) }}"
                                   placeholder="e.g. FAC-2024-001">
                        </div>
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label class="form-label">Specialization / Subject Area</label>
                        <div class="input-icon-wrap">
                            <i class="input-icon ri-bookmark-line"></i>
                            <input type="text" name="specialization" class="form-control"
                                   value="{{ old('specialization', $profile->specialization) }}"
                                   placeholder="e.g. Corporate Finance, Business Analytics">
                        </div>
                    </div>
                </div>

                <div class="form-section-title" style="margin-top:20px;">
                    <i class="ri-contacts-line"></i>
                    Contact & Location
                    <span class="instructor-only-badge">
                        <i class="ri-graduation-cap-fill" style="font-size:9px;"></i>
                        Instructor Only
                    </span>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <div class="input-icon-wrap">
                            <i class="input-icon ri-phone-line"></i>
                            <input type="text" name="phone" class="form-control"
                                   value="{{ old('phone', $profile->phone) }}"
                                   placeholder="+63 900 000 0000">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">City / Municipality</label>
                        <div class="input-icon-wrap">
                            <i class="input-icon ri-map-pin-line"></i>
                            <input type="text" name="city" class="form-control"
                                   value="{{ old('city', $profile->city) }}"
                                   placeholder="e.g. Manaoag">
                        </div>
                    </div>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label class="form-label">Province / Region</label>
                        <input type="text" name="province" class="form-control"
                               value="{{ old('province', $profile->province) }}"
                               placeholder="e.g. Pangasinan">
                    </div>
                </div>

                <div class="form-section-title" style="margin-top:20px;">
                    <i class="ri-file-text-line"></i>
                    Bio
                    <span class="instructor-only-badge">
                        <i class="ri-graduation-cap-fill" style="font-size:9px;"></i>
                        Instructor Only
                    </span>
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <textarea name="bio" class="form-control"
                                  placeholder="Write a short bio about yourself..."
                                  maxlength="300">{{ old('bio', $profile->bio) }}</textarea>
                        <span class="form-hint">Max 300 characters. Visible to your students.</span>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="this.closest('form').reset()">Discard</button>
                    <button type="submit" class="btn-save">
                        <i class="ri-save-line"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>

        <!-- ── Tab: Security ── -->
        <div class="tab-panel" id="panel-security">

            <div class="security-info">
                <i class="ri-shield-keyhole-line"></i>
                <div class="security-info-text">
                    Choose a strong password with at least 8 characters including
                    uppercase letters, numbers, and symbols. Never share your password with anyone.
                </div>
            </div>

            <form method="POST" action="{{ route('instructor.profile.password') }}">
                @csrf
                @method('PATCH')

                <div class="form-section-title">
                    <i class="ri-lock-password-line"></i>
                    Change Password
                </div>

                <div class="form-row full">
                    <div class="form-group">
                        <label class="form-label">Current Password <span class="required">*</span></label>
                        <div class="input-pass-wrap">
                            <input type="password" name="current_password" id="current_password"
                                   class="form-control" placeholder="Enter your current password" required>
                            <button type="button" class="pass-toggle" onclick="togglePass('current_password', this)">
                                <i class="ri-eye-off-line"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">New Password <span class="required">*</span></label>
                        <div class="input-pass-wrap">
                            <input type="password" name="password" id="new_password"
                                   class="form-control" placeholder="New password"
                                   oninput="checkStrength(this.value)" required>
                            <button type="button" class="pass-toggle" onclick="togglePass('new_password', this)">
                                <i class="ri-eye-off-line"></i>
                            </button>
                        </div>
                        <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                        <div class="strength-label" id="strengthLabel">—</div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password <span class="required">*</span></label>
                        <div class="input-pass-wrap">
                            <input type="password" name="password_confirmation" id="confirm_password"
                                   class="form-control" placeholder="Repeat new password" required>
                            <button type="button" class="pass-toggle" onclick="togglePass('confirm_password', this)">
                                <i class="ri-eye-off-line"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-cancel" onclick="
                        this.closest('form').reset();
                        document.getElementById('strengthFill').style.width='0%';
                        document.getElementById('strengthLabel').textContent='—';
                        document.getElementById('strengthLabel').style.color='#94a3b8';
                    ">Discard</button>
                    <button type="submit" class="btn-save">
                        <i class="ri-lock-line"></i> Update Password
                    </button>
                </div>
            </form>
        </div>

        <!-- ── Tab: Photo ── -->
        <div class="tab-panel" id="panel-avatar">

            <div class="form-section-title">
                <i class="ri-image-line"></i> Current Photo
            </div>

            <div class="avatar-preview-row">
                <div class="avatar-preview-img">
                    @if($user->profile_image && file_exists(public_path('storage/' . $user->profile_image)))
                        <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}">
                    @else
                        {{ substr($user->name, 0, 1) }}
                    @endif
                </div>
                <div>
                    <div class="avatar-preview-name">{{ $user->name }}</div>
                    <div class="avatar-preview-hint">JPG, PNG or GIF · Max 2MB · Min 50×50px</div>
                </div>
            </div>

            <form method="POST" action="{{ route('instructor.profile.avatar') }}"
                  enctype="multipart/form-data" id="avatarForm">
                @csrf
                @method('PATCH')

                <div class="form-section-title">
                    <i class="ri-upload-cloud-line"></i> Upload New Photo
                </div>

                <div class="avatar-upload-zone" id="dropZone"
                     onclick="document.getElementById('avatarInput').click()"
                     ondragover="event.preventDefault(); this.classList.add('drag-over')"
                     ondragleave="this.classList.remove('drag-over')"
                     ondrop="handleDrop(event)">
                    <div class="avatar-upload-icon"><i class="ri-image-add-line"></i></div>
                    <div class="avatar-upload-title">Click to upload or drag & drop</div>
                    <div class="avatar-upload-sub">PNG, JPG, GIF up to 2MB</div>
                </div>

                <input type="file" id="avatarInput" name="profile_image"
                       accept="image/*" style="display:none;"
                       onchange="previewAvatar(this)">

                <div class="form-actions">
                    @if($user->profile_image)
                    <form method="POST" action="{{ route('instructor.profile.avatar.remove') }}"
                          style="margin:0;" onsubmit="return confirm('Remove profile photo?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-cancel" style="color:#ef4444; border-color:#fca5a5;">
                            <i class="ri-delete-bin-line"></i> Remove Photo
                        </button>
                    </form>
                    @endif
                    <button type="submit" class="btn-save" id="avatarSubmitBtn"
                            {{ !request()->old('profile_image') ? 'disabled style=opacity:0.5;cursor:not-allowed;' : '' }}>
                        <i class="ri-upload-line"></i> Upload Photo
                    </button>
                </div>
            </form>
        </div>

    </div><!-- /profile-panel -->
</div><!-- /profile-grid -->

<script>
    /* ── Tab switching ── */
    function switchTab(name) {
        document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
        document.querySelectorAll('.profile-tab').forEach(t => t.classList.remove('active'));
        document.getElementById('panel-' + name).classList.add('active');
        document.getElementById('tab-' + name).classList.add('active');
    }

    /* ── Auto-open correct tab if there are validation errors ── */
    @if($errors->hasAny(['name','email']))
        switchTab('info');
    @elseif($errors->hasAny(['department','employee_id','specialization','phone','bio','city','province']))
        switchTab('instructor');
    @elseif($errors->hasAny(['current_password','password']))
        switchTab('security');
    @elseif($errors->hasAny(['profile_image']))
        switchTab('avatar');
    @endif

    /* ── Password visibility toggle ── */
    function togglePass(inputId, btn) {
        const input = document.getElementById(inputId);
        const icon  = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'ri-eye-line';
        } else {
            input.type = 'password';
            icon.className = 'ri-eye-off-line';
        }
    }

    /* ── Password strength ── */
    function checkStrength(val) {
        const fill  = document.getElementById('strengthFill');
        const label = document.getElementById('strengthLabel');
        let score = 0;
        if (val.length >= 8)           score++;
        if (/[A-Z]/.test(val))         score++;
        if (/[0-9]/.test(val))         score++;
        if (/[^A-Za-z0-9]/.test(val))  score++;

        const levels = [
            { pct:'0%',   color:'#e2e8f0', text:'—'      },
            { pct:'25%',  color:'#ef4444', text:'Weak'   },
            { pct:'50%',  color:'#f97316', text:'Fair'   },
            { pct:'75%',  color:'#eab308', text:'Good'   },
            { pct:'100%', color:'#22c55e', text:'Strong' },
        ];

        const l = val.length === 0 ? levels[0] : levels[score];
        fill.style.width      = l.pct;
        fill.style.background = l.color;
        label.textContent     = l.text;
        label.style.color     = l.color;
    }

    /* ── Avatar preview ── */
    function previewAvatar(input) {
        if (!input.files || !input.files[0]) return;
        const file   = input.files[0];
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('dropZone').innerHTML = `
                <img src="${e.target.result}"
                     style="width:80px;height:80px;border-radius:14px;object-fit:cover;
                            margin:0 auto 10px;display:block;border:2px solid #e2e8f0;">
                <div style="font-size:13px;font-weight:600;color:#1e293b;">${file.name}</div>
                <div style="font-size:11px;color:#94a3b8;margin-top:3px;">${(file.size/1024).toFixed(1)} KB · click to change</div>
            `;
            const btn = document.getElementById('avatarSubmitBtn');
            btn.removeAttribute('disabled');
            btn.style.opacity = '1';
            btn.style.cursor  = 'pointer';
        };
        reader.readAsDataURL(file);
    }

    function handleDrop(e) {
        e.preventDefault();
        document.getElementById('dropZone').classList.remove('drag-over');
        const file = e.dataTransfer.files[0];
        if (file && file.type.startsWith('image/')) {
            const input = document.getElementById('avatarInput');
            const dt    = new DataTransfer();
            dt.items.add(file);
            input.files = dt.files;
            previewAvatar(input);
        }
    }
</script>

@endsection
