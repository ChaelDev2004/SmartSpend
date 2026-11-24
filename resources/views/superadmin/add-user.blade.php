<x-layouts.app>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

.au-wrap { font-family: 'DM Sans', sans-serif; background: #f5f5f3; min-height: 100vh; padding: 2.5rem 1.5rem; }
.au-inner { max-width: 520px; margin: 0 auto; }

/* Header */
.au-header { margin-bottom: 2rem; }
.au-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #888780; text-decoration: none; margin-bottom: 1rem; transition: color 0.15s; }
.au-back:hover { color: #1a1a1a; text-decoration: none; }
.au-back svg { width: 14px; height: 14px; }
.au-title { font-size: 20px; font-weight: 600; color: #1a1a1a; }
.au-subtitle { font-size: 13px; color: #888780; margin-top: 3px; }

/* Alerts */
.au-alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 1rem; }
.au-alert svg { width: 15px; height: 15px; flex-shrink: 0; margin-top: 1px; }
.au-alert-success { background: #E1F5EE; color: #0F6E56; border: 0.5px solid #5DCAA5; }
.au-alert-error   { background: #FCEBEB; color: #A32D2D; border: 0.5px solid #F09595; }
.au-alert ul { padding-left: 1rem; margin: 4px 0 0; }
.au-alert li { margin-top: 2px; }

/* Card */
.au-card { background: #fff; border: 0.5px solid rgba(0,0,0,0.1); border-radius: 12px; overflow: hidden; }
.au-card-header { padding: 0.85rem 1.25rem; border-bottom: 0.5px solid rgba(0,0,0,0.08); display: flex; align-items: center; gap: 8px; }
.au-card-header svg { width: 14px; height: 14px; color: #888780; }
.au-card-header-title { font-size: 11px; font-weight: 500; color: #888780; letter-spacing: 0.06em; text-transform: uppercase; }
.au-card-body { padding: 1.5rem; }

/* Fields */
.au-field { margin-bottom: 1.25rem; }
.au-label { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; color: #5f5e5a; margin-bottom: 6px; }
.au-label svg { width: 13px; height: 13px; color: #888780; }
.au-input { width: 100%; padding: 9px 11px; border: 0.5px solid #d0cfc8; border-radius: 8px; background: #fff; color: #1a1a1a; font-size: 14px; font-family: 'DM Sans', sans-serif; outline: none; transition: border-color 0.15s, box-shadow 0.15s; }
.au-input:focus { border-color: #185FA5; box-shadow: 0 0 0 3px rgba(24,95,165,0.08); }
.au-input.error { border-color: #F09595; }
.au-input-wrap { position: relative; }
.au-input-icon { position: absolute; right: 11px; top: 50%; transform: translateY(-50%); color: #888780; }
.au-input-icon svg { width: 14px; height: 14px; display: block; }
.au-select { width: 100%; padding: 9px 32px 9px 11px; border: 0.5px solid #d0cfc8; border-radius: 8px; background: #fff; color: #1a1a1a; font-size: 14px; font-family: 'DM Sans', sans-serif; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23888780' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 11px center; outline: none; transition: border-color 0.15s, box-shadow 0.15s; }
.au-select:focus { border-color: #185FA5; box-shadow: 0 0 0 3px rgba(24,95,165,0.08); }
.au-field-hint { font-size: 11px; color: #888780; margin-top: 5px; }

/* Role preview */
.au-role-preview { display: none; align-items: center; gap: 7px; margin-top: 9px; padding: 7px 11px; border-radius: 8px; font-size: 12px; font-weight: 500; }
.au-role-preview svg { width: 13px; height: 13px; }
.au-role-preview.visible { display: flex; }

/* Divider */
.au-divider { height: 0.5px; background: rgba(0,0,0,0.08); margin: 0.25rem 0 1.25rem; }

/* Footer */
.au-footer { display: flex; justify-content: flex-end; gap: 8px; padding-top: 1.25rem; border-top: 0.5px solid rgba(0,0,0,0.08); margin-top: 0.25rem; }
.au-btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border-radius: 8px; font-size: 13px; font-family: 'DM Sans', sans-serif; font-weight: 500; cursor: pointer; transition: all 0.15s; text-decoration: none; border: none; }
.au-btn svg { width: 14px; height: 14px; }
.au-btn-primary { background: #1a1a1a; color: #fff; }
.au-btn-primary:hover { opacity: 0.85; }
.au-btn-ghost { background: transparent; color: #5f5e5a; border: 0.5px solid #d0cfc8; }
.au-btn-ghost:hover { background: #f1efe8; color: #1a1a1a; }

/* Password auto-notice */
.au-notice { display: flex; align-items: flex-start; gap: 8px; padding: 10px 12px; background: #E6F1FB; border-radius: 8px; margin-bottom: 1.25rem; font-size: 12px; color: #185FA5; }
.au-notice svg { width: 14px; height: 14px; flex-shrink: 0; margin-top: 1px; }
</style>

<div class="au-wrap">
    <div class="au-inner">

        {{-- Header --}}
        <div class="au-header">
            <a href="{{ url()->previous() }}" class="au-back">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M10 12L6 8l4-4"/>
                </svg>
                Back
            </a>
            <div class="au-title">Add new user</div>
            <div class="au-subtitle">Create an account and assign a role</div>
        </div>

        {{-- Success --}}
        @if(session('success'))
            <div class="au-alert au-alert-success">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="8" cy="8" r="6.5"/><path d="M5.5 8l2 2 3-3"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        {{-- Errors --}}
        @if($errors->any())
            <div class="au-alert au-alert-error">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="8" cy="8" r="6.5"/><path d="M8 5v3M8 10.5v.5"/>
                </svg>
                <div>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Card --}}
        <div class="au-card">
            <div class="au-card-header">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="8" cy="6" r="3"/><path d="M2 14c0-3 2.7-5 6-5s6 2 6 5"/>
                </svg>
                <span class="au-card-header-title">User details</span>
            </div>
            <div class="au-card-body">

                <div class="au-notice">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                        <circle cx="8" cy="8" r="6.5"/><path d="M8 7v4M8 5v.5"/>
                    </svg>
                    Set a password below, or leave it blank to auto-generate one. The email is marked verified and the password is force-sent to that address.
                </div>

                <form action="{{ route('superadmin.store-user') }}" method="POST">
                    @csrf

                    {{-- Full name --}}
                    <div class="au-field">
                        <label class="au-label" for="name">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="8" cy="6" r="3"/><path d="M2 14c0-3 2.7-5 6-5s6 2 6 5"/>
                            </svg>
                            Full name *
                        </label>
                        <div class="au-input-wrap">
                            <input type="text" name="name" id="name" required
                                   class="au-input {{ $errors->has('name') ? 'error' : '' }}"
                                   value="{{ old('name') }}" placeholder="e.g. Maria Santos">
                        </div>
                        @error('name')
                            <div style="font-size:12px;color:#A32D2D;margin-top:4px;">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div class="au-field">
                        <label class="au-label" for="email">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="1.5" y="3.5" width="13" height="9" rx="1.5"/>
                                <path d="M1.5 5l6.5 4.5L14.5 5"/>
                            </svg>
                            Email address *
                        </label>
                        <div class="au-input-wrap">
                            <input type="email" name="email" id="email" required
                                   class="au-input {{ $errors->has('email') ? 'error' : '' }}"
                                   value="{{ old('email') }}" placeholder="user@cbma.edu.ph"
                                   style="font-family:'DM Mono',monospace;font-size:13px;">
                        </div>
                        @error('email')
                            <div style="font-size:12px;color:#A32D2D;margin-top:4px;">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Password --}}
                    <div class="au-field">
                        <label class="au-label" for="password">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="3" y="7" width="10" height="7" rx="1.5"/>
                                <path d="M5.5 7V5a2.5 2.5 0 015 0v2"/>
                            </svg>
                            Password
                        </label>
                        <div class="au-input-wrap">
                            <input type="password" name="password" id="password"
                                   class="au-input {{ $errors->has('password') ? 'error' : '' }}"
                                   placeholder="Leave blank to auto-generate"
                                   autocomplete="new-password"
                                   minlength="8">
                        </div>
                        <div class="au-field-hint">Optional. Minimum 8 characters if you set one.</div>
                        @error('password')
                            <div style="font-size:12px;color:#A32D2D;margin-top:4px;">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="au-field">
                        <label class="au-label" for="password_confirmation">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <rect x="3" y="7" width="10" height="7" rx="1.5"/>
                                <path d="M5.5 7V5a2.5 2.5 0 015 0v2"/>
                            </svg>
                            Confirm password
                        </label>
                        <div class="au-input-wrap">
                            <input type="password" name="password_confirmation" id="password_confirmation"
                                   class="au-input {{ $errors->has('password_confirmation') ? 'error' : '' }}"
                                   placeholder="Repeat password"
                                   autocomplete="new-password"
                                   minlength="8">
                        </div>
                    </div>

                    <div class="au-divider"></div>

                    {{-- Role --}}
                    <div class="au-field" style="margin-bottom:0;">
                        <label class="au-label" for="role">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M8 2l1.5 3 3.5.5-2.5 2.5.5 3.5L8 10l-3 1.5.5-3.5L3 5.5 6.5 5z"/>
                            </svg>
                            Role *
                        </label>
                        <select name="role" id="role" required class="au-select" onchange="updatePreview(this)">
                            @foreach(\App\Models\User::ROLES as $role)
                                @if($role !== 'guest')
                                    <option value="{{ $role }}" {{ old('role') === $role ? 'selected' : '' }}>
                                        {{ \App\Models\User::formatRoleLabel($role) }}
                                    </option>
                                @endif
                            @endforeach
                        </select>

                        <div class="au-role-preview" id="auRolePreview">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="8" cy="6" r="3"/><path d="M2 14c0-3 2.7-5 6-5s6 2 6 5"/>
                            </svg>
                            <span id="auRoleLabel"></span>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="au-footer">
                        <a href="{{ url()->previous() }}" class="au-btn au-btn-ghost">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M10 12L6 8l4-4"/>
                            </svg>
                            Cancel
                        </a>
                        <button type="submit" class="au-btn au-btn-primary">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="8" cy="8" r="6.5"/>
                                <path d="M5.5 8l2 2 3-3"/>
                            </svg>
                            Add user
                        </button>
                    </div>

                </form>
            </div>
        </div>

    </div>
</div>

<script>
const roleStyles = {
    'super_admin':      { bg: '#FAEEDA', color: '#854F0B', label: 'Super Admin' },
    'admin':            { bg: '#FCEBEB', color: '#A32D2D', label: 'Administrator' },
    'dean':             { bg: '#FAEEDA', color: '#854F0B', label: 'Dean' },
    'instructor_admin': { bg: '#E6F1FB', color: '#185FA5', label: 'Instructor' },
    'secretary':        { bg: '#E1F5EE', color: '#0F6E56', label: 'Secretary' },
    'cbma_student':     { bg: '#E1F5EE', color: '#0F6E56', label: 'CBMA Student' },
};

function updatePreview(sel) {
    const val     = sel.value;
    const style   = roleStyles[val] || { bg: '#F1EFE8', color: '#5F5E5A', label: val };
    const preview = document.getElementById('auRolePreview');
    preview.style.background = style.bg;
    preview.style.color      = style.color;
    document.getElementById('auRoleLabel').textContent = style.label || val.replace(/_/g,' ').replace(/\b\w/g,c=>c.toUpperCase());
    preview.classList.add('visible');
}

document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('role');
    if (sel && sel.value) updatePreview(sel);
});
</script>

</x-layouts.app>
