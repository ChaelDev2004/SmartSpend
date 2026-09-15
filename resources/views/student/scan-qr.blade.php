@extends('layouts.student')

@section('title', 'Join Class')

@section('content')
<style>
.sc-page {
    max-width: 720px;
    margin: 0 auto;
    animation: scIn .4s ease both;
}
@keyframes scIn { from { opacity:0; transform:translateY(8px);} to { opacity:1; transform:none;} }
.sc-hero {
    background: linear-gradient(145deg, #12141c, #1d2450 70%);
    color: #fff;
    border-radius: 22px;
    padding: 1.5rem 1.6rem;
    margin-bottom: 1rem;
    position: relative;
    overflow: hidden;
    box-shadow: var(--shadow-md);
}
.sc-hero::after {
    content:'';
    position:absolute;
    width:180px;height:180px;border-radius:50%;
    right:-40px;top:-50px;
    background:radial-gradient(circle, rgba(92,110,248,.5), transparent 70%);
}
.sc-hero h1 {
    font-family:'Syne',sans-serif;
    font-size:clamp(1.4rem,3vw,1.75rem);
    font-weight:800;
    letter-spacing:-.03em;
    margin:0 0 .35rem;
    position:relative;z-index:1;
}
.sc-hero p {
    margin:0;
    color:rgba(255,255,255,.7);
    font-size:.92rem;
    position:relative;z-index:1;
    max-width:42ch;
}
.sc-panel {
    background:var(--white);
    border:1.5px solid var(--border);
    border-radius:20px;
    padding:1.25rem;
    box-shadow:var(--shadow-sm);
}
.sc-reader-wrap {
    border-radius:16px;
    overflow:hidden;
    border:1.5px dashed var(--accent-mid);
    background:linear-gradient(180deg,#f8f9ff,#fff);
    min-height:280px;
    display:flex;
    align-items:center;
    justify-content:center;
}
#reader { width:100%; }
.sc-status {
    margin-top:.9rem;
    text-align:center;
    font-weight:600;
    font-size:.9rem;
    color:var(--accent-deep);
    min-height:1.4em;
}
.sc-hint {
    margin-top:1rem;
    display:grid;
    gap:.55rem;
}
.sc-hint-item {
    display:flex;
    gap:.7rem;
    align-items:flex-start;
    padding:.7rem .8rem;
    border-radius:12px;
    background:var(--accent-soft);
    color:var(--ink-soft);
    font-size:.84rem;
}
.sc-hint-item i { color:var(--accent); margin-top:.15rem; }
.sc-alt {
    margin-top:1rem;
    text-align:center;
}
.sc-alt a {
    color:var(--accent);
    font-weight:600;
    text-decoration:none;
}
.sc-alt a:hover { color:var(--accent-deep); }
</style>

<div class="sc-page">
    <div class="sc-hero">
        <h1>Scan class QR</h1>
        <p>Point your camera at the instructor’s class QR to join instantly.</p>
    </div>

    <div class="sc-panel">
        <div class="sc-reader-wrap">
            <div id="reader"></div>
        </div>
        <p class="sc-status" id="scanStatus">Ready to scan</p>

        <div class="sc-hint">
            <div class="sc-hint-item">
                <i class="fas fa-lightbulb"></i>
                <span>Allow camera access when prompted. Use the rear camera for best results.</span>
            </div>
            <div class="sc-hint-item">
                <i class="fas fa-keyboard"></i>
                <span>No camera? Join with a class code from My Classes instead.</span>
            </div>
        </div>

        <div class="sc-alt">
            <a href="{{ route('student.class.list') }}">← Back to My Classes</a>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
let hasScanned = false;
const scanner = new Html5Qrcode('reader');
const statusEl = document.getElementById('scanStatus');

function resolveJoinTarget(raw) {
    const value = (raw || '').trim();
    if (/^https?:\/\//i.test(value)) return value;
    if (/^[A-Za-z0-9]{4,20}$/.test(value)) {
        return `{{ url('/student/join/qr') }}/${value.toUpperCase()}`;
    }
    return null;
}

scanner.start(
    { facingMode: 'environment' },
    {
        fps: 10,
        // Keep the scan box inside the viewfinder on narrow phones
        qrbox: (viewfinderWidth, viewfinderHeight) => {
            const size = Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.75);
            return { width: size, height: size };
        },
    },
    qrCodeMessage => {
        if (hasScanned) return;
        const target = resolveJoinTarget(qrCodeMessage);
        if (!target) {
            statusEl.textContent = 'Unrecognized QR. Try again.';
            return;
        }
        hasScanned = true;
        statusEl.textContent = 'QR recognized. Joining class…';
        scanner.stop().finally(() => { window.location.href = target; });
    },
    () => {}
).catch(() => {
    statusEl.textContent = 'Camera unavailable. Use a class code instead.';
});
</script>
@endpush
@endsection
