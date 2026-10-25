<x-layouts.app>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

.ar-wrap { font-family: 'DM Sans', sans-serif; background: #f5f5f3; min-height: 100vh; padding: 2.5rem 1.5rem; }
.ar-inner { max-width: 560px; margin: 0 auto; }

/* Header */
.ar-header { margin-bottom: 2rem; }
.ar-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #888780; text-decoration: none; margin-bottom: 1rem; transition: color 0.15s; }
.ar-back:hover { color: #1a1a1a; text-decoration: none; }
.ar-back svg { width: 14px; height: 14px; }
.ar-title { font-size: 20px; font-weight: 600; color: #1a1a1a; }
.ar-subtitle { font-size: 13px; color: #888780; margin-top: 3px; font-family: 'DM Mono', monospace; }

/* Alert */
.ar-alert { display: flex; align-items: flex-start; gap: 10px; padding: 12px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 1rem; }
.ar-alert svg { width: 16px; height: 16px; flex-shrink: 0; margin-top: 1px; }
.ar-alert-success { background: #E1F5EE; color: #0F6E56; border: 0.5px solid #5DCAA5; }
.ar-alert-error { background: #FCEBEB; color: #A32D2D; border: 0.5px solid #F09595; }
.ar-alert ul { padding-left: 1rem; margin: 4px 0 0; }
.ar-alert li { margin-top: 2px; }

/* Card */
.ar-card { background: #fff; border: 0.5px solid rgba(0,0,0,0.1); border-radius: 12px; overflow: hidden; }
.ar-card-header { padding: 0.85rem 1.25rem; border-bottom: 0.5px solid rgba(0,0,0,0.08); }
.ar-card-header-title { font-size: 11px; font-weight: 500; color: #888780; letter-spacing: 0.06em; text-transform: uppercase; }
.ar-card-body { padding: 1.5rem; }

/* Avatar section */
.ar-avatar-section { display: flex; flex-direction: column; align-items: center; margin-bottom: 1.75rem; padding-bottom: 1.75rem; border-bottom: 0.5px solid rgba(0,0,0,0.08); }
.ar-avatar { width: 72px; height: 72px; border-radius: 50%; object-fit: cover; border: 0.5px solid rgba(0,0,0,0.1); }
.ar-avatar-placeholder { width: 72px; height: 72px; border-radius: 50%; background: #E6F1FB; display: flex; align-items: center; justify-content: center; }
.ar-avatar-placeholder svg { width: 32px; height: 32px; color: #185FA5; }
.ar-avatar-name { font-size: 16px; font-weight: 600; color: #1a1a1a; margin-top: 10px; }
.ar-avatar-email { font-size: 12px; color: #888780; font-family: 'DM Mono', monospace; margin-top: 2px; }

/* File upload */
.ar-upload-zone { position: relative; margin-top: 12px; }
.ar-upload-btn { display: inline-flex; align-items: center; gap: 7px; padding: 7px 14px; border-radius: 8px; border: 0.5px solid #d0cfc8; background: #f5f5f3; color: #5f5e5a; font-size: 13px; font-family: 'DM Sans', sans-serif; cursor: pointer; transition: all 0.15s; }
.ar-upload-btn:hover { background: #ebe9e2; color: #1a1a1a; }
.ar-upload-btn svg { width: 14px; height: 14px; }
.ar-upload-input { position: absolute; inset: 0; opacity: 0; cursor: pointer; width: 100%; }
.ar-upload-hint { font-size: 11px; color: #888780; margin-top: 6px; text-align: center; }
.ar-file-chosen { font-size: 12px; color: #185FA5; margin-top: 5px; font-family: 'DM Mono', monospace; display: none; }

/* Form fields */
.ar-field { margin-bottom: 1.25rem; }
.ar-field:last-of-type { margin-bottom: 0; }
.ar-label { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 500; color: #5f5e5a; margin-bottom: 6px; }
.ar-label svg { width: 13px; height: 13px; color: #888780; }
.ar-select { width: 100%; padding: 9px 32px 9px 11px; border: 0.5px solid #d0cfc8; border-radius: 8px; background: #fff; color: #1a1a1a; font-size: 14px; font-family: 'DM Sans', sans-serif; appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23888780' d='M6 8L1 3h10z'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 11px center; outline: none; transition: border-color 0.15s, box-shadow 0.15s; }
.ar-select:focus { border-color: #185FA5; box-shadow: 0 0 0 3px rgba(24,95,165,0.08); }

/* Role preview badge */
.ar-role-preview { display: none; align-items: center; gap: 8px; margin-top: 10px; padding: 8px 12px; border-radius: 8px; font-size: 13px; }
.ar-role-preview svg { width: 14px; height: 14px; }
.ar-role-preview.visible { display: flex; }

/* Submit */
.ar-footer { margin-top: 1.5rem; padding-top: 1.25rem; border-top: 0.5px solid rgba(0,0,0,0.08); display: flex; justify-content: flex-end; gap: 8px; }
.ar-btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border-radius: 8px; font-size: 13px; font-family: 'DM Sans', sans-serif; font-weight: 500; cursor: pointer; transition: all 0.15s; text-decoration: none; border: none; }
.ar-btn svg { width: 14px; height: 14px; }
.ar-btn-primary { background: #1a1a1a; color: #fff; }
.ar-btn-primary:hover { opacity: 0.85; }
.ar-btn-ghost { background: transparent; color: #5f5e5a; border: 0.5px solid #d0cfc8; }
.ar-btn-ghost:hover { background: #f1efe8; color: #1a1a1a; }
</style>

<div class="ar-wrap">
    <div class="ar-inner">

        {{-- Back link --}}
        <div class="ar-header">
            <a href="{{ url()->previous() }}" class="ar-back">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M10 12L6 8l4-4"/></svg>
                Back
            </a>
            <div class="ar-title">Assign role</div>
            <div class="ar-subtitle">{{ $user->name }}</div>
        </div>

        {{-- Success --}}
        @if(session('success'))
            <div class="ar-alert ar-alert-success">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="8" cy="8" r="6.5"/><path d="M5.5 8l2 2 3-3"/>
                </svg>
                {{ session('success') }}
            </div>
        @endif

        {{-- Errors --}}
        @if($errors->any())
            <div class="ar-alert ar-alert-error">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="8" cy="8" r="6.5"/><path d="M8 5v3.5M8 11v.5"/>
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

        {{-- Main card --}}
        <div class="ar-card">
            <div class="ar-card-header">
                <span class="ar-card-header-title">User & role</span>
            </div>
            <div class="ar-card-body">
                <form action="{{ route('superadmin.assign-role', $user->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    {{-- Avatar section --}}
                    <div class="ar-avatar-section">
                        @if($user->profile_image)
                            <img src="{{ asset('storage/' . $user->profile_image) }}"
                                 class="ar-avatar" id="arAvatarImg" alt="{{ $user->name }}">
                        @else
                            <div class="ar-avatar-placeholder" id="arAvatarPlaceholder">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/>
                                </svg>
                            </div>
                            <img src="" class="ar-avatar" id="arAvatarImg" alt="{{ $user->name }}" style="display:none;">
                        @endif

                        <div class="ar-avatar-name">{{ $user->name }}</div>
                        <div class="ar-avatar-email">{{ $user->email }}</div>

                        <div class="ar-upload-zone">
                            <input type="file" name="profile_image" accept="image/*"
                                   class="ar-upload-input" id="arFileInput"
                                   onchange="previewImage(this)">
                            <div class="ar-upload-btn">
                                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path d="M8 11V4M5 7l3-3 3 3"/><path d="M3 13h10"/>
                                </svg>
                                Change photo
                            </div>
                        </div>
                        <div class="ar-upload-hint">PNG, JPG, GIF — max 5MB</div>
                        <div class="ar-file-chosen" id="arFileName"></div>
                    </div>

                    {{-- Role select --}}
                    <div class="ar-field">
                        <label class="ar-label" for="role">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <circle cx="8" cy="6" r="3"/><path d="M2 14c0-3 2.7-5 6-5s6 2 6 5"/>
                            </svg>
                            Role
                        </label>
                        <select name="role" id="role" required class="ar-select" onchange="updateRolePreview(this)">
                            @foreach(\App\Models\User::ROLES as $role)
                                @if($role !== 'guest')
                                    <option value="{{ $role }}" {{ $user->role === $role ? 'selected' : '' }}>
                                        {{ \App\Models\User::formatRoleLabel($role) }}
                                    </option>
                                @endif
                            @endforeach
                        </select>

                        {{-- Role preview --}}
                        <div class="ar-role-preview" id="arRolePreview">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" id="arRoleIcon">
                                <circle cx="8" cy="6" r="3"/><path d="M2 14c0-3 2.7-5 6-5s6 2 6 5"/>
                            </svg>
                            <span id="arRoleLabel"></span>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="ar-footer">
                        <a href="{{ url()->previous() }}" class="ar-btn ar-btn-ghost">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M10 12L6 8l4-4"/>
                            </svg>
                            Cancel
                        </a>
                        <button type="submit" class="ar-btn ar-btn-primary">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path d="M3 8.5l3.5 3.5L13 4"/>
                            </svg>
                            Update user
                        </button>
                    </div>

                </form>
            </div>
        </div>

    </div>
</div>

<script>
const roleLabels = @json(collect(\App\Models\User::ROLES)->mapWithKeys(fn ($role) => [$role => \App\Models\User::formatRoleLabel($role)]));
const roleStyles = {
    'super_admin':      { bg: '#FAEEDA', color: '#854F0B' },
    'admin':            { bg: '#FCEBEB', color: '#A32D2D' },
    'dean':             { bg: '#FAEEDA', color: '#854F0B' },
    'instructor_admin': { bg: '#E6F1FB', color: '#185FA5' },
    'secretary':        { bg: '#E1F5EE', color: '#0F6E56' },
    'cbma_student':     { bg: '#E1F5EE', color: '#0F6E56' },
    'guest':            { bg: '#F1EFE8', color: '#5F5E5A' },
};

function updateRolePreview(sel) {
    const val     = sel.value;
    const style   = roleStyles[val] || { bg: '#F1EFE8', color: '#5F5E5A' };
    const label   = roleLabels[val] || val.replace(/_/g, ' ');
    const preview = document.getElementById('arRolePreview');
    preview.style.background = style.bg;
    preview.style.color      = style.color;
    document.getElementById('arRoleLabel').textContent = label;
    preview.classList.add('visible');
}

function previewImage(input) {
    if (!input.files || !input.files[0]) return;
    const file     = input.files[0];
    const img      = document.getElementById('arAvatarImg');
    const ph       = document.getElementById('arAvatarPlaceholder');
    const nameEl   = document.getElementById('arFileName');

    const reader   = new FileReader();
    reader.onload  = e => {
        img.src          = e.target.result;
        img.style.display = 'block';
        if (ph) ph.style.display = 'none';
    };
    reader.readAsDataURL(file);

    nameEl.textContent    = file.name;
    nameEl.style.display  = 'block';
}

// Init badge on page load
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('role');
    if (sel && sel.value) updateRolePreview(sel);
});
</script>

</x-layouts.app>
