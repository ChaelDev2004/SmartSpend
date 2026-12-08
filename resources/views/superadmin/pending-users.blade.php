<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&amp;family=Playfair+Display:wght@600&amp;display=swap">
<style>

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
        --warning:       #b8620a;
        --warning-bg:    #fdf3e7;
        --warning-border:#f0c88a;
        --success:       #2d7a4f;
        --success-bg:    #eaf4ef;
        --info:          #1a6b8a;
        --info-bg:       #e8f4f8;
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
    .pu-wrapper {
        max-width: 1000px;
        margin: 0 auto;
        padding: 36px 24px 60px;
    }

    /* ── Header ──────────────────────────────────── */
    .pu-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-end;
        margin-bottom: 28px;
        animation: puFadeDown 0.4s ease both;
    }

    .pu-header-left {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .pu-header-eyebrow {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: var(--text-muted);
    }

    .pu-header-title {
        font-family: 'Playfair Display', serif;
        font-size: 26px;
        color: var(--text-primary);
        line-height: 1.2;
    }

    .pu-header-count {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 13px;
        background: var(--warning-bg);
        border: 1px solid var(--warning-border);
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        color: var(--warning);
    }

    .pu-header-count-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: var(--warning);
        animation: puPulse 2s ease-in-out infinite;
    }

    /* ── Alert ───────────────────────────────────── */
    .pu-alert {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 13px 18px;
        background: var(--success-bg);
        border: 1px solid #9dcdb5;
        border-radius: var(--radius);
        color: var(--success);
        font-size: 14px;
        font-weight: 500;
        margin-bottom: 20px;
        animation: puFadeDown 0.35s ease both;
    }

    .pu-alert-icon {
        font-size: 18px;
        flex-shrink: 0;
    }

    /* ── Card ────────────────────────────────────── */
    .pu-card {
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow);
        overflow: hidden;
        animation: puFadeUp 0.45s ease 0.05s both;
    }

    .pu-card-header {
        padding: 16px 22px;
        background: var(--surface-alt);
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .pu-card-header-left {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .pu-card-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--warning);
        flex-shrink: 0;
    }

    .pu-card-title {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.10em;
        text-transform: uppercase;
        color: var(--text-primary);
    }

    .pu-card-subtitle {
        font-size: 12px;
        color: var(--text-muted);
    }

    /* ── Table ───────────────────────────────────── */
    .pu-table {
        width: 100%;
        border-collapse: collapse;
    }

    .pu-table thead tr {
        background: var(--surface-alt);
    }

    .pu-table th {
        padding: 11px 22px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: var(--text-muted);
        text-align: left;
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }

    .pu-table th:last-child { text-align: right; }

    .pu-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background var(--transition);
        animation: puRowIn 0.35s ease both;
    }

    .pu-table tbody tr:last-child { border-bottom: none; }
    .pu-table tbody tr:hover { background: #faf9f6; }

    /* stagger row animations */
    .pu-table tbody tr:nth-child(1)  { animation-delay: 0.08s; }
    .pu-table tbody tr:nth-child(2)  { animation-delay: 0.12s; }
    .pu-table tbody tr:nth-child(3)  { animation-delay: 0.16s; }
    .pu-table tbody tr:nth-child(4)  { animation-delay: 0.20s; }
    .pu-table tbody tr:nth-child(5)  { animation-delay: 0.24s; }
    .pu-table tbody tr:nth-child(6)  { animation-delay: 0.28s; }
    .pu-table tbody tr:nth-child(7)  { animation-delay: 0.32s; }
    .pu-table tbody tr:nth-child(8)  { animation-delay: 0.36s; }

    .pu-table td {
        padding: 14px 22px;
        font-size: 14px;
        color: var(--text-primary);
        vertical-align: middle;
    }

    .pu-table td:last-child { text-align: right; }

    /* ── User Cell ───────────────────────────────── */
    .pu-user-cell {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .pu-avatar {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: var(--accent);
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Playfair Display', serif;
        font-size: 15px;
        font-weight: 600;
        color: #fff;
        flex-shrink: 0;
        border: 2px solid var(--border);
    }

    /* subtle avatar color variety by initial letter */
    .pu-avatar[data-initial="A"], .pu-avatar[data-initial="B"],
    .pu-avatar[data-initial="C"] { background: #2c3e50; }
    .pu-avatar[data-initial="D"], .pu-avatar[data-initial="E"],
    .pu-avatar[data-initial="F"] { background: #1a6b8a; }
    .pu-avatar[data-initial="G"], .pu-avatar[data-initial="H"],
    .pu-avatar[data-initial="I"] { background: #2d7a4f; }
    .pu-avatar[data-initial="J"], .pu-avatar[data-initial="K"],
    .pu-avatar[data-initial="L"] { background: #7a3d2d; }
    .pu-avatar[data-initial="M"], .pu-avatar[data-initial="N"],
    .pu-avatar[data-initial="O"] { background: #5a2d82; }
    .pu-avatar[data-initial="P"], .pu-avatar[data-initial="Q"],
    .pu-avatar[data-initial="R"] { background: #b8620a; }
    .pu-avatar[data-initial="S"], .pu-avatar[data-initial="T"],
    .pu-avatar[data-initial="U"] { background: #1a5c8a; }
    .pu-avatar[data-initial="V"], .pu-avatar[data-initial="W"],
    .pu-avatar[data-initial="X"], .pu-avatar[data-initial="Y"],
    .pu-avatar[data-initial="Z"] { background: #4a2d7a; }

    .pu-user-info {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .pu-user-name {
        font-weight: 600;
        font-size: 14px;
        color: var(--text-primary);
    }

    .pu-user-joined {
        font-size: 11.5px;
        color: var(--text-muted);
    }

    /* ── Email Cell ──────────────────────────────── */
    .pu-email {
        color: var(--info);
        font-size: 13.5px;
    }

    /* ── Pending Badge ───────────────────────────── */
    .pu-pending-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        background: var(--warning-bg);
        border: 1px solid var(--warning-border);
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        color: var(--warning);
        letter-spacing: 0.03em;
    }

    /* ── Assign Role Button ──────────────────────── */
    .pu-assign-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 16px;
        background: var(--accent);
        color: #fff;
        border: 1.5px solid var(--accent);
        border-radius: var(--radius);
        font-family: 'DM Sans', sans-serif;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        transition: all var(--transition);
        white-space: nowrap;
    }

    .pu-assign-btn:hover {
        background: var(--accent-light);
        border-color: var(--accent-light);
        box-shadow: 0 4px 14px rgba(44,62,80,0.22);
        transform: translateY(-1px);
    }

    /* ── Empty State ─────────────────────────────── */
    .pu-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 60px 24px;
        gap: 12px;
        text-align: center;
    }

    .pu-empty-icon {
        font-size: 40px;
        opacity: 0.35;
        margin-bottom: 4px;
    }

    .pu-empty-title {
        font-family: 'Playfair Display', serif;
        font-size: 18px;
        color: var(--text-secondary);
    }

    .pu-empty-sub {
        font-size: 13.5px;
        color: var(--text-muted);
        max-width: 300px;
        line-height: 1.6;
    }

    /* ── Pagination area ─────────────────────────── */
    .pu-pagination {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        padding: 14px 22px;
        border-top: 1px solid var(--border);
        background: var(--surface-alt);
        gap: 6px;
    }

    .pu-pagination-info {
        font-size: 12px;
        color: var(--text-muted);
        margin-right: auto;
    }

    /* ── Animations ──────────────────────────────── */
    @keyframes puFadeDown {
        from { opacity: 0; transform: translateY(-10px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    @keyframes puFadeUp {
        from { opacity: 0; transform: translateY(10px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    @keyframes puRowIn {
        from { opacity: 0; transform: translateX(-6px); }
        to   { opacity: 1; transform: translateX(0); }
    }

    @keyframes puPulse {
        0%, 100% { opacity: 1; }
        50%       { opacity: 0.3; }
    }

    /* ── Responsive ──────────────────────────────── */
    @media (max-width: 640px) {
        .pu-header        { flex-direction: column; align-items: flex-start; gap: 10px; }
        .pu-table th:nth-child(2),
        .pu-table td:nth-child(2) { display: none; }
        .pu-table td      { padding: 12px 14px; }
        .pu-table th      { padding: 10px 14px; }
    }
</style>

<x-layouts.app>

@php $count = $users->count(); @endphp

<div class="pu-wrapper">

    {{-- ── Header ─────────────────────────────────── --}}
    <div class="pu-header">
        <div class="pu-header-left">
            <span class="pu-header-eyebrow">User Management</span>
            <h1 class="pu-header-title">Pending Users</h1>
        </div>
        @if($count > 0)
            <span class="pu-header-count">
                <span class="pu-header-count-dot"></span>
                {{ $count }} awaiting role assignment
            </span>
        @endif
    </div>

    {{-- ── Success Alert ───────────────────────────── --}}
    @if(session('success'))
        <div class="pu-alert">
            <span class="pu-alert-icon">✅</span>
            {{ session('success') }}
        </div>
    @endif

    {{-- ── Table Card ──────────────────────────────── --}}
    <div class="pu-card">
        <div class="pu-card-header">
            <div class="pu-card-header-left">
                <div class="pu-card-dot"></div>
                <span class="pu-card-title">Guest Accounts</span>
            </div>
            <span class="pu-card-subtitle">
                Registered users without an assigned role
            </span>
        </div>

        @if($count > 0)
            <table class="pu-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        @php $initial = strtoupper(substr($user->name, 0, 1)); @endphp
                        <tr>
                            <td>
                                <div class="pu-user-cell">
                                    <div class="pu-avatar" data-initial="{{ $initial }}">
                                        {{ $initial }}
                                    </div>
                                    <div class="pu-user-info">
                                        <span class="pu-user-name">{{ $user->name }}</span>
                                        <span class="pu-user-joined">
                                            Joined {{ $user->created_at->format('M d, Y') }}
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="pu-email">{{ $user->email }}</span>
                            </td>
                            <td>
                                <span class="pu-pending-badge">⏳ Pending</span>
                            </td>
                            <td>
                                <a href="{{ route('superadmin.edit-role', $user->id) }}"
                                   class="pu-assign-btn">
                                    🏷 Assign Role
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Pagination --}}
            @if($users->hasPages())
                <div class="pu-pagination">
                    <span class="pu-pagination-info">
                        Showing {{ $users->firstItem() }}–{{ $users->lastItem() }}
                        of {{ $users->total() }} users
                    </span>
                    {{ $users->links() }}
                </div>
            @endif

        @else
            {{-- Empty State --}}
            <div class="pu-empty">
                <div class="pu-empty-icon">🎉</div>
                <h3 class="pu-empty-title">All caught up!</h3>
                <p class="pu-empty-sub">
                    There are no pending users waiting for role assignment right now.
                </p>
            </div>
        @endif
    </div>

</div>

</x-layouts.app>
