@extends('layouts.instructor')

@section('title', 'My QR Code')
@section('subtitle', 'Show this code for attendance scanning.')

@section('content')
@php
    $qrUrl = $user->qr_code_path ? asset($user->qr_code_path) : null;
    $hasQr = $qrUrl && file_exists(public_path($user->qr_code_path));
@endphp

<style>
    @import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');

    .iqr {
        --ink: #0f172a;
        --muted: #64748b;
        --line: #e2e8f0;
        --surface: #ffffff;
        --bg: #f1f5f9;
        --accent: #0e7c6b;
        --accent-2: #0b5f52;
        --accent-soft: rgba(14,124,107,.12);
        --success: #059669;
        font-family: 'Manrope', sans-serif;
        color: var(--ink);
        max-width: 980px;
        margin: 0 auto;
        animation: iqrRise .45s ease both;
    }

    .iqr * { box-sizing: border-box; }

    .iqr-hero {
        display: grid;
        grid-template-columns: 1.1fr .9fr;
        gap: 20px;
        align-items: stretch;
    }

    .iqr-panel {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 22px;
        box-shadow: 0 10px 30px rgba(15,23,42,.05);
        overflow: hidden;
    }

    .iqr-intro {
        padding: 28px;
        background:
            radial-gradient(500px 220px at 0% 0%, rgba(14,124,107,.12), transparent 55%),
            linear-gradient(180deg, #fff, #f8fafc);
    }

    .iqr-kicker {
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 8px;
    }

    .iqr-intro h1 {
        font-family: 'Fraunces', serif;
        font-size: clamp(1.6rem, 2.4vw, 2.1rem);
        letter-spacing: -.02em;
        margin: 0 0 8px;
    }

    .iqr-intro p {
        color: var(--muted);
        margin: 0 0 22px;
        max-width: 38ch;
        line-height: 1.55;
    }

    .iqr-profile {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px;
        border-radius: 16px;
        background: #fff;
        border: 1px solid var(--line);
        margin-bottom: 18px;
    }

    .iqr-avatar {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: grid;
        place-items: center;
        color: #fff;
        font-weight: 800;
        font-size: 1.1rem;
        background: linear-gradient(145deg, var(--accent), var(--accent-2));
        flex-shrink: 0;
        overflow: hidden;
    }

    .iqr-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .iqr-profile strong { display: block; font-size: 1rem; }
    .iqr-profile span { color: var(--muted); font-size: .86rem; }

    .iqr-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }

    .iqr-stat {
        padding: 14px 12px;
        border-radius: 14px;
        background: #fff;
        border: 1px solid var(--line);
        text-align: center;
    }

    .iqr-stat strong {
        display: block;
        font-family: 'Fraunces', serif;
        font-size: 1.45rem;
        line-height: 1;
        margin-bottom: 6px;
    }

    .iqr-stat span {
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: var(--muted);
    }

    .iqr-code-wrap {
        padding: 28px 24px 24px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
    }

    .iqr-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 999px;
        background: rgba(5,150,105,.1);
        color: var(--success);
        font-size: .78rem;
        font-weight: 800;
        margin-bottom: 18px;
    }

    .iqr-frame {
        position: relative;
        padding: 18px;
        border-radius: 24px;
        background:
            radial-gradient(circle at top left, rgba(14,124,107,.12), transparent 45%),
            #fff;
        border: 1px solid var(--line);
        box-shadow: 0 18px 40px rgba(15,23,42,.08);
        cursor: pointer;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .iqr-frame:hover {
        transform: translateY(-3px);
        box-shadow: 0 24px 50px rgba(15,23,42,.12);
    }

    .iqr-frame img {
        width: min(280px, 70vw);
        height: min(280px, 70vw);
        object-fit: contain;
        display: block;
        background: #fff;
        border-radius: 12px;
    }

    .iqr-hint {
        margin-top: 14px;
        color: var(--muted);
        font-size: .86rem;
    }

    .iqr-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: center;
        margin-top: 22px;
        width: 100%;
    }

    .iqr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 16px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: #fff;
        color: var(--ink);
        font: inherit;
        font-size: .9rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        transition: .18s ease;
    }

    .iqr-btn:hover {
        border-color: var(--accent);
        color: var(--accent);
        transform: translateY(-1px);
    }

    .iqr-btn.primary {
        background: linear-gradient(145deg, var(--accent), var(--accent-2));
        border-color: transparent;
        color: #fff;
        box-shadow: 0 10px 24px var(--accent-soft);
    }

    .iqr-btn.primary:hover { color: #fff; }

    .iqr-guide {
        margin-top: 20px;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }

    .iqr-step {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 18px;
    }

    .iqr-step-num {
        width: 28px;
        height: 28px;
        border-radius: 9px;
        display: grid;
        place-items: center;
        background: var(--accent-soft);
        color: var(--accent);
        font-weight: 800;
        font-size: .85rem;
        margin-bottom: 10px;
    }

    .iqr-step h3 {
        font-size: .98rem;
        margin: 0 0 6px;
        font-weight: 800;
    }

    .iqr-step p {
        margin: 0;
        color: var(--muted);
        font-size: .86rem;
        line-height: 1.45;
    }

    .iqr-empty {
        padding: 56px 28px;
        text-align: center;
    }

    .iqr-empty-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 16px;
        border-radius: 20px;
        display: grid;
        place-items: center;
        background: var(--accent-soft);
        color: var(--accent);
        font-size: 1.6rem;
    }

    .iqr-modal {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(15,23,42,.72);
        backdrop-filter: blur(6px);
    }

    .iqr-modal.open { display: flex; }

    .iqr-modal-card {
        width: min(440px, 100%);
        background: #fff;
        border-radius: 22px;
        overflow: hidden;
        box-shadow: 0 30px 80px rgba(0,0,0,.3);
        animation: iqrRise .3s ease both;
    }

    .iqr-modal-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 18px;
        border-bottom: 1px solid var(--line);
    }

    .iqr-modal-head h3 {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
    }

    .iqr-modal-close {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        border: 1px solid var(--line);
        background: #fff;
        cursor: pointer;
        display: grid;
        place-items: center;
    }

    .iqr-modal-body {
        padding: 24px;
        text-align: center;
    }

    .iqr-modal-body img {
        width: min(320px, 80vw);
        height: auto;
        margin: 0 auto 14px;
    }

    .iqr-modal-foot {
        display: flex;
        gap: 10px;
        justify-content: flex-end;
        padding: 14px 18px;
        border-top: 1px solid var(--line);
        background: #f8fafc;
    }

    @keyframes iqrRise {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 860px) {
        .iqr-hero,
        .iqr-guide,
        .iqr-stats { grid-template-columns: 1fr; }
    }

    @media print {
        body * { visibility: hidden; }
        .iqr-print, .iqr-print * { visibility: visible; }
        .iqr-print {
            position: absolute;
            left: 50%;
            top: 40px;
            transform: translateX(-50%);
            text-align: center;
        }
    }
</style>

<div class="iqr">
    @if($hasQr)
        <div class="iqr-hero">
            <section class="iqr-panel iqr-intro">
                <div class="iqr-kicker">Attendance QR</div>
                <h1>Your scan code</h1>
                <p>Display this QR at check-in so staff can record your attendance instantly.</p>

                <div class="iqr-profile">
                    <div class="iqr-avatar">
                        @if($user->profile_image)
                            <img src="{{ asset('storage/' . ltrim($user->profile_image, '/')) }}" alt="">
                        @else
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        @endif
                    </div>
                    <div>
                        <strong>{{ $user->name }}</strong>
                        <span>{{ $user->email }}</span>
                    </div>
                </div>

                <div class="iqr-stats">
                    <div class="iqr-stat">
                        <strong>{{ $todayScans ?? 0 }}</strong>
                        <span>Today</span>
                    </div>
                    <div class="iqr-stat">
                        <strong>{{ $totalScans ?? 0 }}</strong>
                        <span>All time</span>
                    </div>
                    <div class="iqr-stat">
                        <strong>{{ $lastScan ? $lastScan->created_at->format('M j') : '—' }}</strong>
                        <span>Last scan</span>
                    </div>
                </div>
            </section>

            <section class="iqr-panel iqr-code-wrap">
                <div class="iqr-badge">
                    <i class="ri-checkbox-circle-fill"></i>
                    Active attendance code
                </div>

                <div class="iqr-frame" onclick="openQRModal()" title="Enlarge QR">
                    <img id="qrImage" src="{{ $qrUrl }}" alt="Instructor attendance QR code">
                </div>
                <p class="iqr-hint">Tap the code to enlarge · Keep it visible while scanning</p>

                <div class="iqr-actions">
                    <button type="button" class="iqr-btn primary" onclick="openQRModal()">
                        <i class="ri-fullscreen-line"></i> Enlarge
                    </button>
                    <button type="button" class="iqr-btn" onclick="downloadQRCode()">
                        <i class="ri-download-2-line"></i> Download
                    </button>
                    <button type="button" class="iqr-btn" onclick="printQRCode()">
                        <i class="ri-printer-line"></i> Print
                    </button>
                    <a href="{{ route('instructor.qr', ['regenerate' => 1]) }}"
                       class="iqr-btn"
                       onclick="return confirmRegenerate(event)">
                        <i class="ri-refresh-line"></i> Regenerate
                    </a>
                </div>
            </section>
        </div>

        <div class="iqr-guide">
            <article class="iqr-step">
                <div class="iqr-step-num">1</div>
                <h3>Open this page</h3>
                <p>Bring up your QR on phone or desktop before check-in starts.</p>
            </article>
            <article class="iqr-step">
                <div class="iqr-step-num">2</div>
                <h3>Show the code</h3>
                <p>Let the scanner operator scan your code with the attendance scanner.</p>
            </article>
            <article class="iqr-step">
                <div class="iqr-step-num">3</div>
                <h3>You're marked present</h3>
                <p>Successful scans appear in your attendance history right away.</p>
            </article>
        </div>

        <div class="iqr-print" style="display:none;">
            <h2>{{ $user->name }}</h2>
            <p>Instructor Attendance QR</p>
            <img src="{{ $qrUrl }}" alt="QR" style="width:280px;height:280px;margin:20px auto;">
            <p>{{ $user->email }}</p>
        </div>
    @else
        <section class="iqr-panel iqr-empty">
            <div class="iqr-empty-icon"><i class="ri-qr-code-line"></i></div>
            <h2 style="font-family:'Fraunces',serif;margin:0 0 8px;">No QR code yet</h2>
            <p style="color:var(--muted);margin:0 0 18px;">Generate your attendance QR to start checking in.</p>
            <a href="{{ route('instructor.qr', ['regenerate' => 1]) }}" class="iqr-btn primary">
                <i class="ri-add-line"></i> Generate QR code
            </a>
        </section>
    @endif
</div>

@if($hasQr)
<div class="iqr-modal" id="qrModal" role="dialog" aria-modal="true" aria-labelledby="qrModalTitle">
    <div class="iqr-modal-card">
        <div class="iqr-modal-head">
            <h3 id="qrModalTitle">Attendance QR</h3>
            <button type="button" class="iqr-modal-close" onclick="closeQRModal()" aria-label="Close">
                <i class="ri-close-line"></i>
            </button>
        </div>
        <div class="iqr-modal-body">
            <img src="{{ $qrUrl }}" alt="Instructor QR Code">
            <strong>{{ $user->name }}</strong>
            <div style="color:var(--muted);font-size:.86rem;margin-top:4px;">{{ $user->email }}</div>
        </div>
        <div class="iqr-modal-foot">
            <button type="button" class="iqr-btn" onclick="closeQRModal()">Close</button>
            <button type="button" class="iqr-btn primary" onclick="downloadQRCode()">Download</button>
        </div>
    </div>
</div>
@endif

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
@if(session('success'))
document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
        icon: 'success',
        title: 'Success',
        text: @json(session('success')),
        timer: 2200,
        showConfirmButton: false,
        confirmButtonColor: '#0e7c6b'
    });
});
@endif

function openQRModal() {
    const modal = document.getElementById('qrModal');
    if (!modal) return;
    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeQRModal() {
    const modal = document.getElementById('qrModal');
    if (!modal) return;
    modal.classList.remove('open');
    document.body.style.overflow = '';
}

function downloadQRCode() {
    const href = @json($qrUrl);
    if (!href) return;
    const link = document.createElement('a');
    link.href = href;
    link.download = 'instructor-qr-{{ $user->id }}.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    if (window.Swal) {
        Swal.fire({
            icon: 'success',
            title: 'Download started',
            text: 'Your QR code image is downloading.',
            timer: 1800,
            showConfirmButton: false,
            confirmButtonColor: '#0e7c6b'
        });
    }
}

function printQRCode() {
    window.print();
}

function confirmRegenerate(event) {
    event.preventDefault();
    const href = event.currentTarget.href;

    if (!window.Swal) {
        if (confirm('Regenerate your QR code? The old code will stop working.')) {
            window.location.href = href;
        }
        return false;
    }

    Swal.fire({
        icon: 'warning',
        title: 'Regenerate QR code?',
        text: 'The previous code will stop working for attendance scans.',
        showCancelButton: true,
        confirmButtonText: 'Regenerate',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#0e7c6b',
        cancelButtonColor: '#94a3b8'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = href;
    });

    return false;
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeQRModal();
});

document.getElementById('qrModal')?.addEventListener('click', (e) => {
    if (e.target.id === 'qrModal') closeQRModal();
});
</script>
@endsection
