{{-- resources/views/working/pages/index.blade.php --}}
@extends('layouts.working')

@section('title', 'Pages')

@section('breadcrumb')
    <span class="sep">/</span>
    <span class="current">Pages</span>
@endsection

@section('page-title', 'Smart Advertising Platform')
@section('page-description', 'Advertisers, publishers, content and events — everything ' . config('app.name', 'SmartSpend') . ' offers, in one place.')

@section('page-actions')
    @if($franchiseOpen ?? false)
    <a href="{{ route('working.franchise.apply') }}" class="btn btn-primary">
        <i class="fas fa-rocket" aria-hidden="true"></i> Start
    </a>
    @endif
@endsection

@section('content')
<style>
    /* ==========================================================
       working/pages/index — every rule scoped behind .wpi-
       Never redefine layout tokens, never style bare elements.
    ========================================================== */

    /* The layout clips .content-card with overflow:hidden, which kills
       position:sticky for the in-page section nav. Swap to clip on this
       page only — it still rounds the corners but creates no scrollport. */
    body:has(.wpi-page) .content-card { overflow: clip; }

    .wpi-page {
        display: flex;
        flex-direction: column;
        gap: 3.5rem;
        min-width: 0;
    }

    .wpi-page img { max-width: 100%; }

    .wpi-reveal { transition: opacity 0.5s var(--ease), transform 0.5s var(--ease); }

    /* ── Hero ─────────────────────────────────────────────── */
    .wpi-hero {
        position: relative;
        overflow: hidden;
        border-radius: var(--radius-xl);
        padding: clamp(2rem, 5vw, 3.5rem);
        color: var(--white);
        background:
            linear-gradient(135deg, rgba(13,15,26,0.92) 0%, rgba(255,85,51,0.78) 100%),
            url('https://images.unsplash.com/photo-1557804506-669a67965ba0?ixlib=rb-4.0.3&auto=format&fit=crop&w=1600&q=80') center/cover no-repeat;
    }

    .wpi-hero-inner { position: relative; z-index: 1; max-width: 46rem; }

    .wpi-hero-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: rgba(255,255,255,0.16);
        border: 1px solid rgba(255,255,255,0.28);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        border-radius: var(--radius-pill);
        padding: 0.4rem 1rem;
        font-size: 0.78rem;
        font-weight: 600;
        letter-spacing: 0.3px;
    }

    .wpi-hero-title {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        letter-spacing: -1px;
        font-size: clamp(1.9rem, 5.5vw, 3rem);
        line-height: 1.08;
        margin: 1.25rem 0 0.85rem;
    }

    .wpi-hero-text {
        font-size: clamp(0.95rem, 2vw, 1.08rem);
        line-height: 1.7;
        color: rgba(255,255,255,0.9);
        margin-bottom: 1.75rem;
    }

    .wpi-hero-cta {
        display: inline-flex;
        align-items: center;
        gap: 0.6rem;
        background: var(--white);
        color: var(--ink);
        font-family: 'DM Sans', sans-serif;
        font-weight: 700;
        font-size: 0.95rem;
        padding: 0.85rem 1.75rem;
        border: none;
        border-radius: var(--radius-pill);
        text-decoration: none;
        box-shadow: var(--shadow-md);
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease);
    }

    .wpi-hero-cta:hover { transform: translateY(-2px); box-shadow: var(--shadow-lg); color: var(--ink); }

    .wpi-hero-identity {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem 0.9rem;
        margin-top: 1.75rem;
        padding-top: 1.5rem;
        border-top: 1px solid rgba(255,255,255,0.2);
        font-size: 0.83rem;
        color: rgba(255,255,255,0.8);
        min-width: 0;
    }

    .wpi-hero-identity strong { color: var(--white); font-weight: 600; }

    .wpi-hero-identity .wpi-id-mail {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 100%;
    }

    .wpi-hero-avatar {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: 50%;
        background: rgba(255,255,255,0.18);
        border: 1px solid rgba(255,255,255,0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.8rem;
        color: var(--white);
    }

    /* ── In-page section nav ──────────────────────────────── */
    .wpi-nav {
        position: sticky;
        top: calc(var(--nav-h) + 0.5rem);
        z-index: 20;
        display: flex;
        gap: 0.4rem;
        overflow-x: auto;
        padding: 0.45rem;
        background: rgba(255,255,255,0.9);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border: 1px solid var(--border);
        border-radius: var(--radius-pill);
        box-shadow: var(--shadow-sm);
        scrollbar-width: none;
    }

    .wpi-nav::-webkit-scrollbar { display: none; }

    .wpi-nav-link {
        flex: 0 0 auto;
        padding: 0.5rem 1rem;
        border-radius: var(--radius-pill);
        font-size: 0.83rem;
        font-weight: 600;
        color: var(--text-secondary);
        text-decoration: none;
        white-space: nowrap;
        transition: all 0.2s var(--ease);
    }

    .wpi-nav-link:hover { background: var(--surface); color: var(--ink); }
    .wpi-nav-link.is-active { background: var(--ink); color: var(--white); }

    /* ── Sections ─────────────────────────────────────────── */
    .wpi-section { scroll-margin-top: calc(var(--nav-h) + 5rem); }

    .wpi-section-head { margin-bottom: 2rem; }

    .wpi-eyebrow {
        display: block;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 1.2px;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 0.5rem;
    }

    .wpi-section-title {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        letter-spacing: -0.5px;
        font-size: clamp(1.4rem, 3vw, 1.85rem);
        color: var(--ink);
        margin: 0 0 0.5rem;
    }

    .wpi-section-sub {
        font-size: 0.95rem;
        color: var(--text-secondary);
        line-height: 1.65;
        margin: 0;
        max-width: 44rem;
    }

    .wpi-section-head-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1rem;
    }

    .wpi-subheading {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        letter-spacing: -0.3px;
        font-size: 1.15rem;
        color: var(--ink);
        margin: 2.5rem 0 1.5rem;
    }

    .wpi-subheading.is-muted { color: var(--text-secondary); }
    .wpi-subheading i { color: var(--accent); font-size: 0.95rem; }
    .wpi-subheading.is-muted i { color: var(--text-muted); }

    /* ── Generic grids ────────────────────────────────────── */
    .wpi-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(260px, 100%), 1fr));
        gap: 1.25rem;
    }

    .wpi-grid-sm {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(150px, 100%), 1fr));
        gap: 1rem;
    }

    /* ── Feature card (advertisers) ───────────────────────── */
    .wpi-card {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.75rem;
        box-shadow: var(--shadow-xs);
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease), border-color 0.25s var(--ease);
        min-width: 0;
    }

    .wpi-card:hover {
        transform: translateY(-4px);
        box-shadow: var(--shadow-md);
        border-color: var(--border-strong);
    }

    .wpi-card-icon {
        width: 64px;
        height: 64px;
        border-radius: var(--radius-md);
        background: var(--surface);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.25rem;
    }

    .wpi-card-icon svg { width: 36px; height: 36px; transition: transform 0.3s var(--ease); }
    .wpi-card:hover .wpi-card-icon svg { transform: scale(1.08) rotate(4deg); }

    .wpi-card-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.05rem;
        letter-spacing: -0.3px;
        color: var(--ink);
        margin: 0 0 0.5rem;
    }

    .wpi-card-text { font-size: 0.9rem; color: var(--text-secondary); line-height: 1.65; margin: 0; }

    /* ── Ad / content card ────────────────────────────────── */
    .wpi-ad-card {
        display: flex;
        flex-direction: column;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
        box-shadow: var(--shadow-xs);
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease);
        min-width: 0;
    }

    .wpi-ad-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }

    .wpi-ad-thumb {
        position: relative;
        aspect-ratio: 16 / 9;
        overflow: hidden;
        background: var(--surface-2);
    }

    .wpi-ad-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.5s var(--ease); }
    .wpi-ad-card:hover .wpi-ad-thumb img { transform: scale(1.06); }

    .wpi-ad-placeholder {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: rgba(255,255,255,0.7);
        background: linear-gradient(135deg, var(--ink) 0%, var(--ink-soft) 100%);
    }

    .wpi-ad-badge {
        position: absolute;
        top: 0.75rem;
        right: 0.75rem;
        z-index: 2;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.7rem;
        border-radius: var(--radius-pill);
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        background: var(--white);
        color: var(--ink);
        box-shadow: var(--shadow-xs);
    }

    .wpi-ad-badge.is-image { background: var(--accent-3); color: var(--white); }
    .wpi-ad-badge.is-video { background: var(--accent); color: var(--white); }
    .wpi-ad-badge.is-pdf   { background: var(--accent-2); color: var(--ink); }
    .wpi-ad-badge.is-text  { background: var(--ink); color: var(--white); }

    .wpi-ad-play {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) scale(0.85);
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: rgba(255,255,255,0.92);
        color: var(--accent);
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        z-index: 2;
        transition: all 0.3s var(--ease);
    }

    .wpi-ad-card:hover .wpi-ad-play { opacity: 1; transform: translate(-50%, -50%) scale(1); }

    .wpi-ad-cat {
        position: absolute;
        bottom: 0.75rem;
        left: 0.75rem;
        z-index: 2;
        max-width: calc(100% - 1.5rem);
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.7rem;
        border-radius: var(--radius-pill);
        background: rgba(13,15,26,0.72);
        color: var(--white);
        font-size: 0.7rem;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wpi-ad-body { display: flex; flex-direction: column; flex: 1; padding: 1.25rem; min-width: 0; }

    .wpi-ad-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        line-height: 1.35;
        letter-spacing: -0.2px;
        color: var(--ink);
        margin: 0 0 0.5rem;
        overflow-wrap: anywhere;
    }

    .wpi-ad-excerpt {
        font-size: 0.87rem;
        color: var(--text-secondary);
        line-height: 1.6;
        margin: 0 0 1rem;
        overflow-wrap: anywhere;
    }

    .wpi-ad-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        margin-top: auto;
        padding-top: 0.85rem;
        border-top: 1px solid var(--border);
        font-size: 0.78rem;
        color: var(--text-muted);
        min-width: 0;
    }

    .wpi-ad-author {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .wpi-ad-author i { color: var(--accent); }
    .wpi-ad-stats { display: inline-flex; gap: 0.85rem; flex-shrink: 0; }
    .wpi-ad-stats span { display: inline-flex; align-items: center; gap: 0.3rem; }

    .wpi-ad-link {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        margin-top: 0.85rem;
        padding: 0.6rem 1rem;
        border-radius: var(--radius-md);
        background: var(--surface);
        color: var(--text-primary);
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s var(--ease);
    }

    .wpi-ad-link:hover { background: var(--ink); color: var(--white); }

    /* ── "View all" link ──────────────────────────────────── */
    .wpi-link-more {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        margin-top: 1.75rem;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--accent);
        text-decoration: none;
        transition: gap 0.2s var(--ease), color 0.2s var(--ease);
    }

    .wpi-link-more:hover { gap: 0.75rem; color: var(--ink); }

    .wpi-note {
        display: flex;
        align-items: flex-start;
        gap: 0.6rem;
        margin-top: 1.5rem;
        padding: 0.9rem 1.1rem;
        border-radius: var(--radius-md);
        background: var(--surface);
        font-size: 0.85rem;
        color: var(--text-secondary);
    }

    .wpi-note i { color: var(--accent); margin-top: 0.2rem; }

    /* ── Publishers ───────────────────────────────────────── */
    .wpi-pub {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(300px, 100%), 1fr));
        gap: 2rem;
        align-items: center;
        padding: clamp(1.5rem, 4vw, 2.25rem);
        border: 1px solid var(--border);
        border-radius: var(--radius-xl);
        background: linear-gradient(135deg, var(--surface) 0%, var(--surface-2) 100%);
    }

    .wpi-pub-img {
        width: 100%;
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        display: block;
    }

    .wpi-pub-body { min-width: 0; }

    .wpi-features {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(130px, 100%), 1fr));
        gap: 0.85rem;
        margin: 1.75rem 0;
    }

    .wpi-feature {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        padding: 1.15rem 0.85rem;
        text-align: center;
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease);
        min-width: 0;
    }

    .wpi-feature:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); }

    .wpi-feature-icon {
        width: 44px;
        height: 44px;
        margin: 0 auto 0.75rem;
        border-radius: var(--radius-md);
        background: var(--surface);
        color: var(--accent);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.05rem;
    }

    .wpi-feature-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.88rem;
        color: var(--ink);
        margin: 0;
    }

    .wpi-btn-action {
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.75rem 1.6rem;
        border-radius: var(--radius-pill);
        background: var(--ink);
        color: var(--white);
        font-weight: 600;
        font-size: 0.9rem;
        text-decoration: none;
        transition: all 0.2s var(--ease);
    }

    .wpi-btn-action:hover { background: var(--ink-soft); color: var(--white); transform: translateY(-2px); box-shadow: var(--shadow-md); }

    /* ── FAQ ──────────────────────────────────────────────── */
    .wpi-faq { display: flex; flex-direction: column; gap: 0.75rem; }

    .wpi-faq-item {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        overflow: hidden;
        transition: border-color 0.2s var(--ease), box-shadow 0.2s var(--ease);
    }

    .wpi-faq-item.is-active { border-color: var(--border-strong); box-shadow: var(--shadow-sm); }

    .wpi-faq-q {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1.1rem 1.35rem;
        background: transparent;
        border: none;
        text-align: left;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--ink);
        cursor: pointer;
        transition: background 0.2s var(--ease);
    }

    .wpi-faq-q:hover { background: var(--surface); }
    .wpi-faq-q:focus-visible { outline: 2px solid var(--accent); outline-offset: -2px; }

    .wpi-faq-icon { flex-shrink: 0; color: var(--accent); font-size: 0.85rem; transition: transform 0.3s var(--ease); }
    .wpi-faq-item.is-active .wpi-faq-icon { transform: rotate(180deg); }

    .wpi-faq-a { max-height: 0; overflow: hidden; transition: max-height 0.4s var(--ease); }

    .wpi-faq-a-inner {
        padding: 0 1.35rem 1.25rem;
        font-size: 0.89rem;
        color: var(--text-secondary);
        line-height: 1.7;
        overflow-wrap: anywhere;
    }

    /* ── Events timeline ──────────────────────────────────── */
    .wpi-timeline { position: relative; padding-left: 1.75rem; }

    .wpi-timeline::before {
        content: '';
        position: absolute;
        left: 5px;
        top: 0.5rem;
        bottom: 0.5rem;
        width: 2px;
        background: linear-gradient(to bottom, var(--accent), var(--accent-3));
        border-radius: 2px;
    }

    .wpi-tl-item {
        position: relative;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        margin-bottom: 1.25rem;
        box-shadow: var(--shadow-xs);
        transition: transform 0.25s var(--ease), box-shadow 0.25s var(--ease);
        min-width: 0;
    }

    .wpi-tl-item:hover { transform: translateX(4px); box-shadow: var(--shadow-md); }
    .wpi-tl-item.is-past { opacity: 0.88; }

    .wpi-tl-item::before {
        content: '';
        position: absolute;
        left: calc(-1.75rem + 1px);
        top: 1.75rem;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--accent);
        border: 2px solid var(--white);
        box-shadow: 0 0 0 3px rgba(255,85,51,0.18);
    }

    .wpi-tl-item.is-past::before { background: var(--text-muted); box-shadow: 0 0 0 3px rgba(146,149,168,0.2); }

    .wpi-tl-media {
        position: relative;
        margin-bottom: 1.25rem;
        border-radius: var(--radius-md);
        overflow: hidden;
    }

    .wpi-tl-img {
        width: 100%;
        height: clamp(150px, 28vw, 220px);
        object-fit: cover;
        display: block;
        transition: transform 0.4s var(--ease);
    }

    .wpi-tl-media:hover .wpi-tl-img { transform: scale(1.04); }
    .wpi-tl-item.is-past .wpi-tl-img { filter: grayscale(35%); }

    .wpi-tl-flag {
        position: absolute;
        top: 0.65rem;
        right: 0.65rem;
        padding: 0.3rem 0.7rem;
        border-radius: var(--radius-pill);
        background: rgba(13,15,26,0.72);
        color: var(--white);
        font-size: 0.72rem;
        font-weight: 600;
    }

    .wpi-tl-date {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--accent);
        margin-bottom: 0.75rem;
    }

    .wpi-tl-item.is-past .wpi-tl-date { color: var(--text-secondary); }
    .wpi-tl-time { color: var(--text-secondary); font-weight: 500; }

    .wpi-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.2rem 0.65rem;
        border-radius: var(--radius-pill);
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.2px;
    }

    .wpi-chip.is-upcoming { background: rgba(0,195,163,0.14); color: #00806b; }
    .wpi-chip.is-past     { background: rgba(255,85,51,0.12); color: #b02f14; }
    .wpi-chip.is-type     { background: var(--surface-2); color: var(--text-secondary); }

    .wpi-tl-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.15rem;
        letter-spacing: -0.3px;
        margin: 0 0 0.6rem;
        overflow-wrap: anywhere;
    }

    .wpi-tl-title a { color: var(--ink); text-decoration: none; transition: color 0.2s var(--ease); }
    .wpi-tl-title a:hover { color: var(--accent); }

    .wpi-tl-loc {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        font-size: 0.87rem;
        color: var(--text-secondary);
        margin-bottom: 0.6rem;
        overflow-wrap: anywhere;
    }

    .wpi-tl-loc i { color: var(--accent); flex-shrink: 0; }
    .wpi-tl-item.is-past .wpi-tl-loc i { color: var(--text-muted); }

    .wpi-tl-desc {
        font-size: 0.89rem;
        color: var(--text-secondary);
        line-height: 1.7;
        margin: 0.75rem 0 0;
        overflow-wrap: anywhere;
    }

    .wpi-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(120px, 100%), 1fr));
        gap: 0.75rem;
        margin: 1.25rem 0;
        padding: 1rem;
        background: var(--surface);
        border-radius: var(--radius-md);
    }

    .wpi-stat { text-align: center; min-width: 0; }
    .wpi-stat i { display: block; font-size: 1rem; color: var(--accent); margin-bottom: 0.4rem; }
    .wpi-tl-item.is-past .wpi-stat i { color: var(--text-muted); }
    .wpi-stat-label { font-size: 0.75rem; color: var(--text-muted); }
    .wpi-stat-value { font-size: 0.9rem; font-weight: 700; color: var(--ink); overflow-wrap: anywhere; }

    .wpi-organizer {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid var(--border);
        min-width: 0;
    }

    .wpi-avatar {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--ink), var(--ink-soft));
        color: var(--white);
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.85rem;
    }

    .wpi-tl-item.is-past .wpi-avatar { background: var(--surface-2); color: var(--text-secondary); }
    .wpi-organizer-label { font-size: 0.75rem; color: var(--text-muted); }
    .wpi-organizer-name { font-size: 0.88rem; font-weight: 600; color: var(--ink); overflow-wrap: anywhere; }

    .wpi-actions { display: flex; flex-wrap: wrap; gap: 0.6rem; margin-top: 1.25rem; }

    .wpi-btn-ghost,
    .wpi-btn-solid {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.6rem 1.15rem;
        border-radius: var(--radius-md);
        font-family: 'DM Sans', sans-serif;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        border: 1.5px solid transparent;
        cursor: pointer;
        transition: all 0.2s var(--ease);
    }

    .wpi-btn-ghost { background: var(--white); color: var(--text-secondary); border-color: var(--border-strong); }
    .wpi-btn-ghost:hover { border-color: var(--ink); color: var(--ink); background: var(--surface); }

    .wpi-btn-solid { background: var(--ink); color: var(--white); }
    .wpi-btn-solid:hover { background: var(--ink-soft); color: var(--white); transform: translateY(-2px); }

    .wpi-btn-solid.is-done { background: rgba(0,195,163,0.15); color: #00806b; cursor: default; }
    .wpi-btn-solid.is-done:hover { transform: none; background: rgba(0,195,163,0.15); color: #00806b; }
    .wpi-btn-ghost.is-disabled { opacity: 0.55; cursor: not-allowed; }
    .wpi-btn-ghost.is-disabled:hover { border-color: var(--border-strong); color: var(--text-secondary); background: var(--white); }

    /* ── Empty states ─────────────────────────────────────── */
    .wpi-empty {
        text-align: center;
        padding: 3rem 1.5rem;
        border: 1px dashed var(--border-strong);
        border-radius: var(--radius-lg);
        background: var(--surface);
    }

    .wpi-empty-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 1.15rem;
        border-radius: 50%;
        background: var(--surface-2);
        color: var(--text-muted);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
    }

    .wpi-empty-title {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1.05rem;
        color: var(--ink);
        margin: 0 0 0.4rem;
    }

    .wpi-empty-text {
        font-size: 0.88rem;
        color: var(--text-secondary);
        margin: 0 auto 1.25rem;
        max-width: 30rem;
        line-height: 1.65;
    }

    /* ── Closing CTA ──────────────────────────────────────── */
    .wpi-cta {
        text-align: center;
        padding: clamp(2rem, 5vw, 3rem) clamp(1.25rem, 4vw, 2.5rem);
        border-radius: var(--radius-xl);
        background: linear-gradient(135deg, var(--ink) 0%, var(--ink-soft) 100%);
        color: var(--white);
    }

    .wpi-cta-title {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        letter-spacing: -0.6px;
        font-size: clamp(1.4rem, 4vw, 2rem);
        margin: 0 0 0.6rem;
    }

    .wpi-cta-text { color: rgba(255,255,255,0.75); font-size: 0.95rem; margin: 0 0 1.75rem; }

    .wpi-cta-links {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 0.5rem 1.75rem;
        margin-top: 2rem;
        padding-top: 1.5rem;
        border-top: 1px solid rgba(255,255,255,0.15);
    }

    .wpi-cta-links a {
        color: rgba(255,255,255,0.72);
        font-size: 0.85rem;
        text-decoration: none;
        transition: color 0.2s var(--ease);
    }

    .wpi-cta-links a:hover { color: var(--white); }

    @media (max-width: 575.98px) {
        .wpi-page { gap: 2.5rem; }
        .wpi-nav { border-radius: var(--radius-md); }
        .wpi-timeline { padding-left: 1.25rem; }
        .wpi-tl-item::before { left: calc(-1.25rem + 2px); }
        .wpi-actions > * { flex: 1 1 100%; justify-content: center; }
    }
</style>

<div class="wpi-page">

    {{-- ══════════════ HERO ══════════════ --}}
    <section class="wpi-hero" aria-labelledby="wpi-hero-title">
        <div class="wpi-hero-inner">
            <span class="wpi-hero-badge">
                <i class="fas fa-bolt" aria-hidden="true"></i> The #1 Advertising Network
            </span>
            <h2 class="wpi-hero-title" id="wpi-hero-title">Global Traffic Source</h2>
            <p class="wpi-hero-text">
                Get high-quality traffic and reach millions of users daily with our intelligent advertising platform.
            </p>
            <a href="#content" class="wpi-hero-cta">
                <i class="fas fa-play-circle" aria-hidden="true"></i> Get started
            </a>

            <div class="wpi-hero-identity">
                <span class="wpi-hero-avatar" aria-hidden="true">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</span>
                <span>Signed in as <strong>{{ Auth::user()->name }}</strong></span>
                <span class="wpi-chip is-type">
                    @if(Auth::user()->role === 'working')
                        Working User
                    @elseif(Auth::user()->role === 'super_admin')
                        Administrator
                    @else
                        User
                    @endif
                </span>
                <span class="wpi-id-mail">{{ Auth::user()->email }}</span>
            </div>
        </div>
    </section>

    {{-- ══════════════ SECTION NAV ══════════════ --}}
    <nav class="wpi-nav" id="wpiSectionNav" aria-label="Page sections">
        <a href="#advertisers" class="wpi-nav-link">Advertisers</a>
        <a href="#content" class="wpi-nav-link">Content</a>
        <a href="#publishers" class="wpi-nav-link">Publishers</a>
        <a href="#events" class="wpi-nav-link">Events</a>
        <a href="#faq" class="wpi-nav-link">FAQ</a>
    </nav>

    {{-- ══════════════ ADVERTISERS ══════════════ --}}
    <section class="wpi-section" id="advertisers" aria-labelledby="wpi-advertisers-title">
        <div class="wpi-section-head wpi-reveal">
            <span class="wpi-eyebrow">For advertisers</span>
            <h3 class="wpi-section-title" id="wpi-advertisers-title">Grow campaigns with confidence</h3>
            <p class="wpi-section-sub">Maximize your ROI with our advanced targeting and analytics platform.</p>
        </div>

        <div class="wpi-grid">
            <article class="wpi-card wpi-reveal">
                <div class="wpi-card-icon">
                    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <circle cx="32" cy="32" r="28" stroke="#ff5533" stroke-width="3" stroke-dasharray="4 4"/>
                        <circle cx="32" cy="32" r="20" fill="#00c3a3" opacity="0.3"/>
                        <circle cx="32" cy="32" r="8" fill="#00c3a3"/>
                    </svg>
                </div>
                <h4 class="wpi-card-title">Track conversions and ROI</h4>
                <p class="wpi-card-text">Reach your sales objectives by using our platform's complete tracking capabilities.</p>
            </article>

            <article class="wpi-card wpi-reveal">
                <div class="wpi-card-icon">
                    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <circle cx="32" cy="32" r="24" fill="#ff5533" opacity="0.1"/>
                        <circle cx="32" cy="32" r="18" stroke="#ff5533" stroke-width="3"/>
                        <path d="M32 14 L38 26 L32 32 L26 26 Z" fill="#00c3a3"/>
                    </svg>
                </div>
                <h4 class="wpi-card-title">Most efficient retargeting</h4>
                <p class="wpi-card-text">Don't lose opportunities and retarget leads with our powerful platform.</p>
            </article>

            <article class="wpi-card wpi-reveal">
                <div class="wpi-card-icon">
                    <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <circle cx="32" cy="32" r="24" fill="#00c3a3" opacity="0.2"/>
                        <text x="32" y="42" font-size="28" font-weight="bold" text-anchor="middle" fill="#ff5533">$</text>
                    </svg>
                </div>
                <h4 class="wpi-card-title">Flexible pricing models</h4>
                <p class="wpi-card-text">Select the most appropriate pricing model for your campaigns.</p>
            </article>
        </div>
    </section>

    {{-- ══════════════ CONTENT & ADS ══════════════ --}}
    <section class="wpi-section" id="content" aria-labelledby="wpi-content-title">
        <div class="wpi-section-head wpi-reveal">
            <span class="wpi-eyebrow">Latest content &amp; ads</span>
            <h3 class="wpi-section-title" id="wpi-content-title">Fresh from the community</h3>
            <p class="wpi-section-sub">Discover the latest content and advertisements from our community.</p>
        </div>

        @if(isset($recentAds) && $recentAds->count() > 0)
            <div class="wpi-grid">
                @foreach($recentAds as $ad)
                    <article class="wpi-ad-card wpi-reveal">
                        <div class="wpi-ad-thumb">
                            @php
                                $thumbnail = null;
                                $isVideo = false;

                                if($ad->file_path && in_array(pathinfo($ad->file_path, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                    $thumbnail = \App\Support\FilePreview::storageUrl($ad->file_path);
                                } elseif($ad->type == 'video' && $ad->video_url) {
                                    preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $ad->video_url, $youtubeMatch);
                                    if($youtubeMatch) {
                                        $thumbnail = 'https://img.youtube.com/vi/' . $youtubeMatch[1] . '/mqdefault.jpg';
                                        $isVideo = true;
                                    }
                                }
                            @endphp

                            @if($thumbnail)
                                <img src="{{ $thumbnail }}" alt="Preview of {{ $ad->title }}" loading="lazy">
                                @if($isVideo)
                                    <span class="wpi-ad-play" aria-hidden="true"><i class="fas fa-play"></i></span>
                                @endif
                            @else
                                <div class="wpi-ad-placeholder" role="img" aria-label="No preview available for {{ $ad->title }}">
                                    <i class="fas fa-{{ $ad->type == 'text' ? 'file-alt' : ($ad->type == 'pdf' ? 'file-pdf' : 'file') }}" aria-hidden="true"></i>
                                </div>
                            @endif

                            <span class="wpi-ad-badge is-{{ $ad->type }}">
                                <i class="fas fa-{{ $ad->type == 'image' ? 'image' : ($ad->type == 'video' ? 'video' : ($ad->type == 'pdf' ? 'file-pdf' : 'file-alt')) }}" aria-hidden="true"></i>
                                {{ ucfirst($ad->type) }}
                            </span>

                            @if($ad->category && $ad->category !== 'general')
                                <span class="wpi-ad-cat">
                                    <i class="fas fa-tag" aria-hidden="true"></i> {{ $ad->category }}
                                </span>
                            @endif
                        </div>

                        <div class="wpi-ad-body">
                            <h4 class="wpi-ad-title">{{ Str::limit($ad->title, 50) }}</h4>
                            <p class="wpi-ad-excerpt">{{ Str::limit(strip_tags($ad->body), 100) }}</p>

                            <div class="wpi-ad-meta">
                                <span class="wpi-ad-author">
                                    <i class="fas fa-user-circle" aria-hidden="true"></i>
                                    {{ $ad->creator->name ?? 'Unknown' }}
                                </span>
                                <span class="wpi-ad-stats">
                                    <span title="Views">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                        <span class="visually-hidden">Views:</span> {{ $ad->view_count ?? 0 }}
                                    </span>
                                    <span title="Date">
                                        <i class="fas fa-calendar" aria-hidden="true"></i>
                                        <span class="visually-hidden">Published:</span> {{ $ad->created_at->format('M d') }}
                                    </span>
                                </span>
                            </div>

                            <a href="{{ route('working.ads.show', $ad->id) }}" class="wpi-ad-link">
                                <i class="fas fa-eye" aria-hidden="true"></i> View details
                                <span class="visually-hidden">for {{ $ad->title }}</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <a href="{{ route('working.ads.index') }}" class="wpi-link-more">
                View all content <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
        @else
            <div class="wpi-empty">
                <div class="wpi-empty-icon" aria-hidden="true"><i class="fas fa-newspaper"></i></div>
                <p class="wpi-empty-title">No content published yet</p>
                <p class="wpi-empty-text">Approved ads and articles from the community will appear here as soon as they go live.</p>
                <a href="{{ route('working.ads.index') }}" class="wpi-btn-solid">
                    <i class="fas fa-compass" aria-hidden="true"></i> Browse all content
                </a>
            </div>
        @endif
    </section>

    {{-- ══════════════ PUBLISHERS ══════════════ --}}
    <section class="wpi-section" id="publishers" aria-labelledby="wpi-publishers-title">
        <div class="wpi-pub wpi-reveal">
            <div class="wpi-pub-media">
                <img src="https://images.unsplash.com/photo-1552664730-d307ca884978?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80"
                     alt="A publishing team reviewing campaign performance around a table"
                     class="wpi-pub-img" loading="lazy">
            </div>
            <div class="wpi-pub-body">
                <span class="wpi-eyebrow">For publishers</span>
                <h3 class="wpi-section-title" id="wpi-publishers-title">Become a publisher</h3>
                <p class="wpi-section-sub">Reach optimum revenues while ensuring the best user experience on your site.</p>

                <div class="wpi-features">
                    <div class="wpi-feature">
                        <div class="wpi-feature-icon" aria-hidden="true"><i class="fas fa-gem"></i></div>
                        <p class="wpi-feature-title">Premium Ads</p>
                    </div>
                    <div class="wpi-feature">
                        <div class="wpi-feature-icon" aria-hidden="true"><i class="fas fa-bolt"></i></div>
                        <p class="wpi-feature-title">Easy Integration</p>
                    </div>
                    <div class="wpi-feature">
                        <div class="wpi-feature-icon" aria-hidden="true"><i class="fas fa-chart-line"></i></div>
                        <p class="wpi-feature-title">Revenue Growth</p>
                    </div>
                </div>

                <a href="#" class="wpi-btn-action">
                    <i class="fas fa-rocket" aria-hidden="true"></i> Get started
                </a>
            </div>
        </div>
    </section>

    {{-- ══════════════ FAQ ══════════════ --}}
    <section class="wpi-section" id="faq" aria-labelledby="wpi-faq-title">
        <div class="wpi-section-head wpi-reveal">
            <span class="wpi-eyebrow">Support</span>
            <h3 class="wpi-section-title" id="wpi-faq-title">Frequently asked questions</h3>
            <p class="wpi-section-sub">Everything you need to know about {{ config('app.name', 'SmartSpend') }}.</p>
        </div>

        <div class="wpi-faq">
            @if(isset($faqs) && $faqs->count() > 0)
                @foreach($faqs as $faq)
                    <div class="wpi-faq-item wpi-reveal">
                        <button type="button" class="wpi-faq-q" aria-expanded="false" aria-controls="wpi-faq-a-{{ $faq->id }}">
                            <span>{{ $faq->question }}</span>
                            <span class="wpi-faq-icon" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>
                        </button>
                        <div class="wpi-faq-a" id="wpi-faq-a-{{ $faq->id }}" role="region">
                            <div class="wpi-faq-a-inner">{{ $faq->answer }}</div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="wpi-faq-item wpi-reveal">
                    <button type="button" class="wpi-faq-q" aria-expanded="false" aria-controls="wpi-faq-a-default-1">
                        <span>How does {{ config('app.name', 'SmartSpend') }} work?</span>
                        <span class="wpi-faq-icon" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>
                    </button>
                    <div class="wpi-faq-a" id="wpi-faq-a-default-1" role="region">
                        <div class="wpi-faq-a-inner">
                            {{ config('app.name', 'SmartSpend') }} connects advertisers with publishers through an intelligent matching system.
                        </div>
                    </div>
                </div>
                <div class="wpi-faq-item wpi-reveal">
                    <button type="button" class="wpi-faq-q" aria-expanded="false" aria-controls="wpi-faq-a-default-2">
                        <span>What are the pricing plans?</span>
                        <span class="wpi-faq-icon" aria-hidden="true"><i class="fas fa-chevron-down"></i></span>
                    </button>
                    <div class="wpi-faq-a" id="wpi-faq-a-default-2" role="region">
                        <div class="wpi-faq-a-inner">
                            We offer flexible pricing based on your needs with no minimum spend.
                        </div>
                    </div>
                </div>
            @endif
        </div>

        @if(isset($faqs) && $faqs->count() > 0)
            <p class="wpi-note">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <span>Have more questions? Contact our support team for assistance.</span>
            </p>
        @endif
    </section>

    {{-- ══════════════ EVENTS ══════════════ --}}
    <section class="wpi-section" id="events" aria-labelledby="wpi-events-title">
        <div class="wpi-section-head wpi-section-head-row wpi-reveal">
            <div>
                <span class="wpi-eyebrow">Community</span>
                <h3 class="wpi-section-title" id="wpi-events-title">Events</h3>
                <p class="wpi-section-sub">Join us at industry-leading events and conferences.</p>
            </div>
            <a href="{{ route('working.events.index') }}" class="wpi-link-more" style="margin-top:0;">
                View all events <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </a>
        </div>

        @php
            $upcoming = $upcomingEvents->filter(function($event) {
                return $event->event_date >= now();
            });
            $past = $upcomingEvents->filter(function($event) {
                return $event->event_date < now();
            });
        @endphp

        @if($upcoming->count() > 0)
            <h4 class="wpi-subheading">
                <i class="fas fa-calendar-check" aria-hidden="true"></i> Upcoming events
            </h4>
            <div class="wpi-timeline">
                @foreach($upcoming as $event)
                    <article class="wpi-tl-item wpi-reveal">
                        @if($event->image)
                            <div class="wpi-tl-media">
                                <img src="{{ $event->image_url ?? \App\Support\FilePreview::storageUrl($event->image) }}"
                                     alt="Promotional image for {{ $event->title }}"
                                     class="wpi-tl-img" loading="lazy">
                            </div>
                        @endif

                        <div class="wpi-tl-date">
                            <i class="far fa-calendar-alt" aria-hidden="true"></i>
                            {{ $event->event_date->format('F d, Y') }}
                            @if($event->event_time)
                                <span class="wpi-tl-time">• {{ date('g:i A', strtotime($event->event_time)) }}</span>
                            @endif
                            <span class="wpi-chip is-upcoming">
                                <i class="fas fa-clock" aria-hidden="true"></i> Upcoming
                            </span>
                        </div>

                        <h5 class="wpi-tl-title">
                            <a href="{{ route('working.events.show', $event->id) }}">{{ $event->title }}</a>
                        </h5>

                        @if($event->location)
                            <p class="wpi-tl-loc">
                                <i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $event->location }}
                            </p>
                        @endif

                        @if($event->type)
                            <span class="wpi-chip is-type">
                                <i class="fas fa-tag" aria-hidden="true"></i> {{ ucfirst($event->type) }}
                            </span>
                        @endif

                        <p class="wpi-tl-desc">{{ Str::limit($event->description, 200) }}</p>

                        <div class="wpi-stats">
                            @if($event->max_attendees)
                                <div class="wpi-stat">
                                    <i class="fas fa-users" aria-hidden="true"></i>
                                    <div class="wpi-stat-label">Capacity</div>
                                    <div class="wpi-stat-value">{{ $event->attendees()->count() }}/{{ $event->max_attendees }}</div>
                                </div>
                            @endif

                            @if($event->event_time)
                                <div class="wpi-stat">
                                    <i class="far fa-clock" aria-hidden="true"></i>
                                    <div class="wpi-stat-label">Time</div>
                                    <div class="wpi-stat-value">{{ date('g:i A', strtotime($event->event_time)) }}</div>
                                </div>
                            @endif

                            <div class="wpi-stat">
                                <i class="far fa-calendar" aria-hidden="true"></i>
                                <div class="wpi-stat-label">Days until</div>
                                <div class="wpi-stat-value">{{ now()->diffInDays($event->event_date) }} days</div>
                            </div>
                        </div>

                        @if($event->creator)
                            <div class="wpi-organizer">
                                <span class="wpi-avatar" aria-hidden="true">{{ strtoupper(substr($event->creator->name, 0, 1)) }}</span>
                                <div>
                                    <div class="wpi-organizer-label">Organized by</div>
                                    <div class="wpi-organizer-name">{{ $event->creator->name }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="wpi-actions">
                            <a href="{{ route('working.events.show', $event->id) }}" class="wpi-btn-ghost">
                                <i class="fas fa-info-circle" aria-hidden="true"></i> View details
                            </a>

                            @php
                                $isRegistered = $event->attendees()->where('user_id', Auth::id())->exists();
                                $isFull = $event->max_attendees && $event->attendees()->count() >= $event->max_attendees;
                            @endphp

                            @if($isRegistered)
                                <span class="wpi-btn-solid is-done">
                                    <i class="fas fa-check-circle" aria-hidden="true"></i> Registered
                                </span>
                            @elseif($isFull)
                                <span class="wpi-btn-ghost is-disabled">
                                    <i class="fas fa-users" aria-hidden="true"></i> Event full
                                </span>
                            @else
                                <button type="button"
                                        class="wpi-btn-solid wpi-register-btn"
                                        data-event-title="{{ $event->title }}"
                                        data-form-id="register-form-{{ $event->id }}">
                                    <i class="fas fa-user-plus" aria-hidden="true"></i> Register now
                                </button>
                                <form id="register-form-{{ $event->id }}" method="POST" action="{{ route('working.events.register', $event->id) }}" style="display: none;">
                                    @csrf
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if($past->count() > 0)
            <h4 class="wpi-subheading is-muted">
                <i class="fas fa-history" aria-hidden="true"></i> Past events
            </h4>
            <div class="wpi-timeline">
                @foreach($past as $event)
                    <article class="wpi-tl-item is-past wpi-reveal">
                        @if($event->image)
                            <div class="wpi-tl-media">
                                <img src="{{ $event->image_url ?? \App\Support\FilePreview::storageUrl($event->image) }}"
                                     alt="Promotional image for {{ $event->title }}"
                                     class="wpi-tl-img" loading="lazy">
                                <span class="wpi-tl-flag">
                                    <i class="fas fa-check-circle" aria-hidden="true"></i> Completed
                                </span>
                            </div>
                        @endif

                        <div class="wpi-tl-date">
                            <i class="far fa-calendar-alt" aria-hidden="true"></i>
                            {{ $event->event_date->format('F d, Y') }}
                            @if($event->event_time)
                                <span class="wpi-tl-time">• {{ date('g:i A', strtotime($event->event_time)) }}</span>
                            @endif
                            <span class="wpi-chip is-past">
                                <i class="fas fa-history" aria-hidden="true"></i> Past event
                            </span>
                        </div>

                        <h5 class="wpi-tl-title">
                            <a href="{{ route('working.events.show', $event->id) }}">{{ $event->title }}</a>
                        </h5>

                        @if($event->location)
                            <p class="wpi-tl-loc">
                                <i class="fas fa-map-marker-alt" aria-hidden="true"></i> {{ $event->location }}
                            </p>
                        @endif

                        @if($event->type)
                            <span class="wpi-chip is-type">
                                <i class="fas fa-tag" aria-hidden="true"></i> {{ ucfirst($event->type) }}
                            </span>
                        @endif

                        <p class="wpi-tl-desc">{{ Str::limit($event->description, 200) }}</p>

                        <div class="wpi-stats">
                            @if($event->max_attendees)
                                <div class="wpi-stat">
                                    <i class="fas fa-users" aria-hidden="true"></i>
                                    <div class="wpi-stat-label">Attendees</div>
                                    <div class="wpi-stat-value">{{ $event->attendees()->count() }}/{{ $event->max_attendees }}</div>
                                </div>
                            @endif

                            <div class="wpi-stat">
                                <i class="far fa-calendar-check" aria-hidden="true"></i>
                                <div class="wpi-stat-label">Completed</div>
                                <div class="wpi-stat-value">{{ $event->event_date->diffForHumans() }}</div>
                            </div>
                        </div>

                        @if($event->creator)
                            <div class="wpi-organizer">
                                <span class="wpi-avatar" aria-hidden="true">{{ strtoupper(substr($event->creator->name, 0, 1)) }}</span>
                                <div>
                                    <div class="wpi-organizer-label">Organized by</div>
                                    <div class="wpi-organizer-name">{{ $event->creator->name }}</div>
                                </div>
                            </div>
                        @endif

                        <div class="wpi-actions">
                            <a href="{{ route('working.events.show', $event->id) }}" class="wpi-btn-ghost">
                                <i class="fas fa-eye" aria-hidden="true"></i> View event
                            </a>
                            <span class="wpi-btn-ghost is-disabled">
                                <i class="fas fa-calendar-times" aria-hidden="true"></i> Event ended
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if($upcomingEvents->count() == 0)
            <div class="wpi-empty">
                <div class="wpi-empty-icon" aria-hidden="true"><i class="fas fa-calendar-times"></i></div>
                <p class="wpi-empty-title">No events scheduled</p>
                <p class="wpi-empty-text">There is nothing on the calendar right now — new conferences and meetups will show up here once they are approved.</p>
                <a href="{{ route('working.events.index') }}" class="wpi-btn-solid">
                    <i class="fas fa-search" aria-hidden="true"></i> Explore all events
                </a>
            </div>
        @endif
    </section>

    {{-- ══════════════ CLOSING CTA ══════════════ --}}
    <section class="wpi-cta wpi-reveal" aria-labelledby="wpi-cta-title">
        <h3 class="wpi-cta-title" id="wpi-cta-title">Ready to get started?</h3>
        <p class="wpi-cta-text">Join thousands of advertisers and publishers today.</p>
        @if($franchiseOpen ?? false)
        <a href="{{ route('working.franchise.apply') }}" class="wpi-hero-cta">
            <i class="fas fa-rocket" aria-hidden="true"></i> Start now
        </a>
        @endif
        <div class="wpi-cta-links">
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
            <a href="#">Contact</a>
        </div>
    </section>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const page = document.querySelector('.wpi-page');
    if (!page) return;

    /* ── Reveal on scroll (initial state set here so no-JS stays visible) ── */
    const revealables = page.querySelectorAll('.wpi-reveal');
    if ('IntersectionObserver' in window) {
        revealables.forEach(el => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(16px)';
        });

        const revealObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
                obs.unobserve(entry.target);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

        revealables.forEach(el => revealObserver.observe(el));
    }

    /* ── FAQ accordion ── */
    page.querySelectorAll('.wpi-faq-item').forEach(item => {
        const question = item.querySelector('.wpi-faq-q');
        const answer   = item.querySelector('.wpi-faq-a');
        if (!question || !answer) return;

        question.addEventListener('click', function () {
            const wasActive = item.classList.contains('is-active');

            page.querySelectorAll('.wpi-faq-item').forEach(other => {
                other.classList.remove('is-active');
                const otherAnswer = other.querySelector('.wpi-faq-a');
                const otherQuestion = other.querySelector('.wpi-faq-q');
                if (otherAnswer) otherAnswer.style.maxHeight = null;
                if (otherQuestion) otherQuestion.setAttribute('aria-expanded', 'false');
            });

            if (!wasActive) {
                item.classList.add('is-active');
                answer.style.maxHeight = answer.scrollHeight + 'px';
                question.setAttribute('aria-expanded', 'true');
            }
        });
    });

    /* ── Event registration confirm (title kept in a data attribute so
          quotes in event names can't break the handler) ── */
    page.querySelectorAll('.wpi-register-btn').forEach(button => {
        button.addEventListener('click', function () {
            const form = document.getElementById(button.dataset.formId);
            if (!form) return;
            if (window.confirm('Register for ' + button.dataset.eventTitle + '?')) {
                form.submit();
            }
        });
    });

    /* ── Section nav: smooth scroll + scroll spy ── */
    const navLinks = Array.from(page.querySelectorAll('.wpi-nav-link'));
    const sections = navLinks
        .map(link => document.querySelector(link.getAttribute('href')))
        .filter(Boolean);

    navLinks.forEach(link => {
        link.addEventListener('click', function (event) {
            const target = document.querySelector(link.getAttribute('href'));
            if (!target) return;
            event.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    page.querySelectorAll('.wpi-hero-cta[href^="#"]').forEach(link => {
        link.addEventListener('click', function (event) {
            const target = document.querySelector(link.getAttribute('href'));
            if (!target) return;
            event.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    if (sections.length && 'IntersectionObserver' in window) {
        const spy = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                navLinks.forEach(link => {
                    link.classList.toggle('is-active', link.getAttribute('href') === '#' + entry.target.id);
                });
            });
        }, { rootMargin: '-30% 0px -60% 0px', threshold: 0 });

        sections.forEach(section => spy.observe(section));
    }
});
</script>
@endpush
