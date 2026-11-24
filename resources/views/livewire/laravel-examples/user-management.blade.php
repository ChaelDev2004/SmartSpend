@php
$facultyGroups = \App\Models\User::facultyGroups();
$facultyRoles = \App\Models\User::facultyRoles();
$activeFaculty = request('faculty');
$viewerRole = auth()->user()?->role;
$facultyOnlyViewer = in_array($viewerRole, ['admin', 'sub_admin'], true);
$facultyTabBase = request()->routeIs('user-management')
    ? route('user-management')
    : route('superadmin.all-users');

if (! isset($users)) {
    $query = \App\Models\User::notArchived();

    if ($activeFaculty && isset($facultyGroups[$activeFaculty])) {
        $query->whereIn('role', $facultyGroups[$activeFaculty]['roles']);
    } elseif (request()->filled('role') && ! $facultyOnlyViewer) {
        $query->where('role', request('role'));
    } else {
        // Default / All faculty tab: instructors, students, sub admins, secretaries only
        $query->whereIn('role', $facultyRoles);
    }

    if (request()->filled('search')) {
        $search = request('search');
        $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('role', 'like', "%{$search}%");
        });
    }

    $users = $query->orderBy('name')->paginate(20)->withQueryString();
}

$facultyCounts = [];
foreach ($facultyGroups as $key => $group) {
    $facultyCounts[$key] = \App\Models\User::notArchived()->whereIn('role', $group['roles'])->count();
}
@endphp

<style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=Playfair+Display:wght@600&display=swap');

    :root {
        --bg:            #f4f3ef;
        --surface:       #ffffff;
        --surface-alt:   #fafaf8;
        --border:        #e2dfd8;
        --text-primary:  #1a1a2e;
        --text-secondary:#6b6b7a;
        --text-muted:    #9e9e9e;
        --accent:        #2c3e50;
        --accent-light:  #3d5166;
        --accent-glow:   rgba(44,62,80,0.08);
        --success:       #2d7a4f;
        --success-bg:    #eaf4ef;
        --success-border:#9dcdb5;
        --warning:       #b8620a;
        --warning-bg:    #fdf3e7;
        --warning-border:#f0c88a;
        --danger:        #c0392b;
        --danger-bg:     #fcecea;
        --danger-border: #e8aaaa;
        --info:          #1a6b8a;
        --info-bg:       #e8f4f8;
        --info-border:   #aad4e4;
        --purple:        #6d3fa0;
        --purple-bg:     #f2eafa;
        --purple-border: #c9a8e8;
        --radius:        10px;
        --radius-lg:     16px;
        --shadow-sm:     0 1px 3px rgba(0,0,0,0.06);
        --shadow:        0 4px 16px rgba(0,0,0,0.07), 0 1px 4px rgba(0,0,0,0.04);
        --transition:    0.2s ease;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
        font-family: 'DM Sans', sans-serif;
        background: var(--bg);
        color: var(--text-primary);
        min-height: 100vh;
    }

    /* ── Wrapper ─────────────────────────────────── */
    .au-wrapper {
        max-width: 1200px;
        margin: 0 auto;
        padding: 36px 24px 60px;
    }

    /* ── Header ──────────────────────────────────── */
    .au-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 24px;
        animation: auFadeDown 0.4s ease both;
        flex-wrap: wrap;
        gap: 14px;
    }

    .au-header-left {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .au-header-eyebrow {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    .au-header-title {
        font-family: 'Playfair Display', serif;
        font-size: 26px;
        color: var(--text-primary);
        line-height: 1.2;
    }

    .au-header-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* ── Buttons ─────────────────────────────────── */
    .au-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 18px;
        border: 1.5px solid transparent;
        border-radius: var(--radius);
        font-family: 'DM Sans', sans-serif;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all var(--transition);
        white-space: nowrap;
        box-shadow: var(--shadow-sm);
    }

    .au-btn-primary {
        background: var(--accent);
        color: #fff;
        border-color: var(--accent);
    }

    .au-btn-primary:hover {
        background: var(--accent-light);
        box-shadow: 0 4px 14px rgba(44,62,80,0.25);
        transform: translateY(-1px);
    }

    .au-btn-warning {
        background: var(--warning-bg);
        color: var(--warning);
        border-color: var(--warning-border);
    }

    .au-btn-warning:hover {
        background: #fce8cc;
        box-shadow: 0 4px 12px rgba(184,98,10,0.15);
        transform: translateY(-1px);
    }

    .au-btn-warning .au-btn-badge {
        background: var(--warning);
        color: #fff;
        border-radius: 20px;
        padding: 1px 7px;
        font-size: 11px;
    }

    /* ── Alerts ──────────────────────────────────── */
    .au-alert {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        border-radius: var(--radius);
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 18px;
        animation: auFadeDown 0.3s ease both;
        position: relative;
    }

    .au-alert.success {
        background: var(--success-bg);
        border: 1px solid var(--success-border);
        color: var(--success);
    }

    .au-alert.error {
        background: var(--danger-bg);
        border: 1px solid var(--danger-border);
        color: var(--danger);
    }

    .au-alert-close {
        margin-left: auto;
        background: none;
        border: none;
        cursor: pointer;
        color: inherit;
        font-size: 16px;
        opacity: 0.6;
        padding: 2px 6px;
        border-radius: 4px;
        transition: opacity var(--transition);
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .au-alert-close:hover { opacity: 1; }

    /* ── Created-user success modal ──────────────── */
    .au-modal {
        position: fixed;
        inset: 0;
        z-index: 1200;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(16, 32, 24, .48);
    }
    .au-modal.is-open { display: flex; }
    .au-modal-panel {
        width: min(460px, 100%);
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 16px;
        box-shadow: 0 20px 50px rgba(16, 32, 24, .22);
        overflow: hidden;
        animation: auFadeUp .25s ease both;
    }
    .au-modal-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 20px 0;
    }
    .au-modal-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: var(--success-bg);
        color: var(--success);
        display: grid;
        place-items: center;
        margin-bottom: 12px;
    }
    .au-modal-head h2 {
        margin: 0 0 4px;
        font-size: 1.15rem;
        letter-spacing: -.02em;
        color: var(--text-primary);
    }
    .au-modal-head p {
        margin: 0;
        color: var(--text-secondary);
        font-size: .9rem;
        line-height: 1.45;
    }
    .au-modal-close {
        border: 0;
        background: var(--surface-alt);
        color: var(--text-secondary);
        width: 34px;
        height: 34px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 1.15rem;
        line-height: 1;
        flex-shrink: 0;
    }
    .au-modal-body { padding: 16px 20px 8px; }
    .au-modal-rows { display: grid; gap: 10px; }
    .au-modal-row {
        background: var(--surface-alt);
        border: 1px solid var(--border);
        border-radius: 12px;
        padding: 10px 12px;
    }
    .au-modal-row label {
        display: block;
        font-size: .68rem;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: var(--text-secondary);
        margin-bottom: 4px;
    }
    .au-modal-row-value {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        font-size: .95rem;
        font-weight: 700;
        color: var(--text-primary);
        word-break: break-all;
    }
    .au-modal-row-value code {
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: .9rem;
    }
    .au-modal-copy {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 8px;
        padding: 6px 8px;
        font-size: .72rem;
        font-weight: 800;
        cursor: pointer;
        color: var(--accent);
        flex-shrink: 0;
    }
    .au-modal-note {
        margin-top: 12px;
        padding: 10px 12px;
        border-radius: 10px;
        font-size: .84rem;
        line-height: 1.45;
        font-weight: 600;
    }
    .au-modal-note.ok {
        background: var(--success-bg);
        color: var(--success);
        border: 1px solid var(--success-border);
    }
    .au-modal-note.warn {
        background: var(--warning-bg);
        color: var(--warning);
        border: 1px solid var(--warning-border);
    }
    .au-modal-foot {
        padding: 12px 20px 18px;
        display: flex;
        justify-content: flex-end;
        gap: 8px;
    }

    /* ── Stats Row ───────────────────────────────── */
    .au-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 22px;
        animation: auFadeUp 0.45s ease 0.05s both;
    }

    .au-stat-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 18px 20px;
        box-shadow: var(--shadow-sm);
        display: flex;
        align-items: center;
        gap: 14px;
        transition: box-shadow var(--transition), transform var(--transition);
    }

    .au-stat-card:hover {
        box-shadow: var(--shadow);
        transform: translateY(-2px);
    }

    .au-stat-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .au-stat-icon svg {
        width: 22px;
        height: 22px;
    }

    .au-stat-icon.blue   { background: var(--info-bg); color: var(--info); }
    .au-stat-icon.green  { background: var(--success-bg); color: var(--success); }
    .au-stat-icon.purple { background: var(--purple-bg); color: var(--purple); }
    .au-stat-icon.red    { background: var(--danger-bg); color: var(--danger); }

    .au-stat-info { display: flex; flex-direction: column; gap: 2px; }

    .au-stat-value {
        font-family: 'Playfair Display', serif;
        font-size: 24px;
        font-weight: 600;
        line-height: 1;
    }

    .au-stat-value.blue   { color: var(--info); }
    .au-stat-value.green  { color: var(--success); }
    .au-stat-value.purple { color: var(--purple); }
    .au-stat-value.red    { color: var(--danger); }

    .au-stat-label {
        font-size: 11.5px;
        font-weight: 500;
        color: var(--text-muted);
    }

    /* ── Main Card ───────────────────────────────── */
    .au-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
        overflow: hidden;
        animation: auFadeUp 0.45s ease 0.1s both;
    }

    /* ── Toolbar ─────────────────────────────────── */
    .au-toolbar {
        padding: 18px 22px;
        border-bottom: 1px solid var(--border);
        background: var(--surface-alt);
        display: flex;
        gap: 12px;
        flex-wrap: wrap;
        align-items: center;
    }

    .au-search-wrap {
        position: relative;
        flex: 1;
        min-width: 220px;
    }

    .au-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        pointer-events: none;
        display: flex;
        align-items: center;
    }

    .au-search-icon svg {
        width: 14px;
        height: 14px;
    }

    .au-search-input {
        width: 100%;
        padding: 9px 40px 9px 36px;
        font-family: 'DM Sans', sans-serif;
        font-size: 13.5px;
        color: var(--text-primary);
        background: var(--surface);
        border: 1.5px solid var(--border);
        border-radius: var(--radius);
        outline: none;
        transition: border-color var(--transition), box-shadow var(--transition);
    }

    .au-search-input::placeholder { color: var(--text-muted); }

    .au-search-input:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px var(--accent-glow);
    }

    .au-search-submit {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: var(--accent);
        cursor: pointer;
        padding: 2px 4px;
        display: flex;
        align-items: center;
    }

    .au-search-submit svg {
        width: 15px;
        height: 15px;
    }

    .au-filter-select {
        padding: 9px 34px 9px 14px;
        font-family: 'DM Sans', sans-serif;
        font-size: 13.5px;
        color: var(--text-primary);
        background: var(--surface);
        border: 1.5px solid var(--border);
        border-radius: var(--radius);
        outline: none;
        cursor: pointer;
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%236b6b7a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 10px center;
        transition: border-color var(--transition), box-shadow var(--transition);
    }

    .au-filter-select:focus {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px var(--accent-glow);
    }

    .au-faculty-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin: 0 0 16px;
        animation: auFadeUp 0.35s ease both;
    }

    .au-faculty-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 14px;
        border-radius: 999px;
        border: 1.5px solid var(--border);
        background: var(--surface);
        color: var(--text-secondary);
        text-decoration: none;
        font-size: 12.5px;
        font-weight: 600;
        transition: all var(--transition);
    }

    .au-faculty-tab:hover {
        border-color: var(--accent);
        color: var(--accent);
    }

    .au-faculty-tab.active {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }

    .au-faculty-count {
        min-width: 22px;
        height: 22px;
        padding: 0 6px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        font-weight: 700;
        background: rgba(0,0,0,0.06);
    }

    .au-faculty-tab.active .au-faculty-count {
        background: rgba(255,255,255,0.2);
    }

    .au-login-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }

    .au-login-pill.today {
        background: var(--success-bg);
        color: var(--success);
        border: 1px solid var(--success-border);
    }

    .au-login-pill.miss {
        background: var(--danger-bg);
        color: var(--danger);
        border: 1px solid var(--danger-border);
    }

    /* ── Table ───────────────────────────────────── */
    .au-table-wrap { overflow-x: auto; }

    .au-table {
        width: 100%;
        border-collapse: collapse;
    }

    .au-table thead tr {
        background: var(--surface-alt);
        border-bottom: 1px solid var(--border);
    }

    .au-table th {
        padding: 11px 16px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: var(--text-muted);
        text-align: left;
        white-space: nowrap;
    }

    .au-table th.center { text-align: center; }

    .au-table th a {
        color: inherit;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        transition: color var(--transition);
    }

    .au-table th a:hover { color: var(--accent); }

    .au-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background var(--transition);
        animation: auRowIn 0.3s ease both;
    }

    .au-table tbody tr:last-child { border-bottom: none; }
    .au-table tbody tr:hover { background: var(--surface-alt); }

    /* row stagger */
    .au-table tbody tr:nth-child(1)  { animation-delay: 0.06s; }
    .au-table tbody tr:nth-child(2)  { animation-delay: 0.10s; }
    .au-table tbody tr:nth-child(3)  { animation-delay: 0.14s; }
    .au-table tbody tr:nth-child(4)  { animation-delay: 0.18s; }
    .au-table tbody tr:nth-child(5)  { animation-delay: 0.22s; }
    .au-table tbody tr:nth-child(6)  { animation-delay: 0.26s; }
    .au-table tbody tr:nth-child(7)  { animation-delay: 0.30s; }
    .au-table tbody tr:nth-child(8)  { animation-delay: 0.34s; }

    .au-table td {
        padding: 12px 16px;
        font-size: 13.5px;
        color: var(--text-primary);
        vertical-align: middle;
    }

    .au-table td.center { text-align: center; }

    /* ── ID chip ─────────────────────────────────── */
    .au-id-chip {
        display: inline-block;
        padding: 3px 8px;
        background: var(--surface-alt);
        border: 1px solid var(--border);
        border-radius: 6px;
        font-size: 11.5px;
        font-weight: 600;
        color: var(--text-muted);
        font-family: monospace;
    }

    /* ── User Cell ───────────────────────────────── */
    .au-user-cell {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .au-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        border: 2px solid var(--border);
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Playfair Display', serif;
        font-size: 15px;
        font-weight: 600;
        color: #fff;
        overflow: hidden;
    }

    .au-avatar img { width: 100%; height: 100%; object-fit: cover; }

    /* avatar color by initial */
    .au-avatar[data-i="A"],.au-avatar[data-i="B"],.au-avatar[data-i="C"] { background:#2c3e50; }
    .au-avatar[data-i="D"],.au-avatar[data-i="E"],.au-avatar[data-i="F"] { background:#1a6b8a; }
    .au-avatar[data-i="G"],.au-avatar[data-i="H"],.au-avatar[data-i="I"] { background:#2d7a4f; }
    .au-avatar[data-i="J"],.au-avatar[data-i="K"],.au-avatar[data-i="L"] { background:#7a3d2d; }
    .au-avatar[data-i="M"],.au-avatar[data-i="N"],.au-avatar[data-i="O"] { background:#6d3fa0; }
    .au-avatar[data-i="P"],.au-avatar[data-i="Q"],.au-avatar[data-i="R"] { background:#b8620a; }
    .au-avatar[data-i="S"],.au-avatar[data-i="T"],.au-avatar[data-i="U"] { background:#1a5c8a; }
    .au-avatar[data-i="V"],.au-avatar[data-i="W"],.au-avatar[data-i="X"],
    .au-avatar[data-i="Y"],.au-avatar[data-i="Z"]                        { background:#4a2d7a; }

    .au-user-meta { display: flex; flex-direction: column; gap: 2px; }

    .au-user-name {
        font-weight: 600;
        font-size: 13.5px;
        color: var(--text-primary);
    }

    .au-user-sub {
        font-size: 11.5px;
        color: var(--text-muted);
    }

    /* ── Email ───────────────────────────────────── */
    .au-email-wrap { display: flex; flex-direction: column; gap: 2px; }
    .au-email { font-size: 13px; color: var(--info); }

    .au-verified {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        font-size: 11px;
        font-weight: 600;
    }

    .au-verified svg { width: 11px; height: 11px; }
    .au-verified.yes { color: var(--success); }
    .au-verified.no  { color: var(--danger); }

    /* ── Role + Status Cell ──────────────────────── */
    .au-role-cell { display: flex; flex-direction: column; align-items: center; gap: 4px; }

    .au-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.03em;
        white-space: nowrap;
    }

    .au-badge.super-admin { background: var(--purple-bg); color: var(--purple);  border: 1px solid var(--purple-border); }
    .au-badge.instructor  { background: var(--info-bg);   color: var(--info);    border: 1px solid var(--info-border); }
    .au-badge.secretary   { background: #E1F5EE; color: #0F6E56; border: 1px solid #9FE1CB; }
    .au-badge.student     { background: var(--success-bg);color: var(--success); border: 1px solid var(--success-border); }
    .au-badge.guest       { background: var(--surface-alt);color:var(--text-muted);border:1px solid var(--border); }
    .au-badge.default     { background: var(--accent-glow);color:var(--accent);  border:1px solid rgba(44,62,80,0.15); }

    .au-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
        flex-shrink: 0;
    }

    .au-status-active  { color: var(--success); font-size: 11px; font-weight: 600; }
    .au-status-active .au-status-dot { animation: auPulse 2s ease-in-out infinite; }
    .au-status-inactive{ color: var(--danger);  font-size: 11px; font-weight: 600; }

    /* ── Date Cell ───────────────────────────────── */
    .au-date-cell { display: flex; flex-direction: column; align-items: center; gap: 2px; text-align: center; }
    .au-date-main { font-size: 13px; font-weight: 500; color: var(--text-primary); }
    .au-date-sub  { font-size: 11.5px; color: var(--text-muted); }

    /* ── Action Icons ────────────────────────────── */
    .au-actions {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
    }

    .au-action {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        cursor: pointer;
        border: 1.5px solid;
        transition: all var(--transition);
        background: none;
        position: relative;
    }

    .au-action svg {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
    }

    /* tooltips */
    .au-action::after {
        content: attr(data-tip);
        position: absolute;
        bottom: calc(100% + 6px);
        left: 50%;
        transform: translateX(-50%);
        padding: 4px 8px;
        background: var(--accent);
        color: #fff;
        font-size: 11px;
        font-family: 'DM Sans', sans-serif;
        font-weight: 500;
        border-radius: 6px;
        white-space: nowrap;
        opacity: 0;
        pointer-events: none;
        transition: opacity var(--transition);
    }

    .au-action:hover::after { opacity: 1; }

    .au-action.view   { color: var(--info);    border-color: var(--info-border);    background: var(--info-bg); }
    .au-action.view:hover   { background: #d2eaf4; box-shadow: 0 2px 8px rgba(26,107,138,0.2); transform: translateY(-1px); }

    .au-action.edit   { color: var(--accent);  border-color: rgba(44,62,80,0.2);    background: var(--accent-glow); }
    .au-action.edit:hover   { background: rgba(44,62,80,0.14); box-shadow: 0 2px 8px rgba(44,62,80,0.15); transform: translateY(-1px); }

    .au-action.role   { color: var(--purple);  border-color: var(--purple-border);  background: var(--purple-bg); }
    .au-action.role:hover   { background: #e5d8f5; box-shadow: 0 2px 8px rgba(109,63,160,0.2); transform: translateY(-1px); }

    .au-action.del    { color: var(--danger);  border-color: var(--danger-border);  background: var(--danger-bg); }
    .au-action.del:hover    { background: #f9d5d3; box-shadow: 0 2px 8px rgba(192,57,43,0.2); transform: translateY(-1px); }

    .au-action.disabled {
        color: var(--text-muted);
        border-color: var(--border);
        background: var(--surface-alt);
        cursor: not-allowed;
        opacity: 0.5;
    }

    .au-action.disabled:hover { transform: none; box-shadow: none; }
    .au-action.disabled::after { display: none; }

    /* ── Empty State ─────────────────────────────── */
    .au-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 64px 24px;
        gap: 10px;
        text-align: center;
    }

    .au-empty-icon {
        width: 56px;
        height: 56px;
        opacity: 0.3;
        margin-bottom: 6px;
        color: var(--text-secondary);
    }

    .au-empty-icon svg { width: 100%; height: 100%; }

    .au-empty-title {
        font-family: 'Playfair Display', serif;
        font-size: 18px;
        color: var(--text-secondary);
    }

    .au-empty-sub {
        font-size: 13.5px;
        color: var(--text-muted);
        max-width: 320px;
        line-height: 1.6;
    }

    /* ── Pagination ──────────────────────────────── */
    .au-pagination-wrap {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 22px;
        border-top: 1px solid var(--border);
        background: var(--surface-alt);
        flex-wrap: wrap;
        gap: 10px;
    }

    .au-pagination-info {
        font-size: 12.5px;
        color: var(--text-muted);
    }

    .au-pagination-info strong { color: var(--text-primary); font-weight: 600; }

    .au-pages {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .au-page {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 32px;
        height: 32px;
        padding: 0 8px;
        border: 1.5px solid var(--border);
        border-radius: var(--radius);
        font-family: 'DM Sans', sans-serif;
        font-size: 13px;
        font-weight: 500;
        color: var(--text-secondary);
        background: var(--surface);
        text-decoration: none;
        cursor: pointer;
        transition: all var(--transition);
    }

    .au-page svg { width: 14px; height: 14px; }
    .au-page:hover { border-color: var(--accent); color: var(--accent); }

    .au-page.active {
        background: var(--accent);
        border-color: var(--accent);
        color: #fff;
    }

    .au-page.disabled {
        opacity: 0.4;
        cursor: not-allowed;
        pointer-events: none;
    }

    /* ── Animations ──────────────────────────────── */
    @keyframes auFadeDown {
        from { opacity: 0; transform: translateY(-10px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    @keyframes auFadeUp {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    @keyframes auRowIn {
        from { opacity: 0; transform: translateX(-6px); }
        to   { opacity: 1; transform: translateX(0); }
    }

    @keyframes auPulse {
        0%, 100% { opacity: 1; }
        50%       { opacity: 0.3; }
    }

    /* ── Responsive ──────────────────────────────── */
    @media (max-width: 900px) {
        .au-stats { grid-template-columns: repeat(2, 1fr); }
    }

    @media (max-width: 640px) {
        .au-header      { flex-direction: column; align-items: flex-start; }
        .au-stats       { grid-template-columns: repeat(2, 1fr); }
        .au-table th:nth-child(1),
        .au-table td:nth-child(1) { display: none; }
        .au-table th:nth-child(6),
        .au-table td:nth-child(6) { display: none; }
    }
</style>

{{-- ── SVG Icon Helpers (inline, reusable) ─────── --}}
{{-- These are referenced inline throughout the template --}}

<div class="au-wrapper">

    {{-- ── Header ─────────────────────────────────── --}}
    <div class="au-header">
        <div class="au-header-left">
            <span class="au-header-eyebrow">User Management</span>
            <h1 class="au-header-title">
                @if($activeFaculty && isset($facultyGroups[$activeFaculty]))
                    {{ $facultyGroups[$activeFaculty]['label'] }}
                @else
                    Faculty Users
                @endif
            </h1>
        </div>
        <div class="au-header-actions">
            <a href="{{ route('superadmin.users.archive') }}" class="au-btn" style="background:var(--surface);border:1.5px solid var(--border);color:var(--text-secondary);">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="4" width="20" height="5" rx="1"/>
                    <path d="M4 9v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9"/>
                    <path d="M10 13h4"/>
                </svg>
                Archive
            </a>
            <a href="{{ route('superadmin.add-user') }}" class="au-btn au-btn-primary">
                {{-- Plus icon --}}
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                </svg>
                Add User
            </a>
            <a href="{{ route('superadmin.pending-users') }}" class="au-btn au-btn-warning">
                {{-- Clock icon --}}
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>
                </svg>
                Pending
                <span class="au-btn-badge">{{ \App\Models\User::notArchived()->where('role', 'guest')->count() }}</span>
            </a>
        </div>
    </div>

    {{-- ── Alerts ───────────────────────────────────── --}}
    @if(session('success') && ! session('created_user'))
        <div class="au-alert success">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
            </svg>
            <span>{{ session('success') }}</span>
            <button class="au-alert-close" onclick="this.parentElement.remove()">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
    @endif

    @if(session('error'))
        <div class="au-alert error">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <span>{{ session('error') }}</span>
            <button class="au-alert-close" onclick="this.parentElement.remove()">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>
    @endif

    @if(session('created_user'))
        @php $created = session('created_user'); @endphp
        <div class="au-modal is-open" id="auCreatedUserModal" role="dialog" aria-modal="true" aria-labelledby="auCreatedUserTitle">
            <div class="au-modal-panel" role="document">
                <div class="au-modal-head">
                    <div>
                        <div class="au-modal-icon" aria-hidden="true">
                            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                        </div>
                        <h2 id="auCreatedUserTitle">User created</h2>
                        <p>Account is ready. Save these login details before closing.</p>
                    </div>
                    <button type="button" class="au-modal-close" id="auCreatedUserClose" aria-label="Close">&times;</button>
                </div>
                <div class="au-modal-body">
                    <div class="au-modal-rows">
                        <div class="au-modal-row">
                            <label>Name</label>
                            <div class="au-modal-row-value">{{ $created['name'] ?? '—' }}</div>
                        </div>
                        <div class="au-modal-row">
                            <label>Email</label>
                            <div class="au-modal-row-value">
                                <span>{{ $created['email'] ?? '—' }}</span>
                                @if(! empty($created['email']))
                                    <button type="button" class="au-modal-copy" data-copy="{{ $created['email'] }}">Copy</button>
                                @endif
                            </div>
                        </div>
                        <div class="au-modal-row">
                            <label>Role</label>
                            <div class="au-modal-row-value">{{ $created['role'] ?? '—' }}</div>
                        </div>
                        <div class="au-modal-row">
                            <label>Password</label>
                            <div class="au-modal-row-value">
                                <code id="auCreatedPassword">{{ $created['password'] ?? '—' }}</code>
                                @if(! empty($created['password']))
                                    <button type="button" class="au-modal-copy" data-copy="{{ $created['password'] }}">Copy</button>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if(! empty($created['email_verified']))
                        <div class="au-modal-note ok">Email marked as verified.</div>
                    @endif

                    @if(! empty($created['email_sent']))
                        <div class="au-modal-note ok">Password was sent to {{ $created['email'] }}.</div>
                    @else
                        <div class="au-modal-note warn">Password email failed to send. Copy the password above and share it with the user, then check mail settings.</div>
                    @endif

                    @if(! empty($created['enroll_note']))
                        <div class="au-modal-note ok">{{ $created['enroll_note'] }}</div>
                    @endif
                </div>
                <div class="au-modal-foot">
                    <button type="button" class="au-btn au-btn-primary" id="auCreatedUserDone">Done</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ── Stats Row ────────────────────────────────── --}}
    <div class="au-stats">
        <div class="au-stat-card">
            <div class="au-stat-icon blue">
                {{-- Users icon --}}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </div>
            <div class="au-stat-info">
                <span class="au-stat-value blue">{{ \App\Models\User::count() }}</span>
                <span class="au-stat-label">Total Users</span>
            </div>
        </div>
        <div class="au-stat-card">
            <div class="au-stat-icon green">
                {{-- Graduation cap icon --}}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                    <path d="M6 12v5c3 3 9 3 12 0v-5"/>
                </svg>
            </div>
            <div class="au-stat-info">
                <span class="au-stat-value green">{{ \App\Models\User::where('role', 'cbma_student')->count() }}</span>
                <span class="au-stat-label">Students</span>
            </div>
        </div>
        <div class="au-stat-card">
            <div class="au-stat-icon purple">
                {{-- Book open / instructor icon --}}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
                    <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
                </svg>
            </div>
            <div class="au-stat-info">
                <span class="au-stat-value purple">{{ \App\Models\User::where('role', 'instructor_admin')->count() }}</span>
                <span class="au-stat-label">Instructors</span>
            </div>
        </div>
        <div class="au-stat-card">
            <div class="au-stat-icon red">
                {{-- Shield icon --}}
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
            </div>
            <div class="au-stat-info">
                <span class="au-stat-value red">{{ \App\Models\User::where('role', 'super_admin')->count() }}</span>
                <span class="au-stat-label">Super Admins</span>
            </div>
        </div>
    </div>

    {{-- ── Faculty tabs ─────────────────────────────── --}}
    <div class="au-faculty-tabs">
        <a href="{{ $facultyTabBase }}"
           class="au-faculty-tab {{ ! $activeFaculty ? 'active' : '' }}">
            All faculty
            <span class="au-faculty-count">{{ array_sum($facultyCounts) }}</span>
        </a>
        @foreach($facultyGroups as $key => $group)
            <a href="{{ $facultyTabBase }}?faculty={{ $key }}"
               class="au-faculty-tab {{ $activeFaculty === $key ? 'active' : '' }}">
                {{ $group['label'] }}
                <span class="au-faculty-count">{{ $facultyCounts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- ── Main Card ────────────────────────────────── --}}
    <div class="au-card">

        {{-- Toolbar --}}
        <div class="au-toolbar">
            <form action="{{ route('superadmin.users.search') }}" method="GET" class="au-search-wrap">
                @if($activeFaculty)
                    <input type="hidden" name="faculty" value="{{ $activeFaculty }}">
                @endif
                <span class="au-search-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </span>
                <input class="au-search-input" type="text" name="search"
                       value="{{ request('search') }}"
                       placeholder="Search by name, email, or role…">
                <button class="au-search-submit" type="submit">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
                    </svg>
                </button>
            </form>

            @unless($facultyOnlyViewer)
                <form action="{{ route('superadmin.users.filter') }}" method="GET">
                    @if($activeFaculty)
                        <input type="hidden" name="faculty" value="{{ $activeFaculty }}">
                    @endif
                    <select class="au-filter-select" name="role" onchange="this.form.submit()">
                        <option value="">All Roles</option>
                        @foreach(\App\Models\User::ROLES as $role)
                            <option value="{{ $role }}" {{ request('role') == $role ? 'selected' : '' }}>
                                {{ \App\Models\User::formatRoleLabel($role) }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endunless

            @if(request('search') || request('role') || request('faculty'))
                <a href="{{ $facultyTabBase }}" class="au-btn" style="background:var(--surface);border:1.5px solid var(--border);color:var(--text-secondary);font-size:12.5px;padding:8px 14px;gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Clear
                </a>
            @endif
        </div>

        {{-- Table --}}
        <div class="au-table-wrap">
            @if($users->isNotEmpty())
                <table class="au-table">
                    <thead>
                        <tr>
                            <th>
                                <a href="?sort=id&direction={{ request('direction') == 'asc' ? 'desc' : 'asc' }}">
                                    ID
                                    @if(request('sort') == 'id')
                                        @if(request('direction') == 'asc')
                                            <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                                        @endif
                                    @endif
                                </a>
                            </th>
                            <th>User</th>
                            <th>Email</th>
                            <th class="center">Role</th>
                            <th class="center">Logged today</th>
                            <th class="center">Login history</th>
                            <th class="center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            @php $initial = strtoupper(substr($user->name, 0, 1)); @endphp
                            <tr>
                                {{-- ID --}}
                                <td><span class="au-id-chip">#{{ $user->id }}</span></td>

                                {{-- User --}}
                                <td>
                                    <div class="au-user-cell">
                                        <div class="au-avatar" data-i="{{ $initial }}">
                                            @if($user->profile_image && file_exists(public_path('storage/' . $user->profile_image)))
                                                <img src="{{ asset('storage/' . $user->profile_image) }}" alt="{{ $user->name }}">
                                            @else
                                                {{ $initial }}
                                            @endif
                                        </div>
                                        <div class="au-user-meta">
                                            <span class="au-user-name">{{ $user->name }}</span>
                                        </div>
                                    </div>
                                </td>

                                {{-- Email --}}
                                <td>
                                    <div class="au-email-wrap">
                                        <span class="au-email">{{ $user->email }}</span>
                                        @if($user->email_verified_at)
                                            <span class="au-verified yes">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <polyline points="20 6 9 17 4 12"/>
                                                </svg>
                                                Verified
                                            </span>
                                        @else
                                            <span class="au-verified no">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                    <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                                                </svg>
                                                Not verified
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Role --}}
                                <td class="center">
                                    <div class="au-role-cell">
                                        @php
                                            $roleClass = match($user->role) {
                                                'super_admin'      => 'super-admin',
                                                'admin'            => 'super-admin',
                                                'dean'             => 'super-admin',
                                                'instructor_admin' => 'instructor',
                                                'secretary'        => 'secretary',
                                                'cbma_student'     => 'student',
                                                'guest'            => 'guest',
                                                default            => 'default',
                                            };
                                        @endphp
                                        <span class="au-badge {{ $roleClass }}">
                                            {{ $user->role_label }}
                                        </span>
                                        <span class="au-status-{{ $user->is_active ? 'active' : 'inactive' }}" style="display:inline-flex;align-items:center;gap:4px;">
                                            <span class="au-status-dot"></span>
                                            {{ $user->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Logged today --}}
                                <td class="center">
                                    @if($user->loggedInToday())
                                        <span class="au-login-pill today">Yes</span>
                                    @else
                                        <span class="au-login-pill miss">No</span>
                                    @endif
                                </td>

                                {{-- Login history --}}
                                <td class="center">
                                    <div class="au-date-cell">
                                        @if($user->last_login_at)
                                            <span class="au-date-main">{{ $user->last_login_at->format('M d, Y') }}</span>
                                            <span class="au-date-sub">{{ $user->last_login_at->format('h:i A') }} · {{ $user->last_login_at->diffForHumans() }}</span>
                                        @else
                                            <span class="au-date-main">Never</span>
                                            <span class="au-date-sub">No login yet</span>
                                        @endif
                                    </div>
                                </td>

                                {{-- Actions --}}
                                <td class="center">
                                    <div class="au-actions">
                                        {{-- View --}}
                                        <a href="{{ route('superadmin.user.profile', $user) }}"
                                           class="au-action view" data-tip="View">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>

                                        {{-- Edit --}}
                                        <a href="{{ route('superadmin.user.profile.edit', $user) }}"
                                           class="au-action edit" data-tip="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                            </svg>
                                        </a>

                                        {{-- Change Role --}}
                                        <a href="{{ route('superadmin.assign-role.form', $user) }}"
                                           class="au-action role" data-tip="Change Role">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <circle cx="12" cy="8" r="4"/>
                                                <path d="M6 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2"/>
                                                <line x1="19" y1="8" x2="23" y2="8"/>
                                                <line x1="21" y1="6" x2="21" y2="10"/>
                                            </svg>
                                        </a>

                                        {{-- Archive (inactive users only) --}}
                                        @php
                                            $canArchive = ($user->is_active === false) || (($user->status ?? 'active') === 'inactive');
                                        @endphp
                                        @if($user->id !== auth()->id())
                                            @if($canArchive)
                                                <form action="{{ route('superadmin.user.destroy', $user) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Archive {{ addslashes($user->name) }}? They will move to Archive and can be restored.')"
                                                      style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="au-action del" data-tip="Archive">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                             stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <rect x="2" y="4" width="20" height="5" rx="1"/>
                                                            <path d="M4 9v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9"/>
                                                            <path d="M10 13h4"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="au-action disabled" title="Deactivate user before archiving">
                                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                        <rect x="2" y="4" width="20" height="5" rx="1"/>
                                                        <path d="M4 9v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9"/>
                                                        <path d="M10 13h4"/>
                                                    </svg>
                                                </span>
                                            @endif
                                        @else
                                            <span class="au-action disabled" title="Can't archive yourself">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <rect x="2" y="4" width="20" height="5" rx="1"/>
                                                    <path d="M4 9v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9"/>
                                                    <path d="M10 13h4"/>
                                                </svg>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            @else
                <div class="au-empty">
                    <div class="au-empty-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                    </div>
                    <h3 class="au-empty-title">No users found</h3>
                    <p class="au-empty-sub">
                        @if(request('search') || request('role'))
                            Try adjusting your search or filter criteria.
                        @else
                            No users have been registered yet.
                        @endif
                    </p>
                    @if(request('search') || request('role'))
                        <a href="{{ route('superadmin.all-users') }}" class="au-btn au-btn-primary" style="margin-top:12px;">
                            Clear Filters
                        </a>
                    @endif
                </div>
            @endif
        </div>

        {{-- Pagination --}}
        @if($users->hasPages())
            <div class="au-pagination-wrap">
                <span class="au-pagination-info">
                    Showing <strong>{{ $users->firstItem() }}</strong>–<strong>{{ $users->lastItem() }}</strong>
                    of <strong>{{ $users->total() }}</strong> users
                </span>
                <div class="au-pages">
                    {{-- Prev --}}
                    @if($users->onFirstPage())
                        <span class="au-page disabled">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="15 18 9 12 15 6"/>
                            </svg>
                        </span>
                    @else
                        <a href="{{ $users->previousPageUrl() }}" class="au-page">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="15 18 9 12 15 6"/>
                            </svg>
                        </a>
                    @endif

                    {{-- Page numbers --}}
                    @foreach($users->links()->elements as $element)
                        @if(is_string($element))
                            <span class="au-page disabled">…</span>
                        @endif
                        @if(is_array($element))
                            @foreach($element as $page => $url)
                                @if($page == $users->currentPage())
                                    <span class="au-page active">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" class="au-page">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next --}}
                    @if($users->hasMorePages())
                        <a href="{{ $users->nextPageUrl() }}" class="au-page">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 18 15 12 9 6"/>
                            </svg>
                        </a>
                    @else
                        <span class="au-page disabled">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 18 15 12 9 6"/>
                            </svg>
                        </span>
                    @endif
                </div>
            </div>
        @endif

    </div>{{-- end au-card --}}
</div>{{-- end au-wrapper --}}

<script>
function confirmDelete(name) {
    return confirm(`Delete "${name}"?\n\nThis action cannot be undone.`);
}

(function () {
    const modal = document.getElementById('auCreatedUserModal');
    if (!modal) return;

    function closeModal() {
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.body.style.overflow = 'hidden';
    document.getElementById('auCreatedUserClose')?.addEventListener('click', closeModal);
    document.getElementById('auCreatedUserDone')?.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
    });

    modal.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
            const value = btn.getAttribute('data-copy') || '';
            try {
                await navigator.clipboard.writeText(value);
                const previous = btn.textContent;
                btn.textContent = 'Copied';
                setTimeout(function () { btn.textContent = previous; }, 1200);
            } catch (err) {
                btn.textContent = 'Failed';
                setTimeout(function () { btn.textContent = 'Copy'; }, 1200);
            }
        });
    });
})();
</script>
