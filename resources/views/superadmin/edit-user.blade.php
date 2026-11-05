@php
    $roles = App\Models\User::ROLES;
@endphp

<x-layouts.app>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

.ep-page { font-family: 'DM Sans', sans-serif; background: #f5f5f3; min-height: 100vh; padding: 2rem 1.5rem; }

/* Header */
.ep-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 10px; }
.ep-title { font-size: 20px; font-weight: 600; color: #1a1a1a; display: flex; align-items: center; gap: 10px; }
.ep-title-icon { width: 40px; height: 40px; border-radius: 50%; background: #E6F1FB; display: flex; align-items: center; justify-content: center; font-size: 17px; }

/* Buttons */
.ep-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-family: 'DM Sans', sans-serif; cursor: pointer; border: 0.5px solid #d0cfc8; background: #fff; color: #5f5e5a; transition: all 0.15s; font-weight: 500; text-decoration: none; }
.ep-btn:hover { background: #f1efe8; color: #1a1a1a; }
.ep-btn-primary { background: #1a1a1a; color: #fff; border-color: transparent; }
.ep-btn-primary:hover { opacity: 0.85; color: #fff; }

/* Layout */
.ep-layout { display: grid; grid-template-columns: 1fr 280px; gap: 1.5rem; align-items: start; }
@media (max-width: 768px) { .ep-layout { grid-template-columns: 1fr; } }

/* Cards */
.ep-card { background: #fff; border: 0.5px solid rgba(0,0,0,0.1); border-radius: 12px; overflow: hidden; margin-bottom: 1rem; }
.ep-card:last-child { margin-bottom: 0; }
.ep-card-header { padding: 0.85rem 1.25rem; border-bottom: 0.5px solid rgba(0,0,0,0.08); }
.ep-card-header-title { font-size: 11px; font-weight: 500; color: #888780; letter-spacing: 0.06em; text-transform: uppercase; }
.ep-card-body { padding: 1.25rem; }

/* Section dividers */
.ep-section { font-size: 11px; font-weight: 500; color: #888780; text-transform: uppercase; letter-spacing: 0.06em; padding-bottom: 0.5rem; border-bottom: 0.5px solid rgba(0,0,0,0.08); margin: 1.5rem 0 1rem; display: flex; align-items: center; gap: 8px; }
.ep-section:first-of-type { margin-top: 0; }

/* Form Grid */
.ep-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
.ep-grid.full { grid-template-columns: 1fr; }
@media (max-width: 500px) { .ep-grid { grid-template-columns: 1fr; } }

/* Fields */
.ep-field { display: flex; flex-direction: column; gap: 5px; }
.ep-field label { font-size: 12px; font-weight: 500; color: #5f5e5a; }
.ep-field input,
.ep-field select,
.ep-field textarea {
    padding: 8px 11px;
    border: 0.5px solid #d0cfc8;
    border-radius: 8px;
    background: #fff;
    color: #1a1a1a;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    transition: border-color 0.15s, box-shadow 0.15s;
    outline: none;
    width: 100%;
}
.ep-field input:focus,
.ep-field select:focus,
.ep-field textarea:focus {
    border-color: #185FA5;
    box-shadow: 0 0 0 3px rgba(24,95,165,0.08);
}
.ep-field textarea { resize: vertical; min-height: 72px; }
.ep-field select {
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23888' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 11px center;
    padding-right: 30px;
}
.ep-field input[type="date"] { font-family: 'DM Mono', monospace; font-size: 13px; }

/* Status toggle */
.ep-status-toggle { display: grid; grid-template-columns: 1fr 1fr; border: 0.5px solid #d0cfc8; border-radius: 8px; overflow: hidden; }
.ep-status-btn { padding: 8px; font-size: 13px; cursor: pointer; text-align: center; background: #fff; color: #5f5e5a; border: none; font-family: 'DM Sans', sans-serif; transition: all 0.15s; display: flex; align-items: center; justify-content: center; gap: 5px; }
.ep-status-btn.ep-status-active { background: #E1F5EE; color: #0F6E56; font-weight: 500; }
.ep-status-btn.ep-status-inactive { background: #FCEBEB; color: #A32D2D; font-weight: 500; }
.ep-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; }
.ep-dot-green { background: #1D9E75; }
.ep-dot-red { background: #E24B4A; }

/* File upload */
.ep-file-upload { border: 0.5px dashed #d0cfc8; border-radius: 8px; padding: 1.25rem; text-align: center; cursor: pointer; transition: background 0.15s; position: relative; }
.ep-file-upload:hover { background: #f5f5f3; }
.ep-file-upload input[type="file"] { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; height: 100%; }
.ep-file-label { font-size: 13px; color: #5f5e5a; margin-top: 6px; }
.ep-file-label strong { color: #185FA5; font-weight: 500; }
.ep-file-name { font-size: 12px; color: #888780; margin-top: 4px; font-family: 'DM Mono', monospace; }
.ep-current-image { margin-top: 8px; font-size: 12px; color: #888780; }
.ep-current-image a { color: #185FA5; text-decoration: none; }

/* Role badge */
.ep-role-badge { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 500; margin-left: auto; }

/* Role fields transition */
.ep-role-section { overflow: hidden; transition: all 0.2s ease; }

/* Form actions */
.ep-form-actions { display: flex; gap: 10px; margin-top: 1.5rem; padding-top: 1.25rem; border-top: 0.5px solid rgba(0,0,0,0.08); }

/* Hidden status input */
.ep-status-input { display: none; }

/* Sidebar */
.ep-user-meta { display: flex; flex-direction: column; align-items: center; padding: 1.5rem 1.25rem; text-align: center; }
.ep-sidebar-avatar { width: 60px; height: 60px; border-radius: 50%; background: #E6F1FB; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 600; color: #185FA5; margin-bottom: 10px; overflow: hidden; }
.ep-sidebar-avatar img { width: 100%; height: 100%; object-fit: cover; }
.ep-sidebar-name { font-size: 15px; font-weight: 500; color: #1a1a1a; }
.ep-sidebar-email { font-size: 12px; color: #888780; margin-top: 2px; font-family: 'DM Mono', monospace; word-break: break-all; }
.ep-sidebar-pill { font-size: 11px; color: #888780; margin-top: 10px; padding: 4px 12px; background: #f1efe8; border-radius: 20px; }

.ep-quick-action { display: flex; align-items: center; gap: 10px; padding: 11px 14px; border-radius: 8px; border: 0.5px solid rgba(0,0,0,0.08); background: #fff; cursor: pointer; transition: background 0.15s; width: 100%; text-align: left; font-family: 'DM Sans', sans-serif; margin-bottom: 8px; }
.ep-quick-action:last-child { margin-bottom: 0; }
.ep-quick-action:hover { background: #f5f5f3; }
.ep-qa-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
.ep-qa-label { font-size: 13px; font-weight: 500; color: #1a1a1a; }
.ep-qa-sub { font-size: 11px; color: #888780; margin-top: 1px; }
.ep-qa-arrow { margin-left: auto; color: #888780; font-size: 14px; }

.ep-activity-row { display: flex; justify-content: space-between; font-size: 13px; padding: 8px 0; border-bottom: 0.5px solid rgba(0,0,0,0.06); }
.ep-activity-row:last-child { border-bottom: none; }
.ep-activity-key { color: #888780; }
.ep-activity-val { font-weight: 500; color: #1a1a1a; }
</style>

<div class="ep-page">

    {{-- Header --}}
    <div class="ep-header">
        <div class="ep-title">
            <div class="ep-title-icon">✏️</div>
            Edit user profile
        </div>
        <a href="{{ route('superadmin.user.profile', $user) }}" class="ep-btn">← Back to profile</a>
    </div>

    <form action="{{ route('superadmin.user.profile.update', $user) }}" method="POST" enctype="multipart/form-data" id="editForm">
        @csrf
        @method('PUT')

        {{-- Hidden status input (driven by JS toggle) --}}
        <input type="hidden" name="is_active" id="isActiveInput" value="{{ $user->is_active ? '1' : '0' }}">

        <div class="ep-layout">

            {{-- ─── Main Form ─── --}}
            <div>
                <div class="ep-card">
                    <div class="ep-card-header">
                        <span class="ep-card-header-title">User information</span>
                    </div>
                    <div class="ep-card-body">

                        {{-- Identity --}}
                        <div class="ep-section">Identity</div>
                        <div class="ep-grid">
                            <div class="ep-field">
                                <label for="name">Full name *</label>
                                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required placeholder="Full name">
                                @error('name')<span style="font-size:12px;color:#A32D2D;">{{ $message }}</span>@enderror
                            </div>
                            <div class="ep-field">
                                <label for="email">Email address *</label>
                                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required placeholder="Email">
                                @error('email')<span style="font-size:12px;color:#A32D2D;">{{ $message }}</span>@enderror
                            </div>
                        </div>

                        <div class="ep-grid">
                            <div class="ep-field">
                                <label for="role">Role *</label>
                                <select id="role" name="role" required onchange="handleRole(this.value)">
                                    @foreach($roles as $role)
                                        <option value="{{ $role }}" {{ old('role', $user->role) == $role ? 'selected' : '' }}>
                                            {{ \App\Models\User::formatRoleLabel($role) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('role')<span style="font-size:12px;color:#A32D2D;">{{ $message }}</span>@enderror
                            </div>
                            <div class="ep-field">
                                <label>Account status *</label>
                                <div class="ep-status-toggle">
                                    <button type="button" id="btnActive" onclick="setStatus('active')"
                                        class="ep-status-btn {{ $user->is_active ? 'ep-status-active' : '' }}">
                                        <span class="ep-dot ep-dot-green"></span> Active
                                    </button>
                                    <button type="button" id="btnInactive" onclick="setStatus('inactive')"
                                        class="ep-status-btn {{ !$user->is_active ? 'ep-status-inactive' : '' }}">
                                        <span class="ep-dot ep-dot-red"></span> Inactive
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Profile Image --}}
                        <div class="ep-section">Profile image</div>
                        <div class="ep-file-upload" style="margin-bottom:1rem;">
                            <input type="file" name="profile_image" accept="image/*" onchange="showFileName(this)">
                            <div style="font-size:22px;">🖼️</div>
                            <div class="ep-file-label"><strong>Choose image</strong> or drag and drop</div>
                            <div class="ep-file-name" id="epFileName">PNG, JPG, GIF — max 5MB</div>
                        </div>
                        @if($user->profile_image)
                            <div class="ep-current-image">
                                Current: <a href="{{ asset('storage/' . $user->profile_image) }}" target="_blank">View image ↗</a>
                            </div>
                        @endif

                        {{-- Student Fields --}}
                        <div id="student-fields" class="ep-role-section" style="display: {{ old('role', $user->role) == 'cbma_student' ? 'block' : 'none' }};">
                            <div class="ep-section">
                                Student details
                                <span class="ep-role-badge" style="background:#E1F5EE;color:#0F6E56;">Student</span>
                            </div>
                            <div class="ep-grid">
                                <div class="ep-field">
                                    <label for="student_id">Student ID</label>
                                    <input type="text" id="student_id" name="student_id"
                                           value="{{ old('student_id', $user->student_id) }}"
                                           placeholder="Student ID" style="font-family:'DM Mono',monospace;font-size:13px;">
                                </div>
                                <div class="ep-field">
                                    <label for="course">Course</label>
                                    <input type="text" id="course" name="course"
                                           value="{{ old('course', $user->course) }}" placeholder="Course">
                                </div>
                            </div>
                            <div class="ep-grid full" style="margin-bottom:0;">
                                <div class="ep-field">
                                    <label for="year_level">Year level</label>
                                    <select id="year_level" name="year_level">
                                        <option value="">Select year level</option>
                                        @for($i = 1; $i <= 5; $i++)
                                            <option value="{{ $i }}" {{ old('year_level', $user->year_level) == $i ? 'selected' : '' }}>
                                                Year {{ $i }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- Instructor Fields --}}
                        <div id="instructor-fields" class="ep-role-section" style="display: {{ old('role', $user->role) == 'instructor_admin' ? 'block' : 'none' }};">
                            <div class="ep-section">
                                Instructor details
                                <span class="ep-role-badge" style="background:#E6F1FB;color:#185FA5;">Instructor</span>
                            </div>
                            <div class="ep-grid">
                                <div class="ep-field">
                                    <label for="employee_id">Employee ID</label>
                                    <input type="text" id="employee_id" name="employee_id"
                                           value="{{ old('employee_id', $user->employee_id) }}"
                                           placeholder="Employee ID" style="font-family:'DM Mono',monospace;font-size:13px;">
                                </div>
                                <div class="ep-field">
                                    <label for="department">Department</label>
                                    <input type="text" id="department" name="department"
                                           value="{{ old('department', $user->department) }}" placeholder="Department">
                                </div>
                            </div>
                            <div class="ep-grid full" style="margin-bottom:0;">
                                <div class="ep-field">
                                    <label for="position">Position</label>
                                    <input type="text" id="position" name="position"
                                           value="{{ old('position', $user->position) }}" placeholder="Position">
                                </div>
                            </div>
                        </div>

                        {{-- Additional Info --}}
                        <div class="ep-section">Additional information</div>
                        <div class="ep-grid">
                            <div class="ep-field">
                                <label for="phone">Phone number</label>
                                <input type="tel" id="phone" name="phone"
                                       value="{{ old('phone', $user->phone) }}" placeholder="+63 9XX XXX XXXX">
                            </div>
                            <div class="ep-field">
                                <label for="date_of_birth">Date of birth</label>
                                <input type="date" id="date_of_birth" name="date_of_birth"
                                       value="{{ old('date_of_birth', $user->date_of_birth) }}">
                            </div>
                        </div>
                        <div class="ep-grid full">
                            <div class="ep-field">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" placeholder="Full address">{{ old('address', $user->address) }}</textarea>
                            </div>
                        </div>
                        <div class="ep-grid full" style="margin-bottom:0;">
                            <div class="ep-field">
                                <label for="bio">Bio / About</label>
                                <textarea id="bio" name="bio" rows="3" placeholder="Short biography...">{{ old('bio', $user->bio) }}</textarea>
                            </div>
                        </div>

                        <div class="ep-form-actions">
                            <button type="submit" class="ep-btn ep-btn-primary">Save changes</button>
                            <a href="{{ route('superadmin.user.profile', $user) }}" class="ep-btn">Cancel</a>
                        </div>

                    </div>
                </div>
            </div>

            {{-- ─── Sidebar ─── --}}
            <div>

                {{-- User meta --}}
                <div class="ep-card">
                    <div class="ep-user-meta">
                        <div class="ep-sidebar-avatar">
                            @if($user->profile_image)
                                <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}">
                            @else
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            @endif
                        </div>
                        <div class="ep-sidebar-name">{{ $user->name }}</div>
                        <div class="ep-sidebar-email">{{ $user->email }}</div>
                        <div class="ep-sidebar-pill">Member since {{ $user->created_at->format('M Y') }}</div>
                    </div>
                </div>

                {{-- Quick Actions --}}
                <div class="ep-card">
                    <div class="ep-card-header">
                        <span class="ep-card-header-title">Quick actions</span>
                    </div>
                    <div class="ep-card-body">
                        <a href="{{ route('superadmin.user.change-password', $user) }}" class="ep-quick-action">
                            <div class="ep-qa-icon" style="background:#E1F5EE;">🔐</div>
                            <div>
                                <div class="ep-qa-label">Set new password</div>
                                <div class="ep-qa-sub">Choose a password for this user</div>
                            </div>
                            <span class="ep-qa-arrow">›</span>
                        </a>

                        <form action="{{ route('superadmin.user.send-reset', $user) }}" method="POST"
                              onsubmit="return confirm('Send a generated password to {{ $user->email }}?');">
                            @csrf
                            <button type="submit" class="ep-quick-action" style="width:100%;">
                                <div class="ep-qa-icon" style="background:#E6F1FB;">🔑</div>
                                <div>
                                    <div class="ep-qa-label">Email new password</div>
                                    <div class="ep-qa-sub">Generate and send credentials</div>
                                </div>
                                <span class="ep-qa-arrow">›</span>
                            </button>
                        </form>

                        <form action="{{ route('superadmin.user.toggle-status', $user) }}" method="POST">
                            @csrf
                            <button type="submit" class="ep-quick-action">
                                <div class="ep-qa-icon" style="background:{{ $user->is_active ? '#FAEEDA' : '#E1F5EE' }};">
                                    {{ $user->is_active ? '⏸️' : '✅' }}
                                </div>
                                <div>
                                    <div class="ep-qa-label">{{ $user->is_active ? 'Deactivate account' : 'Activate account' }}</div>
                                    <div class="ep-qa-sub">{{ $user->is_active ? 'Revoke login access' : 'Restore login access' }}</div>
                                </div>
                                <span class="ep-qa-arrow">›</span>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Last Activity --}}
                <div class="ep-card">
                    <div class="ep-card-header">
                        <span class="ep-card-header-title">Last activity</span>
                    </div>
                    <div class="ep-card-body" style="padding:0.5rem 1.25rem;">
                        <div class="ep-activity-row">
                            <span class="ep-activity-key">Last login</span>
                            <span class="ep-activity-val">
                                {{ $user->last_login_at ? \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() : 'Never' }}
                            </span>
                        </div>
                        <div class="ep-activity-row">
                            <span class="ep-activity-key">Account created</span>
                            <span class="ep-activity-val">{{ $user->created_at->format('M d, Y') }}</span>
                        </div>
                        <div class="ep-activity-row">
                            <span class="ep-activity-key">Last updated</span>
                            <span class="ep-activity-val">{{ $user->updated_at->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </form>

</div>

<script>
function handleRole(val) {
    document.getElementById('student-fields').style.display    = val === 'cbma_student'     ? 'block' : 'none';
    document.getElementById('instructor-fields').style.display = val === 'instructor_admin' ? 'block' : 'none';
}

function setStatus(status) {
    const btnA = document.getElementById('btnActive');
    const btnI = document.getElementById('btnInactive');
    const inp  = document.getElementById('isActiveInput');

    btnA.classList.remove('ep-status-active');
    btnI.classList.remove('ep-status-inactive');

    if (status === 'active') {
        btnA.classList.add('ep-status-active');
        inp.value = '1';
    } else {
        btnI.classList.add('ep-status-inactive');
        inp.value = '0';
    }
}

function showFileName(input) {
    if (input.files && input.files[0]) {
        document.getElementById('epFileName').textContent = input.files[0].name;
    }
}
</script>

</x-layouts.app>
