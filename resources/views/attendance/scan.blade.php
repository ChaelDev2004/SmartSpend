<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Attendance Scanner · {{ config('app.name', 'SmartSpend') }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <script>
        (function () {
            const saved = localStorage.getItem('darkMode');
            const ss = localStorage.getItem('ss_theme');
            const isDark = saved === 'enabled' || ss === 'dark';
            if (isDark) document.documentElement.classList.add('dark-mode');
            document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
        })();
    </script>
    <style>
        :root,
        [data-theme="light"] {
            --bg: #eef3f2;
            --bg-accent: #d9ebe6;
            --surface: #ffffff;
            --surface-2: #f4f8f7;
            --ink: #102018;
            --muted: #5d6f68;
            --line: #cfdcd7;
            --accent: #0e7c6b;
            --accent-2: #0b5f52;
            --accent-soft: rgba(14, 124, 107, 0.12);
            --success: #1f9d6c;
            --error: #c0392b;
            --warning: #b7791f;
            --shadow: 0 18px 50px rgba(16, 32, 24, 0.08);
            --camera-frame: #0b1210;
            --scan-glow: rgba(14, 124, 107, 0.55);
        }

        [data-theme="dark"] {
            --bg: #0b1412;
            --bg-accent: #12211d;
            --surface: #14201c;
            --surface-2: #1a2a25;
            --ink: #e8f2ee;
            --muted: #9bb0a8;
            --line: #2a3d36;
            --accent: #3db89f;
            --accent-2: #2a9d86;
            --accent-soft: rgba(61, 184, 159, 0.16);
            --success: #3ecf8e;
            --error: #f07167;
            --warning: #e0a84e;
            --shadow: 0 22px 60px rgba(0, 0, 0, 0.45);
            --camera-frame: #050807;
            --scan-glow: rgba(61, 184, 159, 0.7);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            font-family: 'Manrope', sans-serif;
            color: var(--ink);
            background:
                radial-gradient(1000px 420px at 10% -10%, var(--bg-accent), transparent 55%),
                radial-gradient(800px 360px at 100% 0%, rgba(14,124,107,0.12), transparent 50%),
                linear-gradient(180deg, var(--bg) 0%, var(--surface-2) 100%);
            transition: background .25s ease, color .25s ease;
        }

        .page {
            max-width: 1120px;
            margin: 0 auto;
            padding: 24px 20px 40px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 28px;
            animation: rise .45s ease both;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }

        .brand-mark {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: grid;
            place-items: center;
            color: #fff;
            font-size: 1.35rem;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            box-shadow: 0 10px 24px var(--accent-soft);
            flex-shrink: 0;
        }

        .brand-copy h1 {
            font-family: 'Fraunces', serif;
            font-size: clamp(1.35rem, 2.4vw, 1.85rem);
            letter-spacing: -0.02em;
            line-height: 1.15;
        }

        .brand-copy p {
            color: var(--muted);
            font-size: 0.88rem;
            margin-top: 2px;
        }

        .top-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 16px;
            border-radius: 999px;
            background: var(--surface);
            border: 1px solid var(--line);
            box-shadow: var(--shadow);
            font-size: 0.86rem;
            font-weight: 600;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--success);
            position: relative;
        }

        .status-dot.active::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 50%;
            background: var(--success);
            animation: ping 1.8s infinite;
        }

        .icon-btn {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--ink);
            display: grid;
            place-items: center;
            cursor: pointer;
            box-shadow: var(--shadow);
            transition: transform .15s ease, background .2s ease, border-color .2s ease;
        }

        .icon-btn:hover {
            transform: translateY(-1px);
            border-color: var(--accent);
            color: var(--accent);
        }

        .layout {
            display: grid;
            grid-template-columns: 1.35fr 0.9fr;
            gap: 20px;
            align-items: start;
        }

        .panel {
            background: color-mix(in srgb, var(--surface) 92%, transparent);
            border: 1px solid var(--line);
            border-radius: 24px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(10px);
            overflow: hidden;
            animation: rise .55s ease both;
        }

        .scanner-panel { padding: 22px; }

        .scanner-head {
            text-align: center;
            margin-bottom: 18px;
        }

        .scanner-head h2 {
            font-family: 'Fraunces', serif;
            font-size: 1.55rem;
            margin-bottom: 6px;
        }

        .scanner-head p {
            color: var(--muted);
            font-size: 0.92rem;
        }

        .stats-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 18px;
        }

        .stat {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 16px;
            background: var(--surface-2);
            border: 1px solid var(--line);
        }

        .stat-ico {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            color: #fff;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
        }

        .stat strong {
            display: block;
            font-size: 1.45rem;
            line-height: 1;
            font-weight: 800;
        }

        .stat span {
            color: var(--muted);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .camera-wrap {
            position: relative;
            max-width: 520px;
            margin: 0 auto;
        }

        .scanner-frame {
            width: 100%;
            aspect-ratio: 1;
            background: var(--camera-frame);
            border-radius: 20px;
            overflow: hidden;
            position: relative;
            border: 1px solid var(--line);
        }

        #qr-reader video,
        #qr-reader canvas {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
            border-radius: 20px;
        }

        #qr-reader__dashboard_section,
        #qr-reader__dashboard_section_csr,
        #qr-reader__header_message,
        #qr-reader__scan_region > img {
            display: none !important;
        }

        .scanner-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 2;
        }

        .corner {
            position: absolute;
            width: 28px;
            height: 28px;
            border-color: var(--accent);
            border-style: solid;
            border-width: 0;
            filter: drop-shadow(0 0 8px var(--scan-glow));
        }

        .corner.tl { top: 18px; left: 18px; border-top-width: 4px; border-left-width: 4px; border-radius: 8px 0 0 0; }
        .corner.tr { top: 18px; right: 18px; border-top-width: 4px; border-right-width: 4px; border-radius: 0 8px 0 0; }
        .corner.bl { bottom: 18px; left: 18px; border-bottom-width: 4px; border-left-width: 4px; border-radius: 0 0 0 8px; }
        .corner.br { bottom: 18px; right: 18px; border-bottom-width: 4px; border-right-width: 4px; border-radius: 0 0 8px 0; }

        .scan-line {
            position: absolute;
            left: 18px;
            right: 18px;
            height: 3px;
            border-radius: 999px;
            background: linear-gradient(90deg, transparent, var(--accent), transparent);
            box-shadow: 0 0 16px var(--scan-glow);
            animation: scan 2.2s ease-in-out infinite;
        }

        .controls {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-top: 18px;
        }

        .control-btn {
            border: 1px solid var(--line);
            background: var(--surface-2);
            color: var(--ink);
            border-radius: 999px;
            padding: 12px 18px;
            font-weight: 700;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: .18s ease;
            font-family: inherit;
        }

        .control-btn:hover {
            border-color: var(--accent);
            color: var(--accent);
            transform: translateY(-1px);
        }

        .control-btn.primary,
        .control-btn.active {
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            border-color: transparent;
            color: #fff;
        }

        .side-panel { padding: 20px; animation-delay: .08s; }

        .side-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }

        .side-head h3 {
            font-family: 'Fraunces', serif;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .badge {
            min-width: 28px;
            height: 28px;
            padding: 0 8px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: var(--accent-soft);
            color: var(--accent);
            font-weight: 800;
            font-size: 0.85rem;
        }

        .recent-box {
            background: var(--surface-2);
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 12px;
            max-height: 520px;
            overflow: auto;
        }

        .scans-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .scan-item {
            display: grid;
            grid-template-columns: 42px 1fr auto;
            gap: 12px;
            align-items: center;
            padding: 12px;
            border-radius: 14px;
            background: var(--surface);
            border: 1px solid transparent;
            transition: .18s ease;
            animation: rise .3s ease both;
        }

        .scan-item:hover {
            border-color: var(--line);
            transform: translateX(3px);
        }

        .scan-avatar {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            color: #fff;
            font-weight: 800;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
        }

        .scan-name { font-weight: 700; font-size: 0.92rem; }
        .scan-time { color: var(--muted); font-size: 0.78rem; margin-top: 2px; }
        .scan-status.success { color: var(--success); }
        .scan-status.error { color: var(--error); }

        .empty-state {
            text-align: center;
            color: var(--muted);
            padding: 48px 16px;
        }

        .empty-state i {
            font-size: 2rem;
            opacity: 0.45;
            margin-bottom: 10px;
        }

        .footer-bar {
            margin-top: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            padding: 14px 16px;
            border-radius: 16px;
            background: var(--surface);
            border: 1px solid var(--line);
        }

        .session-info {
            display: flex;
            gap: 16px;
            color: var(--muted);
            font-size: 0.86rem;
            font-weight: 600;
        }

        .session-info span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .export-btn {
            border: 0;
            border-radius: 999px;
            padding: 11px 18px;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            color: #fff;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: inherit;
        }

        .swal2-popup {
            background: var(--surface) !important;
            color: var(--ink) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px !important;
        }

        .swal2-title { color: var(--ink) !important; }
        .swal2-html-container { color: var(--muted) !important; }
        .swal2-confirm {
            background: linear-gradient(145deg, var(--accent), var(--accent-2)) !important;
            border: 0 !important;
        }

        @keyframes rise {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes ping {
            0% { transform: scale(1); opacity: 0.8; }
            70% { transform: scale(2.2); opacity: 0; }
            100% { transform: scale(1); opacity: 0; }
        }

        @keyframes scan {
            0%, 100% { top: 18px; }
            50% { top: calc(100% - 22px); }
        }

        @media (max-width: 920px) {
            .layout { grid-template-columns: 1fr; }
            .status-pill .status-text-label { display: none; }
        }

        @media (max-width: 560px) {
            .page { padding: 16px 12px 28px; }
            .topbar { flex-wrap: wrap; }
            .controls { flex-direction: column; }
            .control-btn { width: 100%; justify-content: center; }
            .footer-bar { flex-direction: column; align-items: stretch; }
            .export-btn { justify-content: center; }
        }
    </style>
</head>
<body>
    <div class="page">
        <header class="topbar">
            <div class="brand">
                <div class="brand-mark"><i class="fas fa-qrcode"></i></div>
                <div class="brand-copy">
                    <h1>{{ config('app.name', 'SmartSpend') }}</h1>
                    <p>Attendance QR Scanner</p>
                </div>
            </div>
            <div class="top-actions">
                <div class="status-pill">
                    <span class="status-dot active" id="status-dot"></span>
                    <span class="status-text-label" id="status-text">Ready to scan</span>
                </div>
                @php
                    $backUrl = match (auth()->user()->role ?? '') {
                        'sub_admin' => route('subadmin.dashboard'),
                        'super_admin' => url('/dashboard'),
                        'admin', 'dean' => route('admin.dashboard'),
                        'secretary' => route('secretary.dashboard'),
                        default => url('/'),
                    };
                @endphp
                <a href="{{ $backUrl }}" class="icon-btn" title="Back to dashboard" aria-label="Back to dashboard" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <x-theme-switch id="themeToggleAttendance" />
            </div>
        </header>

        <div class="layout">
            <section class="panel scanner-panel">
                <div class="scanner-head">
                    <h2>Scan attendance QR</h2>
                    <p>Scan the admin/sub-admin daily QR to check in</p>
                </div>

                <div class="stats-row">
                    <div class="stat">
                        <div class="stat-ico"><i class="fas fa-check"></i></div>
                        <div>
                            <strong id="scanned-count">0</strong>
                            <span>Session scans</span>
                        </div>
                    </div>
                    <div class="stat">
                        <div class="stat-ico"><i class="fas fa-calendar-day"></i></div>
                        <div>
                            <strong id="today-count">0</strong>
                            <span>Recorded today</span>
                        </div>
                    </div>
                </div>

                <div class="camera-wrap">
                    <div id="qr-reader" class="scanner-frame">
                        <div class="scanner-overlay">
                            <div class="corner tl"></div>
                            <div class="corner tr"></div>
                            <div class="corner bl"></div>
                            <div class="corner br"></div>
                            <div class="scan-line"></div>
                        </div>
                    </div>
                </div>

                <div class="controls">
                    <button type="button" class="control-btn" id="toggle-camera">
                        <i class="fas fa-camera-rotate"></i> Switch camera
                    </button>
                    <button type="button" class="control-btn primary" id="flash-toggle">
                        <i class="fas fa-bolt"></i> Flash
                    </button>
                    <button type="button" class="control-btn" id="pause-resume">
                        <i class="fas fa-pause"></i> Pause
                    </button>
                </div>
            </section>

            <aside class="panel side-panel">
                <div class="side-head">
                    <h3><i class="fas fa-clock-rotate-left"></i> Recent</h3>
                    <span class="badge" id="recent-count">0</span>
                </div>
                <div class="recent-box">
                    <div class="scans-list" id="recent-scans">
                        <div class="empty-state">
                            <i class="fas fa-qrcode"></i>
                            <p>No scans yet</p>
                        </div>
                    </div>
                </div>

                <div class="footer-bar">
                    <div class="session-info">
                        <span><i class="fas fa-stopwatch"></i> <span id="session-timer">00:00</span></span>
                        <span><i class="fas fa-calendar"></i> {{ date('M d, Y') }}</span>
                    </div>
                    <button type="button" class="export-btn" id="export-btn">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </aside>
        </div>
    </div>

    <audio id="success-sound" src="{{ asset('sounds/success.mp3') }}" preload="auto"></audio>
    <audio id="error-sound" src="{{ asset('sounds/error.mp3') }}" preload="auto"></audio>

    <script src="{{ asset('js/theme-switch.js') }}"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/html5-qrcode"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const root = document.documentElement;
            const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            const html5QrCode = new Html5Qrcode('qr-reader');
            const successSound = document.getElementById('success-sound');
            const errorSound = document.getElementById('error-sound');

            let isFrontCamera = false;
            let isPaused = false;
            let scanCount = 0;
            let todayCount = 0;
            const sessionStart = Date.now();

            const statusDot = document.getElementById('status-dot');
            const statusText = document.getElementById('status-text');
            const scannedCountEl = document.getElementById('scanned-count');
            const todayCountEl = document.getElementById('today-count');
            const recentCountEl = document.getElementById('recent-count');
            const sessionTimerEl = document.getElementById('session-timer');
            const recentScansEl = document.getElementById('recent-scans');

            function updateTimer() {
                const elapsed = Date.now() - sessionStart;
                const minutes = Math.floor(elapsed / 60000);
                const seconds = Math.floor((elapsed % 60000) / 1000);
                sessionTimerEl.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
            }
            setInterval(updateTimer, 1000);

            function updateStatus(text, type = 'ready') {
                statusText.textContent = text;
                statusDot.classList.toggle('active', type === 'ready' || type === 'processing');
                if (type === 'processing') statusDot.style.background = 'var(--warning)';
                else if (type === 'error') statusDot.style.background = 'var(--error)';
                else statusDot.style.background = 'var(--success)';
            }

            function getInitials(name) {
                if (!name) return '??';
                return name.split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2);
            }

            function escapeHtml(text) {
                const div = document.createElement('div');
                div.textContent = text ?? '';
                return div.innerHTML;
            }

            function addRecentScan(data) {
                recentScansEl.querySelector('.empty-state')?.remove();

                const item = document.createElement('div');
                item.className = 'scan-item';
                const ok = data.status === 'success';
                const time = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

                item.innerHTML = `
                    <div class="scan-avatar">${escapeHtml(getInitials(data.instructor_name))}</div>
                    <div>
                        <div class="scan-name">${escapeHtml(data.instructor_name || 'Instructor')}</div>
                        <div class="scan-time">${time}</div>
                    </div>
                    <div class="scan-status ${ok ? 'success' : 'error'}" title="${escapeHtml(data.message || '')}">
                        <i class="fas ${ok ? 'fa-check-circle' : 'fa-times-circle'}"></i>
                    </div>`;

                recentScansEl.prepend(item);
                while (recentScansEl.children.length > 10) recentScansEl.lastChild.remove();
                recentCountEl.textContent = recentScansEl.children.length;
            }

            function showNotification(data) {
                const ok = data.status === 'success';
                if (ok) {
                    scanCount++;
                    todayCount++;
                    scannedCountEl.textContent = scanCount;
                    todayCountEl.textContent = todayCount;
                }

                Swal.fire({
                    title: ok ? 'Attendance recorded' : 'Scan failed',
                    html: `
                        <div style="text-align:left;line-height:1.6">
                            <p>${escapeHtml(data.message || '')}</p>
                            ${data.instructor_name ? `<p><strong>Instructor:</strong> ${escapeHtml(data.instructor_name)}</p>` : ''}
                            ${data.time ? `<p><strong>Time:</strong> ${escapeHtml(data.time)}</p>` : ''}
                        </div>`,
                    icon: ok ? 'success' : 'error',
                    background: getComputedStyle(root).getPropertyValue('--surface').trim(),
                    color: getComputedStyle(root).getPropertyValue('--ink').trim(),
                    confirmButtonColor: ok
                        ? getComputedStyle(root).getPropertyValue('--success').trim()
                        : getComputedStyle(root).getPropertyValue('--error').trim(),
                    timer: ok ? 3000 : 4000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    position: 'top-end',
                    toast: true,
                    width: '380px'
                });
            }

            document.getElementById('toggle-camera').addEventListener('click', toggleCamera);
            document.getElementById('flash-toggle').addEventListener('click', toggleFlash);
            document.getElementById('pause-resume').addEventListener('click', togglePause);
            document.getElementById('export-btn').addEventListener('click', exportLog);

            async function toggleCamera() {
                updateStatus('Switching camera...', 'processing');
                try {
                    await html5QrCode.stop();
                    isFrontCamera = !isFrontCamera;
                    await startScanner();
                    updateStatus('Ready to scan');
                } catch (err) {
                    console.error(err);
                    updateStatus('Camera switch failed', 'error');
                }
            }

            function toggleFlash() {
                const btn = document.getElementById('flash-toggle');
                btn.classList.toggle('active');
                btn.innerHTML = btn.classList.contains('active')
                    ? '<i class="fas fa-bolt"></i> Flash on'
                    : '<i class="fas fa-bolt"></i> Flash';
            }

            function togglePause() {
                const btn = document.getElementById('pause-resume');
                isPaused = !isPaused;
                if (isPaused) {
                    html5QrCode.pause();
                    btn.innerHTML = '<i class="fas fa-play"></i> Resume';
                    updateStatus('Paused', 'error');
                } else {
                    html5QrCode.resume();
                    btn.innerHTML = '<i class="fas fa-pause"></i> Pause';
                    updateStatus('Ready to scan');
                }
            }

            function exportLog() {
                Swal.fire({
                    title: 'Export attendance log',
                    text: 'Export attendance records to CSV.',
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'Export CSV',
                    confirmButtonColor: getComputedStyle(root).getPropertyValue('--accent').trim()
                });
            }

            async function startScanner() {
                try {
                    await html5QrCode.start(
                        { facingMode: isFrontCamera ? 'user' : 'environment' },
                        { fps: 10, qrbox: { width: 250, height: 250 }, aspectRatio: 1.0 },
                        onScanSuccess,
                        onScanFailure
                    );
                } catch (err) {
                    console.error(err);
                    updateStatus('Scanner failed to start', 'error');
                    const messages = {
                        NotAllowedError: ['Camera access denied', 'Allow camera access to use the scanner.'],
                        NotFoundError: ['No camera found', 'No camera was found on this device.'],
                        NotSupportedError: ['Browser not supported', 'Camera is not supported in this browser.']
                    };
                    const [title, text] = messages[err.name] || ['Scanner error', err.message || 'Failed to start camera'];
                    Swal.fire({ title, text, icon: 'error' });
                }
            }

            function onScanSuccess(decodedText) {
                if (isPaused) return;
                updateStatus('Processing...', 'processing');
                html5QrCode.pause();

                fetch("{{ auth()->user()->role === 'sub_admin' ? route('subadmin.attendance.scan') : route('attendance.scan') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ qr_token: decodedText })
                })
                .then(async (res) => {
                    const raw = await res.text();
                    let data = null;
                    try {
                        data = raw ? JSON.parse(raw) : null;
                    } catch (_) {
                        data = null;
                    }
                    if (!data || typeof data !== 'object') {
                        throw new Error(res.ok
                            ? 'Server returned an unexpected response.'
                            : `Scan failed (HTTP ${res.status}).`);
                    }
                    if (!data.status && data.success === true) data.status = 'success';
                    if (!data.status && data.success === false) data.status = 'error';
                    if (!res.ok && data.status !== 'success') {
                        data.status = 'error';
                        data.message = data.message || `Scan failed (HTTP ${res.status}).`;
                    }
                    return data;
                })
                .then(data => {
                    const ok = data.status === 'success';
                    const sound = ok ? successSound : errorSound;
                    if (sound) {
                        sound.currentTime = 0;
                        sound.play().catch(() => {});
                    }
                    try {
                        showNotification(data);
                        addRecentScan({
                            status: data.status,
                            message: data.message,
                            instructor_name: data.instructor_name || data.student_name,
                            time: data.time
                        });
                    } catch (uiError) {
                        console.error(uiError);
                    }
                    updateStatus(ok ? 'Attendance recorded' : (data.message || 'Scan failed'), ok ? 'ready' : 'error');
                    setTimeout(() => {
                        if (!isPaused) {
                            html5QrCode.resume();
                            updateStatus('Ready to scan');
                        }
                    }, 2000);
                })
                .catch(error => {
                    console.error(error);
                    const offline = !navigator.onLine;
                    const title = offline ? 'Network error' : 'Scan failed';
                    const text = offline
                        ? 'Failed to process scan. Check your connection.'
                        : (error.message || 'Could not read the scan response.');
                    updateStatus(title, 'error');
                    Swal.fire({
                        title,
                        text,
                        icon: 'error',
                        timer: 3000,
                        showConfirmButton: false,
                        toast: true,
                        position: 'top-end'
                    });
                    addRecentScan({
                        status: 'error',
                        message: text,
                        instructor_name: title
                    });
                    setTimeout(() => {
                        if (!isPaused) {
                            html5QrCode.resume();
                            updateStatus('Ready to scan');
                        }
                    }, 2000);
                });
            }

            function onScanFailure(error) {
                if (!String(error).includes('No QR code found')) {
                    console.log('Scan failure:', error);
                }
            }

            startScanner();
        });
    </script>
</body>
</html>
