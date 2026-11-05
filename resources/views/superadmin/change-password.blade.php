<x-layouts.app>
@php
    $initial = strtoupper(substr($user->name, 0, 1));
@endphp

<style>
    .cpw {
        --ink: #0f172a;
        --muted: #64748b;
        --line: #e2e8f0;
        --accent: #0e7c6b;
        --accent-2: #0b5f52;
        font-family: Manrope, system-ui, sans-serif;
        color: var(--ink);
        max-width: 560px;
        margin: 1.5rem auto 3rem;
        padding: 0 1rem;
    }
    .cpw-card {
        background: #fff;
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: 0 10px 30px rgba(15,23,42,.05);
        overflow: hidden;
    }
    .cpw-head {
        padding: 1.5rem 1.5rem 1.1rem;
        background:
            radial-gradient(420px 180px at 0% 0%, rgba(14,124,107,.12), transparent 55%),
            linear-gradient(180deg, #fff, #f8fafc);
        border-bottom: 1px solid var(--line);
    }
    .cpw-kicker {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 6px;
    }
    .cpw-head h1 {
        margin: 0 0 1rem;
        font-size: 1.45rem;
        letter-spacing: -.02em;
    }
    .cpw-user {
        display: flex;
        align-items: center;
        gap: .85rem;
    }
    .cpw-avatar {
        width: 48px;
        height: 48px;
        border-radius: 14px;
        background: #0e7c6b;
        color: #fff;
        display: grid;
        place-items: center;
        font-weight: 800;
        overflow: hidden;
        flex-shrink: 0;
    }
    .cpw-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .cpw-user strong { display: block; }
    .cpw-user span { color: var(--muted); font-size: .9rem; }
    .cpw-body { padding: 1.35rem 1.5rem 1.5rem; }
    .cpw-field { margin-bottom: 1rem; }
    .cpw-field label {
        display: block;
        font-size: .78rem;
        font-weight: 800;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .04em;
        margin-bottom: .4rem;
    }
    .cpw-input-wrap {
        position: relative;
    }
    .cpw-field input {
        width: 100%;
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: .75rem 2.75rem .75rem .9rem;
        font: inherit;
        background: #fff;
    }
    .cpw-field input:focus {
        outline: none;
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(14,124,107,.12);
    }
    .cpw-toggle {
        position: absolute;
        right: .55rem;
        top: 50%;
        transform: translateY(-50%);
        width: 34px;
        height: 34px;
        border: 0;
        border-radius: 8px;
        background: transparent;
        color: var(--muted);
        cursor: pointer;
        display: grid;
        place-items: center;
    }
    .cpw-toggle:hover { color: var(--accent); background: rgba(14,124,107,.08); }
    .cpw-toggle .cpw-eye-off { display: none; }
    .cpw-toggle.is-shown .cpw-eye-on { display: none; }
    .cpw-toggle.is-shown .cpw-eye-off { display: block; }
    .cpw-help { color: var(--muted); font-size: .82rem; margin-top: .35rem; }
    .cpw-error { color: #b91c1c; font-size: .82rem; margin-top: .35rem; }
    .cpw-check {
        display: flex;
        align-items: flex-start;
        gap: .55rem;
        margin: 1rem 0 1.25rem;
        color: var(--muted);
        font-size: .9rem;
    }
    .cpw-check input { margin-top: .2rem; }
    .cpw-actions { display: flex; flex-wrap: wrap; gap: .6rem; }
    .cpw-btn {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        border: 0;
        border-radius: 12px;
        padding: .75rem 1rem;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }
    .cpw-btn.primary { background: linear-gradient(135deg, var(--accent), var(--accent-2)); color: #fff; }
    .cpw-btn.ghost { background: #f1f5f9; color: var(--ink); }
    .cpw-alert {
        margin-bottom: 1rem;
        padding: .85rem 1rem;
        border-radius: 12px;
        font-weight: 600;
    }
    .cpw-alert.ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .cpw-alert.err { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
</style>

<div class="cpw">
    <div class="cpw-card">
        <div class="cpw-head">
            <div class="cpw-kicker">Account security</div>
            <h1>Set new password</h1>
            <div class="cpw-user">
                <div class="cpw-avatar">
                    @if($user->profile_image && file_exists(public_path('storage/' . $user->profile_image)))
                        <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}">
                    @else
                        {{ $initial }}
                    @endif
                </div>
                <div>
                    <strong>{{ $user->name }}</strong>
                    <span>{{ $user->email }} · {{ $user->role_label }}</span>
                </div>
            </div>
        </div>

        <div class="cpw-body">
            @if(session('success'))
                <div class="cpw-alert ok">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="cpw-alert err">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('superadmin.user.update-password', $user) }}">
                @csrf
                @method('PUT')

                <div class="cpw-field">
                    <label for="password">New password</label>
                    <div class="cpw-input-wrap">
                        <input id="password" type="password" name="password" required autocomplete="new-password">
                        <button type="button" class="cpw-toggle" data-target="password" aria-label="Show password">
                            <svg class="cpw-eye-on" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="cpw-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                    <div class="cpw-help">At least 8 characters.</div>
                    @error('password') <div class="cpw-error">{{ $message }}</div> @enderror
                </div>

                <div class="cpw-field">
                    <label for="password_confirmation">Confirm new password</label>
                    <div class="cpw-input-wrap">
                        <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                        <button type="button" class="cpw-toggle" data-target="password_confirmation" aria-label="Show password">
                            <svg class="cpw-eye-on" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="cpw-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        </button>
                    </div>
                </div>

                <label class="cpw-check">
                    <input type="checkbox" name="notify_user" value="1" checked>
                    <span>Notify the user that their password was changed.</span>
                </label>

                <div class="cpw-actions">
                    <button type="submit" class="cpw-btn primary">Save new password</button>
                    <a href="{{ route('superadmin.user.profile', $user) }}" class="cpw-btn ghost">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.querySelectorAll('.cpw-toggle').forEach(function (btn) {
    btn.addEventListener('click', function () {
        const input = document.getElementById(btn.getAttribute('data-target'));
        if (!input) return;
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.classList.toggle('is-shown', show);
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
});
</script>
</x-layouts.app>
