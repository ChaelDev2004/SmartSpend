<x-layouts.app>
<style>
    .sa-prov {
        --surface: #ffffff;
        --border: #d7e4e1;
        --text: #102018;
        --muted: #5a736e;
        --accent: #0e7c6b;
        --danger: #c0392b;
        --shadow: 0 10px 30px rgba(16, 32, 24, .06);
        max-width: 560px;
        margin: 0 auto;
        padding: 28px 20px 64px;
        color: var(--text);
    }
    html.dark-mode .sa-prov,
    [data-theme="dark"] .sa-prov {
        --surface: #14201c;
        --border: #2a3d36;
        --text: #e8f2ee;
        --muted: #9bb0a8;
        --accent: #3db89f;
        --danger: #f07167;
        --shadow: 0 12px 32px rgba(0, 0, 0, .28);
    }
    .sa-prov h1 {
        margin: 0 0 6px;
        font-size: clamp(1.35rem, 2.4vw, 1.75rem);
        letter-spacing: -.02em;
    }
    .sa-prov .lede { margin: 0 0 20px; color: var(--muted); line-height: 1.5; }
    .sa-prov-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 18px;
        box-shadow: var(--shadow);
        padding: 22px;
    }
    .sa-prov-meta {
        margin: 0 0 18px;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid var(--border);
        font-size: .9rem;
        line-height: 1.45;
        color: var(--muted);
    }
    .sa-prov-meta strong { color: var(--text); }
    .sa-prov label {
        display: block;
        font-size: .8rem;
        font-weight: 700;
        letter-spacing: .03em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 6px;
    }
    .sa-prov .field { margin-bottom: 16px; }
    .sa-prov input {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: transparent;
        color: var(--text);
        font-size: 1rem;
    }
    .sa-prov .hint { margin: 6px 0 0; font-size: .85rem; color: var(--muted); line-height: 1.4; }
    .sa-prov .error { margin: 6px 0 0; color: var(--danger); font-size: .85rem; }
    .sa-prov-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
    .sa-prov button, .sa-prov a.btn {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 11px 16px; border-radius: 12px; font-weight: 700;
        font-size: .92rem; text-decoration: none; border: 0; cursor: pointer;
    }
    .sa-prov button { background: var(--accent); color: #fff; }
    .sa-prov a.btn { background: transparent; border: 1px solid var(--border); color: var(--text); }
</style>

<div class="sa-prov">
    <h1>Provision business account</h1>
    <p class="lede">Creates a new <strong>business</strong> user. Temporary password is emailed once. The applicant’s member login is not changed.</p>

    <div class="sa-prov-card">
        <div class="sa-prov-meta">
            <div><strong>{{ $application->business_name }}</strong></div>
            <div>Applicant: {{ $application->full_name }}</div>
            <div>Application email: {{ $application->email }}</div>
            @if($application->user)
                <div>Member login: {{ $application->user->email }}</div>
            @endif
        </div>

        <form method="POST" action="{{ route('superadmin.franchise.provision.store', $application) }}">
            @csrf
            <div class="field">
                <label for="name">Account name</label>
                <input id="name" name="name" type="text" required maxlength="255"
                       value="{{ old('name', $application->business_name ?: $application->full_name) }}">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="email">Business login email</label>
                <input id="email" name="email" type="email" required maxlength="255"
                       value="{{ old('email', $application->email) }}">
                <p class="hint">Defaults to the application email. Must be unique — if the member already uses that address, enter a different email for this business login.</p>
                @error('email')<p class="error">{{ $message }}</p>@enderror
            </div>

            <div class="sa-prov-actions">
                <button type="submit">Create business account</button>
                <a class="btn" href="{{ route('superadmin.franchise.applications') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>
</x-layouts.app>
