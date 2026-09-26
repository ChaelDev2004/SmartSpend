@php
    $appName = config('app.name', 'SmartSpend');
@endphp

<style>
    @import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');

    .auth-page {
        --ink: #102018;
        --muted: #5d6f68;
        --line: #d5e0dc;
        --surface: #ffffff;
        --accent: #0e7c6b;
        --accent-2: #0b5f52;
        --accent-soft: rgba(14,124,107,.12);
        min-height: 100vh;
        font-family: 'Manrope', sans-serif;
        color: var(--ink);
        display: grid;
        grid-template-columns: 1.1fr 0.9fr;
        background: #eef3f2;
    }

    .auth-visual {
        position: relative;
        overflow: hidden;
        min-height: 100vh;
        color: #fff;
        background:
            linear-gradient(160deg, rgba(20,90,140,.82), rgba(14,124,107,.75) 50%, rgba(11,95,82,.85)),
            url('{{ asset('assets/img/curved-images/student1.jpg') }}') center/cover;
    }

    .auth-visual::after {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(500px 280px at 20% 20%, rgba(255,255,255,.16), transparent 60%),
            radial-gradient(420px 240px at 80% 80%, rgba(0,0,0,.18), transparent 55%);
    }

    .auth-visual-inner {
        position: relative;
        z-index: 1;
        height: 100%;
        padding: 48px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .auth-brand {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        font-family: 'Fraunces', serif;
        font-size: 1.5rem;
        font-weight: 700;
        color: #fff;
        text-decoration: none;
    }

    .auth-brand-mark {
        width: 44px;
        height: 44px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        background: rgba(255,255,255,.16);
        border: 1px solid rgba(255,255,255,.28);
    }

    .auth-visual h1 {
        font-family: 'Fraunces', serif;
        font-size: clamp(2rem, 3.4vw, 3.2rem);
        letter-spacing: -.02em;
        line-height: 1.1;
        max-width: 11ch;
        margin-bottom: 14px;
    }

    .auth-visual p {
        max-width: 34ch;
        color: rgba(255,255,255,.88);
        font-size: 1.05rem;
    }

    .auth-panel {
        display: grid;
        place-items: center;
        padding: 40px 24px;
    }

    .auth-card {
        width: 100%;
        max-width: 440px;
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 24px;
        box-shadow: 0 24px 60px rgba(16,32,24,.08);
        padding: 32px 28px;
        animation: authRise .45s ease both;
    }

    .auth-card h2 {
        font-family: 'Fraunces', serif;
        font-size: 1.8rem;
        letter-spacing: -.02em;
        margin: 0 0 6px;
    }

    .auth-card .sub {
        color: var(--muted);
        margin-bottom: 24px;
        font-size: .95rem;
    }

    .auth-field { margin-bottom: 14px; }

    .auth-field label {
        display: block;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 6px;
    }

    .auth-input {
        width: 100%;
        border: 1px solid var(--line);
        background: #f7faf9;
        border-radius: 14px;
        padding: 13px 14px;
        font: inherit;
        color: var(--ink);
        outline: none;
        transition: .18s ease;
    }

    .auth-pass-wrap {
        position: relative;
    }

    .auth-pass-wrap .auth-input {
        padding-right: 48px;
    }

    .auth-pass-toggle {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 10px;
        background: transparent;
        color: var(--muted);
        display: grid;
        place-items: center;
        cursor: pointer;
        transition: color .15s ease, background .15s ease;
    }

    .auth-pass-toggle:hover {
        color: var(--accent);
        background: var(--accent-soft);
    }

    .auth-pass-toggle:focus-visible {
        outline: 2px solid rgba(14,124,107,.45);
        outline-offset: 1px;
    }

    .auth-pass-toggle .icon-hide { display: none; }
    .auth-pass-toggle.is-visible .icon-show { display: none; }
    .auth-pass-toggle.is-visible .icon-hide { display: block; }

    .auth-input:focus {
        border-color: rgba(14,124,107,.55);
        box-shadow: 0 0 0 4px var(--accent-soft);
        background: #fff;
    }

    .auth-input.is-invalid {
        border-color: #c0392b;
        background: #fdf2f1;
    }

    .auth-error {
        color: #c0392b;
        font-size: .82rem;
        margin-top: 6px;
        font-weight: 600;
    }

    .auth-check {
        display: inline-flex;
        align-items: flex-start;
        gap: 8px;
        font-size: .88rem;
        color: var(--muted);
        cursor: pointer;
        user-select: none;
        margin: 4px 0 16px;
    }

    .auth-check input {
        width: 16px;
        height: 16px;
        margin-top: 2px;
        accent-color: var(--accent);
        flex-shrink: 0;
    }

    .auth-link {
        color: var(--accent);
        font-weight: 700;
        text-decoration: none;
    }

    .auth-link:hover { text-decoration: underline; }

    .auth-btn {
        width: 100%;
        border: 0;
        border-radius: 999px;
        padding: 14px 18px;
        font: inherit;
        font-weight: 800;
        color: #fff;
        cursor: pointer;
        background: linear-gradient(145deg, var(--accent), var(--accent-2));
        box-shadow: 0 12px 28px var(--accent-soft);
        transition: transform .15s ease;
    }

    .auth-btn:hover { transform: translateY(-1px); }
    .auth-btn:disabled { opacity: .65; cursor: wait; transform: none; }

    .auth-footer {
        text-align: center;
        margin-top: 18px;
        color: var(--muted);
        font-size: .92rem;
    }

    .auth-note {
        margin-top: 14px;
        padding: 12px 14px;
        border-radius: 12px;
        background: var(--accent-soft);
        color: var(--accent-2);
        font-size: .82rem;
        font-weight: 600;
        line-height: 1.45;
    }

    @keyframes authRise {
        from { opacity: 0; transform: translateY(12px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 920px) {
        .auth-page { grid-template-columns: 1fr; }
        .auth-visual { min-height: 220px; }
        .auth-visual-inner { padding: 28px 24px; }
        .auth-visual h1 { font-size: 2rem; max-width: none; }
    }
</style>

<div class="auth-page">
    <aside class="auth-visual">
        <div class="auth-visual-inner">
            <a href="{{ url('/') }}" class="auth-brand">
                <span class="auth-brand-mark">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                </span>
                {{ $appName }}
            </a>
            <div>
                <h1>Create your account</h1>
                <p>Join the community. New accounts start as guests until an admin assigns your role.</p>
            </div>
            <div style="opacity:.75;font-size:.85rem;">Free signup · Admin role approval</div>
        </div>
    </aside>

    <section class="auth-panel">
        <div class="auth-card">
            <h2>Sign up</h2>
            <p class="sub">Fill in your details to get started.</p>

            @if ($errors->any())
                <div class="auth-error" style="margin-bottom:14px;" role="alert">{{ $errors->first() }}</div>
            @endif
            @if (session('error'))
                <div class="auth-error" style="margin-bottom:14px;" role="alert">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('register.post') }}" wire:submit.prevent="register">
                @csrf
                <div class="auth-field">
                    <label for="reg-name">Full name</label>
                    <input
                        id="reg-name"
                        type="text"
                        name="name"
                        class="auth-input @error('name') is-invalid @enderror"
                        wire:model="name"
                        value="{{ old('name') }}"
                        placeholder="Jane Doe"
                        autocomplete="name"
                        required
                        autofocus
                    >
                    @error('name') <div class="auth-error">{{ $message }}</div> @enderror
                </div>

                <div class="auth-field">
                    <label for="reg-email">Email</label>
                    <input
                        id="reg-email"
                        type="email"
                        name="email"
                        class="auth-input @error('email') is-invalid @enderror"
                        wire:model="email"
                        value="{{ old('email') }}"
                        placeholder="you@example.com"
                        autocomplete="email"
                        required
                    >
                    @error('email') <div class="auth-error">{{ $message }}</div> @enderror
                </div>

                <div class="auth-field">
                    <label for="reg-password">Password</label>
                    <div class="auth-pass-wrap">
                        <input
                            id="reg-password"
                            type="password"
                            name="password"
                            class="auth-input @error('password') is-invalid @enderror"
                            wire:model="password"
                            placeholder="At least 6 characters"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="auth-pass-toggle"
                            data-target="reg-password"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <svg class="icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    @error('password') <div class="auth-error">{{ $message }}</div> @enderror
                </div>

                <div class="auth-field">
                    <label for="reg-password-confirm">Confirm password</label>
                    <div class="auth-pass-wrap">
                        <input
                            id="reg-password-confirm"
                            type="password"
                            name="password_confirmation"
                            class="auth-input @error('password_confirmation') is-invalid @enderror"
                            wire:model="password_confirmation"
                            placeholder="Repeat password"
                            autocomplete="new-password"
                            required
                        >
                        <button
                            type="button"
                            class="auth-pass-toggle"
                            data-target="reg-password-confirm"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <svg class="icon-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="icon-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <label class="auth-check">
                    <input type="checkbox" name="terms" value="1" wire:model="terms" @checked(old('terms'))>
                    <span>I agree to the <strong>Terms and Conditions</strong></span>
                </label>
                @error('terms') <div class="auth-error" style="margin-top:-8px;margin-bottom:12px;">{{ $message }}</div> @enderror

                <button type="submit" class="auth-btn" wire:loading.attr="disabled" wire:target="register">
                    <span wire:loading.remove wire:target="register">Create account</span>
                    <span wire:loading wire:target="register">Creating account...</span>
                </button>
            </form>

            <div class="auth-note">
                After signup you’ll open the Guest hub. You can browse content, events, and docs, and like or comment. A super admin assigns your full role later.
            </div>

            <div class="auth-footer">
                Already have an account?
                <a href="{{ route('login') }}" class="auth-link">Sign in</a>
            </div>
        </div>
    </section>
</div>

<script>
    document.querySelectorAll('.auth-pass-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-target'));
            if (!input) return;
            var showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            btn.classList.toggle('is-visible', showing);
            btn.setAttribute('aria-pressed', showing ? 'true' : 'false');
            btn.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
        });
    });
</script>
