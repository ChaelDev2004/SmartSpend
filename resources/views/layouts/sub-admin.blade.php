<!DOCTYPE html>
<html lang="en" data-theme="light" data-sidebar="expanded" data-width="normal">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'SmartSpend') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logoSmartspend.png') }}" />

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
   <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700;800&family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;1,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">

    <style>
    /* ═══════════════════════════════════════════
       SECTION 1 — DESIGN TOKENS  (light)
    ═══════════════════════════════════════════ */
    :root,
    [data-theme="light"] {
        --brand:       #6366f1;
        --brand-dk:    #4f46e5;
        --brand-lt:    #818cf8;
        --brand-muted: rgba(99,102,241,.10);
        --brand-glow:  rgba(99,102,241,.25);

        /* topbar / sidebar chrome (light keeps dark brand bar) */
        --chrome:      #0f1117;
        --chrome-bdr:  rgba(255,255,255,.07);
        --chrome-txt:  #94a3b8;
        --chrome-btn:  rgba(255,255,255,.06);
        --chrome-bnb:  rgba(255,255,255,.09);
        --chrome-hov:  rgba(255,255,255,.10);
        --chrome-title:#f1f5f9;
        --chrome-shadow: 0 2px 20px rgba(0,0,0,.35);

        /* content */
        --pg:     #f2f4fa;
        --surf:   #ffffff;
        --surf2:  #f8fafc;
        --bdr:    #e4e7ef;
        --bdr2:   #edf0f7;
        --t1:     #12162a;
        --t2:     #4b5675;
        --t3:     #8a93ad;

        --sh-xs: 0 1px 2px rgba(0,0,0,.04);
        --sh-sm: 0 2px 8px rgba(0,0,0,.06);
        --sh-md: 0 4px 18px rgba(0,0,0,.09);
        --sh-lg: 0 12px 36px rgba(0,0,0,.12);
        --sh-xl: 0 24px 60px rgba(0,0,0,.16);

        --c-ok:   #10b981;
        --c-warn: #f59e0b;
        --c-err:  #ef4444;
        --c-info: #3b82f6;

        /* status chips */
        --cp-bg:  #fef9c3; --cp-tx: #854d0e;  --cp-dt: #ca8a04;
        --ca-bg:  #dcfce7; --ca-tx: #166534;  --ca-dt: #16a34a;
        --cr-bg:  #fee2e2; --cr-tx: #991b1b;  --cr-dt: #dc2626;
        --cpb-bg: #dbeafe; --cpb-tx: #1e3a8a; --cpb-dt: #2563eb;
        --cd-bg:  #f3f4f6; --cd-tx: #374151;  --cd-dt: #6b7280;

        /* alerts */
        --al-ok-bg:  #f0fdf4; --al-ok-bdr:  #bbf7d0; --al-ok-tx:  #15803d;
        --al-er-bg:  #fef2f2; --al-er-bdr:  #fecaca; --al-er-tx:  #b91c1c;
        --al-wa-bg:  #fffbeb; --al-wa-bdr:  #fde68a; --al-wa-tx:  #92400e;
        --al-in-bg:  #eff6ff; --al-in-bdr:  #bfdbfe; --al-in-tx:  #1d4ed8;

        /* notifications */
        --nt-unr:  #f0f4ff;
        --nt-uh:   #e8edff;
        --nt-hov:  #f8fafc;
        --nt-head: #fafbfe;

        /* table */
        --tb-head: #f8fafc;
        --tb-row:  #f8fafc;
        --tb-bdr:  #f1f5f9;

        /* title icon */
        --pti-bg:  linear-gradient(135deg,#eef2ff,#e0e7ff);
        --pti-bdr: #c7d2fe;

        /* dropdown */
        --dd-hov:    #f1f5f9;
        --dd-hov-er: #fef2f2;

        /* toast */
        --ts-ok-bg: #f0fdf4; --ts-ok-tx: #15803d;
        --ts-er-bg: #fef2f2; --ts-er-tx: #b91c1c;
        --ts-wa-bg: #fffbeb; --ts-wa-tx: #92400e;

        --r:    12px;
        --rsm:  8px;
        --rlg:  16px;
        --ease: cubic-bezier(.4,0,.2,1);
        --tbh:  60px;
        --sbw:  258px;
        --sbwc: 64px;
    }

    /* ═══════════════════════════════════════════
       SECTION 2 — DARK MODE OVERRIDES
       Sidebar + topbar share the same surface as page content
    ═══════════════════════════════════════════ */
    [data-theme="dark"],
    html.dark-mode {
        --pg:    #0e1120;
        --surf:  #161929;
        --surf2: #1c2038;
        --bdr:   rgba(255,255,255,.08);
        --bdr2:  rgba(255,255,255,.05);
        --t1:    #e8eaf6;
        --t2:    #8b92b8;
        --t3:    #525a7a;

        /* Match content — no black chrome strip */
        --chrome:        #0e1120;
        --chrome-bdr:    rgba(255,255,255,.08);
        --chrome-txt:    #8b92b8;
        --chrome-btn:    rgba(255,255,255,.06);
        --chrome-bnb:    rgba(255,255,255,.08);
        --chrome-hov:    rgba(255,255,255,.07);
        --chrome-title:  #e8eaf6;
        --chrome-shadow: none;

        --sh-xs: 0 1px 2px rgba(0,0,0,.25);
        --sh-sm: 0 2px 8px rgba(0,0,0,.35);
        --sh-md: 0 4px 18px rgba(0,0,0,.45);
        --sh-lg: 0 12px 36px rgba(0,0,0,.55);
        --sh-xl: 0 24px 60px rgba(0,0,0,.65);

        --cp-bg:  rgba(202,138,4,.15);   --cp-tx: #fde68a; --cp-dt: #fbbf24;
        --ca-bg:  rgba(22,163,74,.15);   --ca-tx: #86efac; --ca-dt: #4ade80;
        --cr-bg:  rgba(220,38,38,.15);   --cr-tx: #fca5a5; --cr-dt: #f87171;
        --cpb-bg: rgba(37,99,235,.15);   --cpb-tx: #93c5fd; --cpb-dt: #60a5fa;
        --cd-bg:  rgba(107,114,128,.15); --cd-tx: #d1d5db; --cd-dt: #9ca3af;

        --al-ok-bg: rgba(16,185,129,.12); --al-ok-bdr: rgba(16,185,129,.3); --al-ok-tx: #6ee7b7;
        --al-er-bg: rgba(239,68,68,.12);  --al-er-bdr: rgba(239,68,68,.3);  --al-er-tx: #fca5a5;
        --al-wa-bg: rgba(245,158,11,.12); --al-wa-bdr: rgba(245,158,11,.3); --al-wa-tx: #fcd34d;
        --al-in-bg: rgba(59,130,246,.12); --al-in-bdr: rgba(59,130,246,.3); --al-in-tx: #93c5fd;

        --nt-unr:  rgba(99,102,241,.15);
        --nt-uh:   rgba(99,102,241,.22);
        --nt-hov:  rgba(255,255,255,.04);
        --nt-head: #1c2038;

        --tb-head: #1c2038;
        --tb-row:  rgba(255,255,255,.03);
        --tb-bdr:  rgba(255,255,255,.05);

        --pti-bg:  linear-gradient(135deg,rgba(99,102,241,.2),rgba(99,102,241,.1));
        --pti-bdr: rgba(99,102,241,.35);

        --dd-hov:    rgba(255,255,255,.07);
        --dd-hov-er: rgba(239,68,68,.13);

        --ts-ok-bg: rgba(16,185,129,.15);  --ts-ok-tx: #6ee7b7;
        --ts-er-bg: rgba(239,68,68,.15);   --ts-er-tx: #fca5a5;
        --ts-wa-bg: rgba(245,158,11,.15);  --ts-wa-tx: #fcd34d;
    }

    /* ═══════════════════════════════════════════
       SECTION 3 — BASE
    ═══════════════════════════════════════════ */
    *,*::before,*::after { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body {
        font-family: 'DM Sans', system-ui, sans-serif;
        background: var(--pg);
        color: var(--t1);
        font-size: .9375rem;
        line-height: 1.6;
        margin: 0;
        transition: background .28s var(--ease), color .28s var(--ease);
    }
    h1,h2,h3,h4,h5,h6,.page-title,.brand-name { font-family: 'Sora', sans-serif; }
    code,.mono { font-family: 'JetBrains Mono', monospace; }

    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb { background: var(--bdr); border-radius: 99px; }
    ::-webkit-scrollbar-thumb:hover { background: var(--t3); }

    /* ═══════════════════════════════════════════
       SECTION 4 — TOPBAR
    ═══════════════════════════════════════════ */
    #topbar {
        position: fixed; top: 0; left: 0; right: 0;
        height: var(--tbh);
        background: var(--chrome);
        border-bottom: 1px solid var(--chrome-bdr);
        box-shadow: var(--chrome-shadow);
        display: flex; align-items: center;
        padding: 0 1.25rem 0 0;
        z-index: 1040;
        transition: background .28s var(--ease), border-color .28s var(--ease), box-shadow .28s var(--ease);
    }
    .brand-block img {
        border: 1px solid #fff;
        border-radius: 50%;
     }
    .brand-block {
        width: var(--sbw);
        flex-shrink: 0;
        display: flex; align-items: center; gap: 10px;
        padding: 0 18px; height: 100%;
        border-right: 1px solid var(--chrome-bdr);
        overflow: hidden;
        transition: width .3s var(--ease), padding .3s var(--ease);
    }
    [data-sidebar="collapsed"] .brand-block { width: var(--sbwc); padding: 0 17px; justify-content: center; }
    [data-sidebar="collapsed"] .brand-text  { display: none; }

    .brand-block img  { height: 28px; width: auto; object-fit: contain; flex-shrink: 0; }
    .brand-name       { font-size: .95rem; font-weight: 700; color: var(--chrome-title); letter-spacing: -.3px; white-space: nowrap; }

    .topbar-right {
        flex: 1; display: flex; align-items: center;
        justify-content: space-between;
        padding-left: 1.25rem; padding-right: .25rem;
    }

    .topbar-ctx { display: flex; align-items: center; gap: 7px; font-size: .78rem; color: var(--chrome-txt); }
    .topbar-ctx a { color: var(--chrome-txt); text-decoration: none; }
    .topbar-ctx a:hover { color: var(--chrome-title); }
    .topbar-ctx .sep { color: var(--chrome-bdr); }
    .topbar-ctx .cur { color: var(--chrome-title); opacity: .72; font-weight: 500; }

    .tb-actions { display: flex; align-items: center; gap: 5px; }

    .tb-btn {
        width: 36px; height: 36px;
        border-radius: var(--rsm);
        background: var(--chrome-btn);
        border: 1px solid var(--chrome-bnb);
        color: var(--chrome-txt);
        display: flex; align-items: center; justify-content: center;
        font-size: .88rem; cursor: pointer;
        transition: all .15s var(--ease);
        position: relative; text-decoration: none; flex-shrink: 0;
    }
    .tb-btn:hover   { background: var(--chrome-hov); color: var(--chrome-title); }
    .tb-btn.active  { background: rgba(99,102,241,.25); border-color: rgba(99,102,241,.4); color: var(--brand-lt); }

    .tb-div { width: 1px; height: 22px; background: var(--chrome-bdr); margin: 0 3px; }

    .notif-pip {
        position: absolute; top: -5px; right: -5px;
        min-width: 18px; height: 18px;
        background: var(--c-err); color: #fff;
        border-radius: 99px; font-size: .6rem; font-weight: 800;
        display: flex; align-items: center; justify-content: center;
        padding: 0 4px; border: 2px solid var(--chrome);
    }

    .user-pill {
        display: flex; align-items: center; gap: 8px;
        padding: 4px 10px 4px 4px; border-radius: 99px;
        background: var(--chrome-btn); border: 1px solid var(--chrome-bnb);
        cursor: pointer; transition: background .15s var(--ease);
        color: var(--chrome-title); text-decoration: none;
    }
    .user-pill:hover { background: var(--chrome-hov); color: var(--chrome-title); }

    .u-avatar {
        width: 28px; height: 28px; border-radius: 50%;
        background: var(--brand); color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-family: 'Sora', sans-serif; font-weight: 700; font-size: .72rem;
        overflow: hidden; flex-shrink: 0;
    }
    .u-avatar img { width: 100%; height: 100%; object-fit: cover; }
    .u-name { font-size: .82rem; font-weight: 600; white-space: nowrap; }

    #sbToggle {
        width: 34px; height: 34px;
        background: var(--chrome-btn); border: 1px solid var(--chrome-bnb);
        border-radius: var(--rsm); color: var(--chrome-txt);
        display: none; align-items: center; justify-content: center;
        cursor: pointer; margin-right: 6px; font-size: .88rem; flex-shrink: 0;
    }

    /* icon-swap helpers */
    [data-theme="light"]   .i-moon { display: inline; } [data-theme="light"]   .i-sun  { display: none;   }
    [data-theme="dark"]    .i-moon { display: none;   } [data-theme="dark"]    .i-sun  { display: inline; }
    [data-width="normal"]  .i-exp  { display: inline; } [data-width="normal"]  .i-cmp  { display: none;   }
    [data-width="wide"]    .i-exp  { display: none;   } [data-width="wide"]    .i-cmp  { display: inline; }
    [data-sidebar="expanded"]  .i-left  { display: inline; } [data-sidebar="expanded"]  .i-right { display: none;   }
    [data-sidebar="collapsed"] .i-left  { display: none;   } [data-sidebar="collapsed"] .i-right { display: inline; }

    /* ═══════════════════════════════════════════
       SECTION 5 — SIDEBAR
    ═══════════════════════════════════════════ */
    #sidebar {
        position: fixed; top: var(--tbh); left: 0;
        width: var(--sbw);
        height: calc(100vh - var(--tbh));
        background: var(--chrome);
        border-right: 1px solid var(--chrome-bdr);
        display: flex; flex-direction: column;
        z-index: 1030;
        overflow-y: auto; overflow-x: hidden;
        transition: width .3s var(--ease), transform .3s var(--ease), background .28s var(--ease);
    }

    [data-sidebar="collapsed"] #sidebar  { width: var(--sbwc); }
    [data-sidebar="collapsed"] #main     { margin-left: var(--sbwc); }
    [data-sidebar="collapsed"] .nl,
    [data-sidebar="collapsed"] .nb,
    [data-sidebar="collapsed"] .nst,
    [data-sidebar="collapsed"] .sb-stats { display: none !important; }
    [data-sidebar="collapsed"] .nav-link { justify-content: center; padding: 10px; }
    [data-sidebar="collapsed"] .ni       { margin: 0; }
    [data-sidebar="collapsed"] .nav-sec  { padding: 0; margin: 12px 0 4px; justify-content: center; }
    [data-sidebar="collapsed"] .nav-sec::after { display: none; }

    .nav-sec {
        font-size: .6rem; font-weight: 700; letter-spacing: .12em;
        text-transform: uppercase; color: rgba(255,255,255,.2);
        padding: 0 10px; margin: 18px 0 4px;
        display: flex; align-items: center; gap: 8px;
    }
    .nav-sec::after { content: ''; flex: 1; height: 1px; background: var(--chrome-bdr); }

    #sidebar nav { flex: 1; padding: 10px 8px 6px; }

    .nav-link {
        display: flex; align-items: center; gap: 10px;
        padding: 8px 10px; border-radius: var(--rsm);
        color: var(--chrome-txt); font-size: .855rem; font-weight: 500;
        text-decoration: none;
        transition: background .15s var(--ease), color .15s var(--ease);
        position: relative; margin-bottom: 1px; white-space: nowrap;
    }
    .nav-link:hover { background: var(--chrome-hov); color: var(--chrome-title); }
    .nav-link.active {
        background: linear-gradient(90deg,rgba(99,102,241,.2) 0%,rgba(99,102,241,.07) 100%);
        color: #c7d2fe; font-weight: 600;
    }

    [data-theme="dark"] #topbar,
    [data-theme="dark"] #sidebar,
    html.dark-mode #topbar,
    html.dark-mode #sidebar {
        background: var(--pg);
        border-color: var(--bdr);
    }

    [data-theme="dark"] #main,
    html.dark-mode #main {
        background: var(--pg);
    }

    [data-theme="dark"] .nav-sec,
    html.dark-mode .nav-sec {
        color: var(--t3);
    }

    [data-theme="dark"] .ni,
    html.dark-mode .ni {
        background: rgba(255,255,255,.05);
        color: var(--t3);
    }

    [data-theme="dark"] .sb-stats,
    html.dark-mode .sb-stats {
        background: var(--surf);
        border-color: var(--bdr);
    }

    [data-theme="dark"] .sb-lbl,
    html.dark-mode .sb-lbl {
        color: var(--t3);
    }

    [data-theme="dark"] .sb-val,
    html.dark-mode .sb-val {
        color: var(--t1);
    }

    [data-theme="dark"] .sb-bar,
    html.dark-mode .sb-bar {
        background: rgba(255,255,255,.08);
    }
    .nav-link.active::before {
        content: ''; position: absolute; left: 0; top: 20%; bottom: 20%;
        width: 3px; background: var(--brand-lt); border-radius: 0 3px 3px 0;
    }

    .ni {
        width: 30px; height: 30px; border-radius: 7px;
        background: rgba(255,255,255,.05);
        display: flex; align-items: center; justify-content: center;
        font-size: .8rem; flex-shrink: 0; color: #64748b;
        transition: background .15s;
    }
    .nav-link:hover .ni { background: rgba(255,255,255,.09); color: #94a3b8; }
    .nav-link.active .ni { background: rgba(99,102,241,.25); color: var(--brand-lt); }

    .nb { margin-left: auto; font-size: .62rem; font-weight: 700; padding: 2px 6px; border-radius: 99px; line-height: 1.4; }
    .nb-r { background: rgba(239,68,68,.2);  color: #fca5a5; }
    .nb-y { background: rgba(245,158,11,.2); color: #fcd34d; }

    .sb-stats {
        margin: 4px 8px 14px;
        background: rgba(255,255,255,.03);
        border: 1px solid var(--chrome-bdr);
        border-radius: var(--r); padding: 13px;
    }
    .sb-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
    .sb-lbl  { font-size: .62rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: rgba(255,255,255,.22); margin-bottom: 2px; }
    .sb-val  { font-family: 'Sora', sans-serif; font-size: 1.2rem; font-weight: 700; color: #e2e8f0; }
    .sb-bar  { height: 3px; background: rgba(255,255,255,.07); border-radius: 99px; overflow: hidden; }
    .sb-fill { height: 100%; background: linear-gradient(90deg,var(--brand),var(--brand-lt)); border-radius: 99px; transition: width .6s var(--ease); }

    /* ═══════════════════════════════════════════
       SECTION 6 — MAIN CONTENT
    ═══════════════════════════════════════════ */
    #main {
        margin-left: var(--sbw);
        margin-top: var(--tbh);
        min-height: calc(100vh - var(--tbh));
        padding: 26px 28px 48px;
        background: var(--pg);
        transition: margin-left .3s var(--ease), padding .3s var(--ease),
                    background .28s var(--ease);
    }
    [data-width="wide"] #main { padding-left: 20px; padding-right: 20px; }

    .cw { max-width: 100%; margin: 0 auto; transition: max-width .3s var(--ease); }
    [data-width="normal"] .cw { max-width: 1420px; }

    /* page header */
    .ph-wrap {
        display: flex; align-items: flex-start;
        justify-content: space-between; flex-wrap: wrap;
        gap: 12px; margin-bottom: 22px;
    }
    .ph-left   { display: flex; align-items: center; gap: 12px; }
    .ph-icon   {
        width: 42px; height: 42px; border-radius: var(--r);
        background: var(--pti-bg); border: 1px solid var(--pti-bdr);
        display: flex; align-items: center; justify-content: center;
        color: var(--brand); font-size: 1rem; flex-shrink: 0;
        transition: background .28s, border-color .28s;
    }
    .page-title   { font-size: 1.3rem; font-weight: 800; color: var(--t1); letter-spacing: -.4px; margin: 0; line-height: 1.2; transition: color .28s; }
    .page-sub     { font-size: .77rem; color: var(--t3); margin: 3px 0 0; transition: color .28s; }

    /* breadcrumb */
    .breadcrumb { padding: 0; margin: 0; background: transparent; display: flex; align-items: center; gap: 4px; font-size: .77rem; }
    .breadcrumb-item { color: var(--t3); font-weight: 500; }
    .breadcrumb-item+.breadcrumb-item::before { content: '/'; color: var(--bdr); padding-right: 4px; }
    .breadcrumb-item a { color: var(--brand); text-decoration: none; }
    .breadcrumb-item a:hover { color: var(--brand-dk); }
    .breadcrumb-item.active { color: var(--t1); font-weight: 600; }

    /* action button */
    .btn-act {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 8px 14px; border-radius: var(--rsm);
        font-size: .82rem; font-weight: 600; cursor: pointer;
        border: none; font-family: 'DM Sans', sans-serif;
        transition: all .15s var(--ease); text-decoration: none;
    }
    .btn-act.sec { background: var(--surf); border: 1px solid var(--bdr); color: var(--t1); box-shadow: var(--sh-xs); }
    .btn-act.sec:hover { background: var(--surf2); }
    .btn-act.pri { background: var(--brand); color: #fff; box-shadow: 0 4px 12px var(--brand-glow); }
    .btn-act.pri:hover { background: var(--brand-dk); transform: translateY(-1px); box-shadow: 0 6px 18px var(--brand-glow); }

    /* ═══════════════════════════════════════════
       SECTION 7 — ALERTS
    ═══════════════════════════════════════════ */
    .ss-al {
        display: flex; align-items: flex-start; gap: 12px;
        padding: 12px 16px; border-radius: var(--r);
        font-size: .875rem; font-weight: 500; margin-bottom: 14px;
        animation: sd .2s var(--ease);
        transition: background .28s, border-color .28s, color .28s;
    }
    @keyframes sd { from { opacity:0; transform:translateY(-8px); } to { opacity:1; transform:none; } }
    .ss-al.ok   { background: var(--al-ok-bg); border: 1px solid var(--al-ok-bdr); color: var(--al-ok-tx); }
    .ss-al.err  { background: var(--al-er-bg); border: 1px solid var(--al-er-bdr); color: var(--al-er-tx); }
    .ss-al.warn { background: var(--al-wa-bg); border: 1px solid var(--al-wa-bdr); color: var(--al-wa-tx); }
    .ss-al.info { background: var(--al-in-bg); border: 1px solid var(--al-in-bdr); color: var(--al-in-tx); }
    .ss-al .x   { margin-left: auto; background: none; border: none; cursor: pointer; opacity: .5; font-size: .9rem; padding: 0; color: inherit; transition: opacity .15s; }
    .ss-al .x:hover { opacity: 1; }

    /* ═══════════════════════════════════════════
       SECTION 8 — CARDS
    ═══════════════════════════════════════════ */
    .card {
        background: var(--surf); border: 1px solid var(--bdr);
        border-radius: var(--rlg); box-shadow: var(--sh-sm);
        overflow: hidden; margin-bottom: 1.25rem;
        transition: box-shadow .2s var(--ease), transform .2s var(--ease),
                    background .28s, border-color .28s;
    }
    .card:hover { box-shadow: var(--sh-md); transform: translateY(-2px); }
    .card-header {
        background: var(--surf2); border-bottom: 1px solid var(--bdr);
        padding: 1.1rem 1.4rem; font-family: 'Sora', sans-serif;
        font-weight: 700; font-size: .92rem; color: var(--t1);
        transition: background .28s, border-color .28s, color .28s;
    }
    .card-body { padding: 1.4rem; }

    .stat-card {
        background: var(--surf); border: 1px solid var(--bdr);
        border-radius: var(--rlg); padding: 1.25rem;
        box-shadow: var(--sh-sm); position: relative; overflow: hidden;
        transition: all .2s var(--ease), background .28s, border-color .28s;
    }
    .stat-card::after { content:''; position:absolute; bottom:0; left:0; right:0; height:3px; background:linear-gradient(90deg,var(--brand),var(--brand-lt)); opacity:0; transition:opacity .2s; }
    .stat-card:hover  { box-shadow: var(--sh-md); transform: translateY(-3px); }
    .stat-card:hover::after { opacity: 1; }
    .sv { font-family:'Sora',sans-serif; font-size:1.7rem; font-weight:800; color:var(--t1); line-height:1; letter-spacing:-1px; }
    .sl { font-size:.75rem; font-weight:600; color:var(--t3); text-transform:uppercase; letter-spacing:.05em; margin-top:4px; }

    /* ═══════════════════════════════════════════
       SECTION 9 — TABLES
    ═══════════════════════════════════════════ */
    .table { border-collapse:separate; border-spacing:0; margin:0; }
    .table thead th {
        background: var(--tb-head); border-top: 1px solid var(--bdr); border-bottom: 1px solid var(--bdr);
        padding: .85rem 1.1rem; font-size:.7rem; font-weight:700;
        text-transform:uppercase; letter-spacing:.08em; color:var(--t3); white-space:nowrap;
        transition: background .28s, color .28s;
    }
    .table tbody td {
        padding: 1rem 1.1rem; vertical-align:middle;
        border-top: 1px solid var(--tb-bdr); font-size:.875rem; color:var(--t1);
        transition: background .12s, color .28s;
    }
    .table tbody tr:hover { background: var(--tb-row); }

    /* ═══════════════════════════════════════════
       SECTION 10 — STATUS CHIPS
    ═══════════════════════════════════════════ */
    .chip { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:99px; font-size:.72rem; font-weight:600; transition:background .28s,color .28s; }
    .chip::before { content:''; width:6px; height:6px; border-radius:50%; }
    .chip-pending   { background:var(--cp-bg);  color:var(--cp-tx);  } .chip-pending::before   { background:var(--cp-dt); }
    .chip-approved  { background:var(--ca-bg);  color:var(--ca-tx);  } .chip-approved::before  { background:var(--ca-dt); }
    .chip-rejected  { background:var(--cr-bg);  color:var(--cr-tx);  } .chip-rejected::before  { background:var(--cr-dt); }
    .chip-published { background:var(--cpb-bg); color:var(--cpb-tx); } .chip-published::before { background:var(--cpb-dt); }
    .chip-draft     { background:var(--cd-bg);  color:var(--cd-tx);  } .chip-draft::before     { background:var(--cd-dt); }
    .chip-active    { background:var(--ca-bg);  color:var(--ca-tx);  } .chip-active::before    { background:var(--ca-dt); }
    .chip-inactive  { background:var(--cr-bg);  color:var(--cr-tx);  } .chip-inactive::before  { background:var(--cr-dt); }

    /* ═══════════════════════════════════════════
       SECTION 11 — BUTTONS (Bootstrap overrides)
    ═══════════════════════════════════════════ */
    .btn { font-family:'DM Sans',sans-serif; font-weight:600; border-radius:var(--rsm); letter-spacing:.01em; display:inline-flex; align-items:center; gap:6px; transition:all .15s var(--ease); }
    .btn-primary { background:var(--brand); border-color:var(--brand); box-shadow:0 3px 10px var(--brand-muted); }
    .btn-primary:hover,.btn-primary:focus { background:var(--brand-dk); border-color:var(--brand-dk); box-shadow:0 5px 16px var(--brand-glow); transform:translateY(-1px); }
    .btn-outline-primary { color:var(--brand); border-color:var(--brand); }
    .btn-outline-primary:hover { background:var(--brand); border-color:var(--brand); color:#fff; }
    .btn-sm { padding:.4rem .8rem; font-size:.8rem; }

    /* ═══════════════════════════════════════════
       SECTION 12 — DROPDOWNS
    ═══════════════════════════════════════════ */
    .dropdown-menu {
        border:1px solid var(--bdr); border-radius:var(--r);
        box-shadow:var(--sh-lg); padding:6px;
        background:var(--surf); font-family:'DM Sans',sans-serif;
        transition:background .28s, border-color .28s;
    }
    .dropdown-item { border-radius:var(--rsm); padding:.65rem 1rem; font-size:.875rem; font-weight:500; color:var(--t1); transition:background .12s; display:flex; align-items:center; gap:8px; }
    .dropdown-item i { width:16px; color:var(--t3); }
    .dropdown-item:hover { background:var(--dd-hov); color:var(--brand); }
    .dropdown-item:hover i { color:var(--brand); }
    .dropdown-item.text-danger { color:#dc2626!important; }
    .dropdown-item.text-danger:hover { background:var(--dd-hov-er); }
    .dropdown-divider { margin:4px 0; border-color:var(--bdr); }

    /* ═══════════════════════════════════════════
       SECTION 13 — NOTIFICATIONS
    ═══════════════════════════════════════════ */
    .np { width:380px; max-width:95vw; border:1px solid var(--bdr); border-radius:var(--rlg); box-shadow:var(--sh-xl); background:var(--surf); overflow:hidden; transition:background .28s,border-color .28s; }
    .np-head { padding:14px 16px 10px; border-bottom:1px solid var(--bdr); background:var(--nt-head); transition:background .28s,border-color .28s; }
    .np-head h6 { font-family:'Sora',sans-serif; font-weight:700; font-size:.9rem; margin:0 0 8px; color:var(--t1); }
    .np-list { max-height:380px; overflow-y:auto; }
    .np-item { display:flex; align-items:flex-start; gap:12px; padding:12px 16px; border-bottom:1px solid var(--bdr2); cursor:pointer; transition:background .12s; }
    .np-item:hover { background:var(--nt-hov); }
    .np-item.unread { background:var(--nt-unr); border-left:3px solid var(--brand); padding-left:13px; }
    .np-item.unread:hover { background:var(--nt-uh); }
    .np-ico { width:36px; height:36px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:.85rem; flex-shrink:0; color:#fff; }
    .np-ico.ok  { background:var(--c-ok); }
    .np-ico.err { background:var(--c-err); }
    .np-ico.pri { background:var(--brand); }
    .np-ico.sec { background:#6b7280; }
    .np-ttl { font-size:.82rem; font-weight:700; color:var(--t1); margin:0 0 2px; }
    .np-msg { font-size:.77rem; color:var(--t2); margin:0 0 2px; line-height:1.4; }
    .np-tim { font-size:.7rem; color:var(--t3); font-weight:500; }
    .np-empty { padding:32px 16px; text-align:center; color:var(--t3); font-size:.85rem; }
    .np-foot { padding:10px 16px; border-top:1px solid var(--bdr); text-align:center; background:var(--nt-head); transition:background .28s; }

    /* ═══════════════════════════════════════════
       SECTION 14 — TOASTS
    ═══════════════════════════════════════════ */
    .toast-stack { position:fixed; top:calc(var(--tbh) + 14px); right:18px; z-index:2000; display:flex; flex-direction:column; gap:8px; pointer-events:none; }
    .ss-toast { min-width:300px; max-width:380px; background:var(--surf); border:1px solid var(--bdr); border-radius:var(--r); box-shadow:var(--sh-lg); overflow:hidden; pointer-events:all; animation:ti .22s var(--ease); }
    @keyframes ti { from { opacity:0; transform:translateX(20px); } to { opacity:1; transform:none; } }
    .st-head { display:flex; align-items:center; gap:8px; padding:10px 14px; font-size:.82rem; font-weight:700; border-bottom:1px solid var(--bdr); }
    .st-head.ok   { background:var(--ts-ok-bg); color:var(--ts-ok-tx); }
    .st-head.err  { background:var(--ts-er-bg); color:var(--ts-er-tx); }
    .st-head.warn { background:var(--ts-wa-bg); color:var(--ts-wa-tx); }
    .st-body { padding:10px 14px; font-size:.83rem; color:var(--t2); }

    /* ═══════════════════════════════════════════
       SECTION 15 — MISC COMPONENTS
    ═══════════════════════════════════════════ */
    .av-lg { width:42px; height:42px; border-radius:50%; background:var(--brand); color:#fff; display:flex; align-items:center; justify-content:center; font-family:'Sora',sans-serif; font-size:1rem; font-weight:700; overflow:hidden; flex-shrink:0; }
    .av-lg img { width:100%; height:100%; object-fit:cover; }

    .ss-spin { width:18px; height:18px; border:2px solid var(--bdr); border-top-color:var(--brand); border-radius:50%; animation:sp .7s linear infinite; display:inline-block; }
    @keyframes sp { to { transform:rotate(360deg); } }

    .chart-container { position:relative; height:280px; }
    .cursor-pointer { cursor:pointer; }

    /* ═══════════════════════════════════════════
       SECTION 16 — RESPONSIVE
    ═══════════════════════════════════════════ */
    @media (max-width:991.98px) {
        :root { --sbw:0px; --sbwc:0px; }
        #sidebar { transform:translateX(-258px); width:258px!important; }
        #sidebar.show { transform:translateX(0); box-shadow:12px 0 40px rgba(0,0,0,.45); }
        #main { margin-left:0!important; padding:16px 12px 28px; }
        #sbToggle { display:flex; }
        .topbar-ctx { display:none; }
        .brand-block { width:auto; border-right:none; padding-right:10px; }
        #widthBtn { display:none !important; }
        .brand-name { max-width:110px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .u-name { display:none !important; }
        .np { width:min(380px, calc(100vw - 16px)) !important; max-width:calc(100vw - 16px); }
        .ss-toast { min-width:0; width:min(360px, calc(100vw - 24px)); max-width:calc(100vw - 24px); }
        .toast-stack { right:12px; left:12px; align-items:stretch; }
        #sidebar.show .nl,
        #sidebar.show .nb,
        #sidebar.show .nst { display:flex!important; }
        #sidebar.show .nav-link { justify-content:flex-start!important; padding:8px 10px!important; }
        #sidebar.show .sb-stats { display:block!important; }

        #sbOverlay {
            display:none; position:fixed; inset:0;
            background:rgba(0,0,0,.45); z-index:1035;
            backdrop-filter:blur(2px);
        }
        #sbOverlay.show { display:block; }
    }
    @media (max-width:575.98px) {
        #main { padding:12px 10px 24px; }
        .page-title { font-size:1.05rem; }
        .np { width:calc(100vw - 16px); }
        #topbar { padding:0 10px; gap:6px; }
        table { display:block; width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; }
        img { max-width:100%; height:auto; }
    }
    @media (min-width:992px) {
        #sbOverlay { display:none !important; }
    }
    </style>

    @stack('styles')
</head>
<body>

<div class="toast-stack" id="toastStack"></div>
<div id="sbOverlay" aria-hidden="true"></div>

{{-- ══════════════════════════════════════
     TOPBAR
══════════════════════════════════════ --}}
<header id="topbar">

    <div class="brand-block">
        <button id="sbToggle" type="button" title="Toggle sidebar"><i class="fas fa-bars"></i></button>
        <a href="{{ route('subadmin.dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none">
            <img src="{{ asset('images/default-avatar.png') }}" alt="{{ config('app.name') }}">
            <span class="brand-name brand-text">{{ config('app.name', 'SmartSpend') }}</span>
        </a>
    </div>

    <div class="topbar-right">
        <nav class="topbar-ctx" id="tbCtx">
            <a href="{{ route('subadmin.dashboard') }}" title="Dashboard">
                <x-icon-dashboard style="font-size:.85rem;" />
            </a>
            <span class="sep">/</span>
            <span class="cur">@yield('title', 'Dashboard')</span>
        </nav>

        <div class="tb-actions">

            {{-- Sidebar collapse (desktop only) --}}
            <button class="tb-btn d-none d-lg-flex" id="sbCollapseBtn" title="Toggle sidebar width">
                <i class="fas fa-angles-left i-left"></i>
                <i class="fas fa-angles-right i-right"></i>
            </button>

            {{-- Wide / normal width --}}
            <button class="tb-btn" id="widthBtn" title="Toggle content width">
                <i class="fas fa-arrows-left-right i-exp"></i>
                <i class="fas fa-minimize i-cmp"></i>
            </button>

            {{-- Notifications --}}
            <div class="dropdown" id="notifContainer">
                @php
                    $unreadCount         = auth()->user()->unreadNotificationsCount();
                    $recentNotifications = auth()->user()->notifications()->with('notifiable')->latest()->take(10)->get();
                @endphp

                <a href="#" class="tb-btn dropdown-toggle" id="notifBtn"
                   data-bs-toggle="dropdown" data-bs-auto-close="outside"
                   data-unread-count="{{ $unreadCount }}" title="Notifications">
                    <i class="fas fa-bell"></i>
                    @if($unreadCount > 0)
                        <span class="notif-pip">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                <div class="dropdown-menu dropdown-menu-end np p-0">
                    <div class="np-head">
                        <div class="d-flex align-items-center justify-content-between">
                            <h6>Notifications</h6>
                            @if($unreadCount > 0)
                                <button class="btn btn-sm btn-link p-0" id="markAllBtn"
                                        style="font-size:.78rem; text-decoration:none; color:var(--brand);">
                                    Mark all read
                                </button>
                            @endif
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <button class="btn btn-sm btn-outline-primary py-0 px-2 fil active" data-fil="all" style="font-size:.72rem; border-radius:6px;">All</button>
                            <button class="btn btn-sm btn-outline-secondary py-0 px-2 fil" data-fil="unread" style="font-size:.72rem; border-radius:6px;">Unread</button>
                            <a href="{{ route('subadmin.notifications.all') }}" class="ms-auto" style="font-size:.72rem; color:var(--brand); text-decoration:none; font-weight:600;">View All</a>
                        </div>
                    </div>

                    <div class="np-list" id="notifList">
                        @forelse($recentNotifications as $notification)
                            @php
                                $data  = $notification->data ?? [];
                                $type  = $notification->type ?? 'system';
                                $icon  = match($type) {
                                    'content_approved'               => 'check',
                                    'content_rejected'               => 'times',
                                    'user_account_created'           => 'user-plus',
                                    'event_created'                  => 'calendar-plus',
                                    'franchise_application_approved' => 'handshake',
                                    'added_to_group'                 => 'users',
                                    'new_message'                    => 'comment',
                                    default                          => 'bell'
                                };
                                $color = match($type) {
                                    'content_approved','user_account_created',
                                    'franchise_application_approved','added_to_group' => 'ok',
                                    'content_rejected',
                                    'franchise_application_rejected' => 'err',
                                    'event_created','document_uploaded','new_message' => 'pri',
                                    default => 'sec'
                                };
                                $notifLink = $data['action_url'] ?? $data['link'] ?? null;
                            @endphp
                            <div class="np-item {{ $notification->read_at ? '' : 'unread' }}" data-id="{{ $notification->id }}">
                                <div class="np-ico {{ $color }}"><i class="fas fa-{{ $icon }}"></i></div>
                                <div>
                                    @if($notifLink)
                                        <a href="{{ $notifLink }}" style="text-decoration:none;color:inherit;">
                                            <p class="np-ttl">{{ $data['title'] ?? ucfirst(str_replace('_',' ',$type)) }}</p>
                                            <p class="np-msg">{{ $data['message'] ?? 'No message' }}</p>
                                        </a>
                                    @else
                                        <p class="np-ttl">{{ $data['title'] ?? ucfirst(str_replace('_',' ',$type)) }}</p>
                                        <p class="np-msg">{{ $data['message'] ?? 'No message' }}</p>
                                    @endif
                                    <p class="np-tim">{{ $notification->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        @empty
                            <div class="np-empty">
                                <i class="fas fa-bell-slash fa-2x mb-2" style="color:var(--t3);"></i><br>
                                All caught up!
                            </div>
                        @endforelse
                    </div>

                    <div class="np-foot">
                        <a href="{{ route('subadmin.notifications.all') }}" class="btn btn-sm btn-outline-primary w-100" style="border-radius:8px; font-size:.8rem;">
                            View All Notifications
                        </a>
                    </div>
                </div>
            </div>

            <div class="tb-div"></div>

            {{-- User --}}
            <div class="dropdown">
                <a href="#" class="user-pill dropdown-toggle" id="userBtn"
                   data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    <div class="u-avatar">
                        @if(Auth::user()->avatar_url)
                            <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                        @else
                            {{ Auth::user()->initials }}
                        @endif
                    </div>
                    <span class="u-name d-none d-md-block">{{ Auth::user()->name }}</span>
                    <i class="fas fa-chevron-down" style="font-size:.6rem; color:rgba(255,255,255,.4);"></i>
                </a>

                <ul class="dropdown-menu dropdown-menu-end" style="min-width:230px;">
                    <li>
                        <div style="padding:12px 14px 10px; border-bottom:1px solid var(--bdr); display:flex; align-items:center; gap:10px;">
                            <div class="av-lg">
                                @if(Auth::user()->avatar_url)
                                    <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}">
                                @else
                                    {{ Auth::user()->initials }}
                                @endif
                            </div>
                            <div>
                                <div style="font-weight:700; font-size:.87rem; color:var(--t1);">{{ Auth::user()->name }}</div>
                                <div style="font-size:.75rem; color:var(--t3);">{{ Auth::user()->email }}</div>
                            </div>
                        </div>
                    </li>
                    <li class="mt-1"><a class="dropdown-item" href="{{ route('account.profile') }}"><x-icon-profile /> Profile</a></li>
                    <li>
                        <a class="dropdown-item" href="{{ route('subadmin.notifications.all') }}">
                            <i class="fas fa-bell"></i> Notifications
                            @if($unreadCount > 0)
                                <span class="ms-auto badge rounded-pill bg-danger" style="font-size:.62rem;">{{ $unreadCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li><a class="dropdown-item" href="{{ route('account.profile') }}"><i class="fas fa-cog"></i> Settings</a></li>
                    <li><a class="dropdown-item" href="{{ route('subadmin.settings.android-app') }}"><i class="fas fa-mobile-screen"></i> Android APK</a></li>
                    <li>
                        <div class="dropdown-item" style="display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:default;">
                            <span style="display:inline-flex;align-items:center;gap:10px;">
                                <i class="fas fa-moon"></i> Dark Mode
                            </span>
                            <x-theme-switch id="themeToggleSubAdmin" />
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="{{ route('logout') }}"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>
                    </li>
                </ul>
            </div>

        </div>{{-- /tb-actions --}}
    </div>{{-- /topbar-right --}}
</header>

{{-- ══════════════════════════════════════
     SIDEBAR
══════════════════════════════════════ --}}
<aside id="sidebar">
    <nav>

        <div class="nav-sec"><span class="nst">Main</span></div>
        <a href="{{ route('subadmin.dashboard') }}"
           class="nav-link {{ request()->routeIs('subadmin.dashboard') ? 'active' : '' }}">
            <span class="ni"><x-icon-dashboard /></span>
            <span class="nl">Dashboard</span>
        </a>

        <div class="nav-sec"><span class="nst">Content</span></div>
        <a href="{{ route('subadmin.content.index') }}"
           class="nav-link {{ request()->routeIs('subadmin.content.index') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-file-alt"></i></span>
            <span class="nl">All Contents</span>
        </a>
        <a href="{{ route('subadmin.content.create') }}"
           class="nav-link {{ request()->routeIs('subadmin.content.create') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-plus-circle"></i></span>
            <span class="nl">Create Content</span>
        </a>
        <a href="{{ route('subadmin.content.approval') }}"
           class="nav-link {{ request()->routeIs('subadmin.content.approval') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-hourglass-end"></i></span>
            <span class="nl">Pending Approval</span>
            @if(($pendingContentCount ?? 0) > 0)
                <span class="nb nb-r">{{ $pendingContentCount }}</span>
            @endif
        </a>

        <div class="nav-sec"><span class="nst">Events</span></div>
        <a href="{{ route('subadmin.events.index') }}"
           class="nav-link {{ request()->routeIs('subadmin.events.index') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-calendar-alt"></i></span>
            <span class="nl">All Events</span>
        </a>
        <a href="{{ route('subadmin.events.create') }}"
           class="nav-link {{ request()->routeIs('subadmin.events.create') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-calendar-plus"></i></span>
            <span class="nl">Create Event</span>
        </a>

        <div class="nav-sec"><span class="nst">Management</span></div>
        <a href="{{ route('subadmin.attendance-qr') }}"
           class="nav-link {{ request()->routeIs('subadmin.attendance-qr*') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-qrcode"></i></span>
            <span class="nl">Generate Attendance QR</span>
        </a>
        <a href="{{ route('subadmin.attendance.scanner') }}"
           class="nav-link {{ request()->routeIs('subadmin.attendance.*') || request()->routeIs('attendance.scanner') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-camera"></i></span>
            <span class="nl">Attendance Scanner</span>
        </a>
        <a href="{{ route('subadmin.users.index') }}"
           class="nav-link {{ request()->routeIs('subadmin.users.index') || request()->routeIs('subadmin.users.create') || request()->routeIs('subadmin.users.show') || request()->routeIs('subadmin.users.edit') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-users"></i></span>
            <span class="nl">Users</span>
        </a>
        <a href="{{ route('subadmin.users.archive') }}"
           class="nav-link {{ request()->routeIs('subadmin.users.archive') || request()->routeIs('subadmin.users.archive.*') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-box-archive"></i></span>
            <span class="nl">Archive</span>
        </a>
        <a href="{{ route('subadmin.chat') }}"
           class="nav-link {{ request()->routeIs('subadmin.chat*') ? 'active' : '' }}">
            <span class="ni"><x-icon-message /></span>
            <span class="nl">Messages</span>
            <span id="unreadCountBadge" class="nb nb-r d-none">0</span>
        </a>
        <a href="{{ route('subadmin.documents.index') }}"
           class="nav-link {{ request()->routeIs('subadmin.documents.*') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-folder"></i></span>
            <span class="nl">Documents</span>
        </a>
        <a href="{{ route('subadmin.announcements.index') }}"
           class="nav-link {{ request()->routeIs('subadmin.announcements.*') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-bullhorn"></i></span>
            <span class="nl">Announcements</span>
        </a>
          <a href="{{ route('subadmin.reports.index') }}"
           class="nav-link {{ request()->routeIs('subadmin.reports.*') ? 'active' : '' }}">
            <span class="ni"><i class="fa-regular fa-chart-bar"></i></span>
            <span class="nl">Reports and Analytics</span>
        </a>
        <a href="{{ route('subadmin.faqs.index') }}"
           class="nav-link {{ request()->routeIs('subadmin.faqs.*') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-circle-question"></i></span>
            <span class="nl">FAQs</span>
        </a>
        <a href="{{ route('subadmin.franchise.applications') }}"
           class="nav-link {{ request()->routeIs('subadmin.franchise.*') ? 'active' : '' }}">
            <span class="ni"><i class="fas fa-handshake"></i></span>
            <span class="nl">Franchise Apps</span>
            @php $pendingFranchiseCount = \App\Models\FranchiseApplication::where('status','pending')->count(); @endphp
            @if($pendingFranchiseCount > 0)
                <span class="nb nb-y">{{ $pendingFranchiseCount }}</span>
            @endif
        </a>

    </nav>

    <div class="sb-stats">
        <div class="sb-grid">
            <div><div class="sb-lbl">Events</div><div class="sb-val">{{ $totalEvents ?? 0 }}</div></div>
            <div><div class="sb-lbl">Pending</div><div class="sb-val">{{ $pendingContentCount ?? 0 }}</div></div>
        </div>
        <div class="sb-grid" style="margin-bottom:10px;">
            <div><div class="sb-lbl">Users</div><div class="sb-val">{{ $totalUsers ?? 0 }}</div></div>
            <div><div class="sb-lbl">Active</div><div class="sb-val">{{ $activeUsers ?? 0 }}</div></div>
        </div>
        <div class="sb-bar">
            <div class="sb-fill" style="width:{{ ($totalUsers ?? 0) > 0 ? round((($activeUsers ?? 0)/($totalUsers ?? 1))*100) : 0 }}%;"></div>
        </div>
    </div>
</aside>

{{-- ══════════════════════════════════════
     MAIN
══════════════════════════════════════ --}}
<main id="main">
<div class="cw">

    {{-- Page header --}}
    <div class="ph-wrap">
        <div>
            <div class="ph-left">
                <div class="ph-icon"><i class="fas fa-@yield('icon', 'chart-line')"></i></div>
                <div>
                    <h1 class="page-title">@yield('title', 'Dashboard')</h1>
                    <p class="page-sub">@yield('subtitle', 'Manage your operations')</p>
                </div>
            </div>
            <nav aria-label="breadcrumb" class="mt-2">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('subadmin.dashboard') }}">Dashboard</a></li>
                    @if(View::hasSection('breadcrumbs'))
                        @yield('breadcrumbs')
                    @else
                        <li class="breadcrumb-item active">@yield('title', 'Dashboard')</li>
                    @endif
                </ol>
            </nav>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            @yield('header-actions')
            <div class="dropdown">
                <button class="btn-act pri dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="fas fa-bolt"></i> Actions
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('subadmin.events.create') }}"><i class="fas fa-plus"></i> New Event</a></li>
                    <li><a class="dropdown-item" href="{{ route('subadmin.content.create') }}"><i class="fas fa-file-alt"></i> New Content</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('subadmin.content.approval') }}"><i class="fas fa-check"></i> Review Pending</a></li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Flash alerts --}}
    @if(session('success'))
        <div class="ss-al ok" role="alert">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
            <button class="x" onclick="this.closest('.ss-al').remove()"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('error'))
        <div class="ss-al err" role="alert">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ session('error') }}</span>
            <button class="x" onclick="this.closest('.ss-al').remove()"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('warning'))
        <div class="ss-al warn" role="alert">
            <i class="fas fa-exclamation-triangle"></i>
            <span>{{ session('warning') }}</span>
            <button class="x" onclick="this.closest('.ss-al').remove()"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if(session('info'))
        <div class="ss-al info" role="alert">
            <i class="fas fa-info-circle"></i>
            <span>{{ session('info') }}</span>
            <button class="x" onclick="this.closest('.ss-al').remove()"><i class="fas fa-times"></i></button>
        </div>
    @endif
    @if($errors->any())
        <div class="ss-al err" role="alert">
            <i class="fas fa-exclamation-triangle" style="flex-shrink:0;"></i>
            <div>
                <strong>Please fix these errors:</strong>
                <ul style="margin:6px 0 0; padding-left:16px;">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
            <button class="x" onclick="this.closest('.ss-al').remove()"><i class="fas fa-times"></i></button>
        </div>
    @endif

    @yield('content')

</div>
</main>

{{-- ══════════════════════════════════════
     SCRIPTS
══════════════════════════════════════ --}}
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="{{ asset('js/subadmin.js') }}"></script>
<script>
/* ── Helpers ── */
const H  = document.documentElement;
const LS = localStorage;

/* ── Apply saved prefs BEFORE paint ── */
(function () {
    const t = LS.getItem('ss_theme')   || 'light';
    const s = LS.getItem('ss_sidebar') || 'expanded';
    const w = LS.getItem('ss_width')   || 'normal';
    H.dataset.theme   = t;
    H.dataset.sidebar = s;
    H.dataset.width   = w;
    // sync active state on buttons (will run after DOM loads)
    if (t === 'dark') H.classList.add('dark-mode');
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('sbCollapseBtn')?.classList.toggle('active', s === 'collapsed');
        document.getElementById('widthBtn')?.classList.toggle('active',       w === 'wide');
    });
})();

document.addEventListener('DOMContentLoaded', function () {

    /* ── Theme (Uiverse switch via theme-switch.js) ── */
    window.addEventListener('themechange', function (e) {
        const next = e.detail?.theme || (H.dataset.theme === 'light' ? 'dark' : 'light');
        H.dataset.theme = next;
        _updateChartTheme(next);
    });

    /* ── Sidebar collapse (desktop) ── */
    document.getElementById('sbCollapseBtn').addEventListener('click', function () {
        const next = H.dataset.sidebar === 'expanded' ? 'collapsed' : 'expanded';
        H.dataset.sidebar = next;
        LS.setItem('ss_sidebar', next);
        this.classList.toggle('active', next === 'collapsed');
    });

    /* ── Content width ── */
    document.getElementById('widthBtn').addEventListener('click', function () {
        const next = H.dataset.width === 'normal' ? 'wide' : 'normal';
        H.dataset.width = next;
        LS.setItem('ss_width', next);
        this.classList.toggle('active', next === 'wide');
    });

    /* ── Mobile sidebar ── */
    const sb = document.getElementById('sidebar');
    const sbOverlay = document.getElementById('sbOverlay');
    const closeMobileSb = () => {
        sb?.classList.remove('show');
        sbOverlay?.classList.remove('show');
    };
    document.getElementById('sbToggle').addEventListener('click', function () {
        const open = sb.classList.toggle('show');
        sbOverlay?.classList.toggle('show', open);
    });
    sbOverlay?.addEventListener('click', closeMobileSb);
    document.addEventListener('click', function (e) {
        if (window.innerWidth < 992 &&
            !e.target.closest('#sidebar') &&
            !e.target.closest('#sbToggle')) {
            closeMobileSb();
        }
    });
    window.addEventListener('resize', () => {
        if (window.innerWidth >= 992) closeMobileSb();
    });
});

$(function () {
    /* auto-dismiss alerts */
    setTimeout(() => $('.ss-al').fadeOut(400, function () { $(this).remove(); }), 5000);

    /* confirm delete */
    $(document).on('click', '.delete-confirm', function (e) {
        e.preventDefault();
        if (confirm('Are you sure? This cannot be undone.')) $(this).closest('form').submit();
    });

    /* form loading */
    $('form').on('submit', function () {
        const b = $(this).find('button[type="submit"]');
        if (b.length) b.prop('disabled', true).html('<span class="ss-spin me-2"></span> Processing…');
    });

    /* notif: mark read */
    $(document).on('click', '.np-item', function () {
        const id = $(this).data('id');
        if (!id) return;
        $.post('{{ route('subadmin.notifications.mark-read', ['notification' => '__ID__']) }}'.replace('__ID__', id), { _token: $('meta[name="csrf-token"]').attr('content') })
         .done(() => $(this).removeClass('unread'));
    });

    /* mark all read */
    $('#markAllBtn').on('click', function () {
        $.post('{{ route('subadmin.notifications.mark-all-read') }}', { _token: $('meta[name="csrf-token"]').attr('content') })
         .done(() => { $('.np-item').removeClass('unread'); $(this).fadeOut(); $('.notif-pip').remove(); });
    });

    /* filter tabs */
    $(document).on('click', '.fil', function () {
        $('.fil').removeClass('active');
        $(this).addClass('active');
        const f = $(this).data('fil');
        if (f === 'unread') { $('.np-item:not(.unread)').hide(); $('.np-item.unread').show(); }
        else { $('.np-item').show(); }
    });
});

/* ── Toast helper ── */
window.showToast = function (type, msg) {
    const map = { success:'ok', danger:'err', warning:'warn', info:'info' };
    const icons = { success:'check-circle', danger:'exclamation-circle', warning:'exclamation-triangle', info:'info-circle' };
    const k = map[type] || 'ok';
    const t = document.createElement('div');
    t.className = 'ss-toast';
    t.innerHTML = `<div class="st-head ${k}"><i class="fas fa-${icons[type]||'bell'}"></i> ${type[0].toUpperCase()+type.slice(1)}</div><div class="st-body">${msg}</div>`;
    document.getElementById('toastStack').appendChild(t);
    setTimeout(() => t.remove(), 5000);
};

/* ── Chart.js ── */
const _charts = [];
window.initChart = function (id, type, data, opts = {}) {
    const ctx = document.getElementById(id)?.getContext('2d');
    if (!ctx) return null;
    const c = new Chart(ctx, {
        type, data,
        options: { responsive:true, maintainAspectRatio:false, plugins:{ legend:{ position:'bottom' } }, ...opts }
    });
    _charts.push(c);
    return c;
};
function _updateChartTheme(theme) {
    const grid = theme === 'dark' ? 'rgba(255,255,255,.07)' : 'rgba(0,0,0,.06)';
    const lbl  = theme === 'dark' ? '#8b92b8' : '#64748b';
    _charts.forEach(c => {
        if (c.options.scales) Object.values(c.options.scales).forEach(ax => {
            if (ax.grid)  ax.grid.color  = grid;
            if (ax.ticks) ax.ticks.color = lbl;
        });
        if (c.options.plugins?.legend?.labels) c.options.plugins.legend.labels.color = lbl;
        c.update('none');
    });
}
</script>

<script src="{{ asset('js/theme-switch.js') }}"></script>
@stack('scripts')
</body>
</html>
