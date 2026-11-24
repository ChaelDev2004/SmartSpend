<x-layouts.app>
<style>
.sa-ms {
    --surface: #ffffff;
    --surface-2: #f3f9f7;
    --border: #d7e4e1;
    --text: #102018;
    --muted: #5a736e;
    --accent: #0e7c6b;
    --accent-soft: #e7f6f2;
    --success: #1f9d6c;
    --success-soft: #eaf7f1;
    --danger: #c0392b;
    --danger-soft: #fdecea;
    --shadow: 0 10px 28px rgba(16, 32, 24, .06);
    --radius: 18px;
    max-width: 720px;
    margin: 0 auto;
    padding: 28px 20px 64px;
    color: var(--text);
    font-family: Manrope, sans-serif;
}
.sa-ms-hero {
    border: 1px solid var(--border);
    border-radius: calc(var(--radius) + 4px);
    background:
        radial-gradient(120% 90% at 100% 0%, rgba(14, 124, 107, .16), transparent 55%),
        var(--surface);
    box-shadow: var(--shadow);
    padding: 24px 26px;
    margin-bottom: 20px;
}
.sa-ms-eyebrow {
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}
.sa-ms-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.45rem, 2.4vw, 1.9rem);
    letter-spacing: -.03em;
}
.sa-ms-hero p {
    margin: 0;
    color: var(--muted);
    line-height: 1.55;
}
.sa-ms-alert {
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-weight: 600;
    border: 1px solid var(--border);
}
.sa-ms-alert.ok { background: var(--success-soft); }
.sa-ms-alert.err { background: var(--danger-soft); }
.sa-ms-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding: 20px;
}
.sa-ms-form { display: grid; gap: 14px; }
.sa-ms-form label {
    display: block;
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .05em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 6px;
}
.sa-ms-form input {
    width: 100%;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 11px 12px;
    background: var(--surface-2);
    color: var(--text);
    font: inherit;
}
.sa-ms-form input:focus {
    outline: none;
    border-color: var(--accent);
    box-shadow: 0 0 0 3px var(--accent-soft);
}
.sa-ms-hint {
    margin: 0;
    color: var(--muted);
    font-size: .84rem;
    line-height: 1.45;
}
.sa-ms-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 6px;
}
.sa-ms-btn {
    border: 0;
    border-radius: 12px;
    padding: 11px 16px;
    font-weight: 800;
    font-size: .88rem;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: var(--accent);
    color: #fff;
}
.sa-ms-btn-ghost {
    background: var(--surface-2);
    color: var(--text);
    border: 1px solid var(--border);
}
.sa-ms-preview {
    margin-top: 16px;
    padding: 12px 14px;
    border-radius: 12px;
    background: var(--accent-soft);
    color: var(--accent);
    font-size: .88rem;
    font-weight: 700;
}
</style>

@php
    $fromAddress = old('from_address', $settings->from_address ?: config('mail.from.address'));
    $fromName = old('from_name', $settings->from_name ?: config('mail.from.name'));
@endphp

<div class="sa-ms">
    <header class="sa-ms-hero">
        <div class="sa-ms-eyebrow">Super Admin · Settings</div>
        <h1>Mail settings</h1>
        <p>Set the from name and email used when the system sends passwords and other account emails.</p>
    </header>

    @if(session('success'))
        <div class="sa-ms-alert ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="sa-ms-alert err">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="sa-ms-alert err">{{ $errors->first() }}</div>
    @endif

    <div class="sa-ms-card">
        <form method="POST" action="{{ route('superadmin.settings.mail') }}" class="sa-ms-form">
            @csrf
            <div>
                <label for="from_name">From name</label>
                <input id="from_name" name="from_name" type="text" value="{{ $fromName }}" required maxlength="255" placeholder="SmartSpend">
            </div>
            <div>
                <label for="from_address">From email</label>
                <input id="from_address" name="from_address" type="email" value="{{ $fromAddress }}" required maxlength="255" placeholder="noreply@yourdomain.com">
                <p class="sa-ms-hint" style="margin-top:8px;">This address is used as the sender for password and credential emails. It should match your SMTP/mail provider.</p>
            </div>
            <div class="sa-ms-actions">
                <button type="submit" class="sa-ms-btn"><i class="fas fa-save"></i> Save mail settings</button>
                <a href="{{ route('user-management') }}" class="sa-ms-btn sa-ms-btn-ghost">Back to users</a>
            </div>
        </form>

        <div class="sa-ms-preview">
            Outgoing mail will appear as: {{ $fromName }} &lt;{{ $fromAddress }}&gt;
        </div>
    </div>
</div>
</x-layouts.app>
