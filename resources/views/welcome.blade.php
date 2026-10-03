<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name', 'SmartSpend') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --ink: #102018;
            --muted: #5d6f68;
            --line: #d5e0dc;
            --surface: #ffffff;
            --bg: #eef3f2;
            --accent: #0e7c6b;
            --accent-2: #0b5f52;
            --accent-soft: rgba(14, 124, 107, 0.12);
            --success: #1f9d6c;
            --warning: #b7791f;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html { scroll-behavior: smooth; }

        body {
            font-family: 'Manrope', sans-serif;
            color: var(--ink);
            background: var(--bg);
            line-height: 1.5;
        }

        img { max-width: 100%; display: block; }

        a { color: inherit; text-decoration: none; }

        .lp-nav {
            position: fixed;
            inset: 0 0 auto;
            z-index: 50;
            transition: background .25s ease, box-shadow .25s ease, backdrop-filter .25s ease;
        }

        .lp-nav.is-scrolled {
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(12px);
            box-shadow: 0 8px 30px rgba(16,32,24,0.08);
        }

        .lp-nav-inner {
            max-width: 1180px;
            margin: 0 auto;
            padding: 0 24px;
            height: 72px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
        }

        .lp-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Fraunces', serif;
            font-size: 1.35rem;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        .lp-brand-mark {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: grid;
            place-items: center;
            color: #fff;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            box-shadow: 0 8px 20px var(--accent-soft);
        }

        .lp-nav-links {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .lp-nav-links a {
            font-size: 0.92rem;
            font-weight: 600;
            color: rgba(255,255,255,0.92);
            transition: color .2s ease;
        }

        .lp-nav.is-scrolled .lp-nav-links a,
        .lp-nav.is-scrolled .lp-brand {
            color: var(--ink);
        }

        .lp-nav-links a:hover { color: var(--accent); }

        .lp-user {
            position: relative;
        }

        .lp-user-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            border: 0;
            background: transparent;
            cursor: pointer;
            font: inherit;
            color: inherit;
        }

        .lp-user-btn img,
        .lp-user-fallback {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid rgba(255,255,255,0.45);
        }

        .lp-nav.is-scrolled .lp-user-btn img,
        .lp-nav.is-scrolled .lp-user-fallback {
            border-color: var(--line);
        }

        .lp-user-fallback {
            display: grid;
            place-items: center;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            color: #fff;
            font-weight: 700;
            font-size: 0.85rem;
        }

        .lp-user-name {
            font-weight: 700;
            font-size: 0.9rem;
            color: rgba(255,255,255,0.95);
        }

        .lp-nav.is-scrolled .lp-user-name { color: var(--ink); }

        .lp-user-menu {
            position: absolute;
            right: 0;
            top: calc(100% + 10px);
            width: 200px;
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 16px;
            box-shadow: 0 18px 40px rgba(16,32,24,0.12);
            padding: 8px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(6px);
            transition: .2s ease;
        }

        .lp-user:hover .lp-user-menu,
        .lp-user:focus-within .lp-user-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .lp-user-menu a,
        .lp-user-menu button {
            display: flex;
            width: 100%;
            align-items: center;
            gap: 10px;
            padding: 11px 12px;
            border: 0;
            background: transparent;
            border-radius: 10px;
            font: inherit;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--ink);
            cursor: pointer;
            text-align: left;
        }

        .lp-user-menu a:hover,
        .lp-user-menu button:hover { background: var(--bg); color: var(--accent); }

        .lp-user-menu .danger { color: #c0392b; }

        .lp-menu-toggle {
            display: none;
            border: 0;
            background: transparent;
            color: #fff;
            cursor: pointer;
        }

        .lp-nav.is-scrolled .lp-menu-toggle { color: var(--ink); }

        /* ── Hero: full-bleed, brand first ── */
        .lp-hero {
            position: relative;
            min-height: 100vh;
            display: grid;
            align-items: end;
            overflow: hidden;
            color: #fff;
        }

        .lp-hero-media {
            position: absolute;
            inset: 0;
            z-index: 0;
        }

        .lp-hero-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            animation: lpKen 18s ease-in-out infinite alternate;
        }

        .lp-hero-media::after {
            content: '';
            position: absolute;
            inset: 0;
            background:
                linear-gradient(180deg, rgba(11,20,18,0.55) 0%, rgba(11,20,18,0.35) 42%, rgba(11,20,18,0.78) 100%),
                radial-gradient(800px 400px at 20% 80%, rgba(14,124,107,0.35), transparent 60%);
        }

        .lp-hero-content {
            position: relative;
            z-index: 1;
            max-width: 1180px;
            width: 100%;
            margin: 0 auto;
            padding: 120px 24px 72px;
            animation: lpRise .7s ease both;
        }

        .lp-hero-brand {
            font-family: 'Fraunces', serif;
            font-size: clamp(2.6rem, 6vw, 4.4rem);
            font-weight: 700;
            letter-spacing: -0.03em;
            line-height: 1.05;
            margin-bottom: 18px;
            max-width: 12ch;
        }

        .lp-hero-copy {
            font-size: clamp(1.05rem, 1.6vw, 1.25rem);
            color: rgba(255,255,255,0.88);
            max-width: 36ch;
            margin-bottom: 28px;
            font-weight: 500;
        }

        .lp-cta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .lp-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 22px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.95rem;
            border: 0;
            cursor: pointer;
            transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
            font-family: inherit;
        }

        .lp-btn:hover { transform: translateY(-2px); }

        .lp-btn-primary {
            background: #fff;
            color: var(--accent-2);
            box-shadow: 0 12px 30px rgba(0,0,0,0.18);
        }

        .lp-btn-ghost {
            background: rgba(255,255,255,0.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.28);
            backdrop-filter: blur(8px);
        }

        .lp-btn-accent {
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            color: #fff;
            box-shadow: 0 12px 28px var(--accent-soft);
        }

        /* Sections */
        .lp-section {
            max-width: 1180px;
            margin: 0 auto;
            padding: 88px 24px;
        }

        .lp-section-head {
            max-width: 560px;
            margin-bottom: 40px;
            animation: lpRise .6s ease both;
        }

        .lp-kicker {
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: var(--accent);
            margin-bottom: 10px;
        }

        .lp-section-head h2 {
            font-family: 'Fraunces', serif;
            font-size: clamp(1.8rem, 3vw, 2.5rem);
            letter-spacing: -0.02em;
            line-height: 1.15;
            margin-bottom: 12px;
        }

        .lp-section-head p {
            color: var(--muted);
            font-size: 1.05rem;
        }

        .lp-features {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 28px 40px;
        }

        .lp-feature {
            padding-top: 8px;
            border-top: 2px solid var(--line);
            animation: lpRise .55s ease both;
        }

        .lp-feature:nth-child(2) { animation-delay: .08s; }
        .lp-feature:nth-child(3) { animation-delay: .16s; }

        .lp-feature-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: grid;
            place-items: center;
            margin: 18px 0 14px;
            background: var(--accent-soft);
            color: var(--accent);
        }

        .lp-feature h3 {
            font-family: 'Fraunces', serif;
            font-size: 1.35rem;
            margin-bottom: 8px;
        }

        .lp-feature p {
            color: var(--muted);
            font-size: 0.98rem;
        }

        .lp-band {
            background:
                radial-gradient(700px 280px at 0% 0%, rgba(14,124,107,0.08), transparent 55%),
                linear-gradient(180deg, #f7faf9, #eef3f2);
        }

        .lp-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
        }

        .lp-content-item {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            transition: transform .2s ease, box-shadow .2s ease;
            animation: lpRise .5s ease both;
        }

        .lp-content-item:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 40px rgba(16,32,24,0.08);
        }

        .lp-thumb {
            position: relative;
            height: 180px;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            overflow: hidden;
        }

        .lp-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .45s ease;
        }

        .lp-content-item:hover .lp-thumb img { transform: scale(1.06); }

        .lp-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            padding: 5px 10px;
            border-radius: 999px;
            background: rgba(255,255,255,0.94);
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--accent-2);
        }

        .lp-content-body { padding: 18px; }

        .lp-content-body h3 {
            font-size: 1.05rem;
            font-weight: 800;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .lp-content-body p {
            color: var(--muted);
            font-size: 0.9rem;
            margin-bottom: 14px;
        }

        .lp-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
            font-size: 0.8rem;
            color: var(--muted);
        }

        .lp-author {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            color: var(--ink);
        }

        .lp-avatar {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            color: #fff;
            font-size: 0.7rem;
            font-weight: 800;
        }

        .lp-link-more {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 28px;
            font-weight: 800;
            color: var(--accent);
        }

        .lp-empty {
            text-align: center;
            padding: 48px 20px;
            color: var(--muted);
            border: 1px dashed var(--line);
            border-radius: 18px;
            background: rgba(255,255,255,0.5);
        }

        .lp-events {
            display: flex;
            flex-direction: column;
            gap: 16px;
            max-width: 760px;
        }

        .lp-event {
            display: grid;
            grid-template-columns: 88px 1fr;
            gap: 18px;
            padding: 18px 0;
            border-bottom: 1px solid var(--line);
            animation: lpRise .5s ease both;
        }

        .lp-event-date {
            text-align: center;
            padding: 12px 8px;
            border-radius: 14px;
            background: var(--accent-soft);
            color: var(--accent-2);
        }

        .lp-event-date strong {
            display: block;
            font-family: 'Fraunces', serif;
            font-size: 1.6rem;
            line-height: 1;
        }

        .lp-event-date span {
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
        }

        .lp-event h3 {
            font-family: 'Fraunces', serif;
            font-size: 1.25rem;
            margin-bottom: 6px;
        }

        .lp-event-meta {
            color: var(--muted);
            font-size: 0.88rem;
            margin-bottom: 10px;
        }

        .lp-event p {
            color: var(--muted);
            font-size: 0.92rem;
            margin-bottom: 14px;
        }

        .lp-event-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .lp-chip {
            display: inline-flex;
            align-items: center;
            padding: 8px 14px;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 700;
            border: 1px solid var(--line);
            background: var(--surface);
            color: var(--ink);
        }

        .lp-chip-solid {
            background: linear-gradient(145deg, var(--accent), var(--accent-2));
            border-color: transparent;
            color: #fff;
        }

        .lp-chip-muted {
            opacity: 0.7;
            cursor: default;
        }

        .lp-cta {
            position: relative;
            overflow: hidden;
            margin: 0 24px 24px;
            border-radius: 28px;
            padding: 72px 28px;
            text-align: center;
            color: #fff;
            background:
                radial-gradient(600px 260px at 20% 0%, rgba(255,255,255,0.14), transparent 60%),
                linear-gradient(135deg, #0b5f52 0%, #0e7c6b 45%, #145a8c 100%);
        }

        .lp-cta h2 {
            font-family: 'Fraunces', serif;
            font-size: clamp(1.8rem, 3.5vw, 2.8rem);
            letter-spacing: -0.02em;
            margin-bottom: 12px;
        }

        .lp-cta p {
            max-width: 42ch;
            margin: 0 auto 28px;
            color: rgba(255,255,255,0.88);
            font-size: 1.05rem;
        }

        .lp-footer {
            background: #0b1412;
            color: rgba(255,255,255,0.78);
            padding: 56px 24px 28px;
        }

        .lp-footer-grid {
            max-width: 1180px;
            margin: 0 auto 36px;
            display: grid;
            grid-template-columns: 1.4fr 1fr 1fr 1fr;
            gap: 28px;
        }

        .lp-footer h4 {
            color: #fff;
            font-size: 0.85rem;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }

        .lp-footer ul { list-style: none; }

        .lp-footer li { margin-bottom: 8px; }

        .lp-footer a:hover { color: #fff; }

        .lp-footer-brand {
            font-family: 'Fraunces', serif;
            font-size: 1.4rem;
            color: #fff;
            margin-bottom: 10px;
        }

        .lp-footer-bottom {
            max-width: 1180px;
            margin: 0 auto;
            padding-top: 22px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 0.85rem;
            color: rgba(255,255,255,0.5);
            text-align: center;
        }

        .lp-mobile-panel {
            display: none;
            position: fixed;
            inset: 72px 16px auto;
            z-index: 60;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 16px;
            box-shadow: 0 20px 40px rgba(16,32,24,0.14);
        }

        .lp-mobile-panel.open { display: block; }

        .lp-mobile-panel a {
            display: block;
            padding: 12px;
            font-weight: 700;
            border-radius: 10px;
        }

        .lp-mobile-panel a:hover { background: var(--bg); color: var(--accent); }

        @keyframes lpRise {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes lpKen {
            from { transform: scale(1); }
            to { transform: scale(1.06); }
        }

        @media (max-width: 960px) {
            .lp-features,
            .lp-grid,
            .lp-footer-grid { grid-template-columns: 1fr 1fr; }
            .lp-nav-links { display: none; }
            .lp-menu-toggle { display: grid; place-items: center; }
        }

        @media (max-width: 640px) {
            .lp-features,
            .lp-grid,
            .lp-footer-grid { grid-template-columns: 1fr; }
            .lp-event { grid-template-columns: 72px 1fr; }
            .lp-user-name { display: none; }
            .lp-hero-content { padding-bottom: 56px; }
            .lp-cta { margin: 0 12px 12px; padding: 56px 20px; }
        }

        /* ───────────── Android app promo ───────────── */
        .lp-app {
            background: linear-gradient(150deg, #0c1c17 0%, #10352c 55%, #0e7c6b 140%);
            color: #fff;
            padding: 84px 24px;
        }

        .lp-app-inner {
            max-width: 1180px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            gap: 56px;
            align-items: center;
        }

        .lp-app-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.2);
            border-radius: 999px;
            padding: 6px 14px;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .06em;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .lp-app h2 {
            font-family: 'Fraunces', serif;
            font-size: clamp(1.9rem, 4vw, 2.85rem);
            font-weight: 700;
            letter-spacing: -.03em;
            line-height: 1.1;
            margin-bottom: 14px;
        }

        .lp-app-lead {
            color: rgba(255,255,255,.78);
            font-size: 1.02rem;
            max-width: 52ch;
            margin-bottom: 26px;
        }

        .lp-app-points {
            display: grid;
            gap: 14px;
            margin-bottom: 30px;
        }

        .lp-app-point {
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .lp-app-point-ico {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border-radius: 10px;
            background: rgba(31,157,108,.22);
            border: 1px solid rgba(255,255,255,.16);
            display: grid;
            place-items: center;
        }

        .lp-app-point strong { display: block; font-size: .95rem; font-weight: 700; }
        .lp-app-point span { font-size: .87rem; color: rgba(255,255,255,.7); }

        .lp-app-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .lp-dl-btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: #fff;
            color: #0c1c17;
            border: 0;
            border-radius: 14px;
            padding: 14px 24px;
            font-family: 'Manrope', sans-serif;
            font-size: 1rem;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 14px 34px rgba(0,0,0,.28);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .lp-dl-btn:hover { transform: translateY(-2px); box-shadow: 0 18px 42px rgba(0,0,0,.34); }
        .lp-dl-btn small { display: block; font-size: .68rem; font-weight: 600; color: #5d6f68; letter-spacing: .04em; }
        .lp-dl-btn.is-disabled { opacity: .6; cursor: not-allowed; box-shadow: none; transform: none; }

        .lp-app-meta {
            font-size: .82rem;
            color: rgba(255,255,255,.62);
        }

        .lp-app-note {
            margin-top: 22px;
            padding: 16px 16px 14px;
            border-radius: 16px;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.14);
            color: rgba(255,255,255,.82);
        }

        .lp-app-note-title {
            display: block;
            font-size: .72rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #fff;
            margin-bottom: 10px;
        }

        .lp-install {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 8px;
        }

        .lp-install li {
            display: grid;
            grid-template-columns: 24px 1fr;
            gap: 10px;
            align-items: start;
            font-size: .84rem;
            line-height: 1.45;
        }

        .lp-install b {
            width: 24px;
            height: 24px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            background: rgba(255,255,255,.14);
            color: #fff;
            font-size: .72rem;
            font-weight: 800;
        }

        .lp-install em {
            font-style: normal;
            font-weight: 700;
            color: #fff;
        }

        .lp-install-hint {
            margin: 10px 0 0;
            font-size: .75rem;
            color: rgba(255,255,255,.62);
        }

        /* Phone mock */
        .lp-phone-wrap { display: grid; place-items: center; }

        .lp-phone {
            width: 268px;
            max-width: 100%;
            border-radius: 34px;
            padding: 12px;
            background: linear-gradient(160deg, #1d3a32, #0a1512);
            border: 1px solid rgba(255,255,255,.16);
            box-shadow: 0 40px 80px rgba(0,0,0,.45);
        }

        .lp-phone-screen {
            border-radius: 24px;
            background: #f4f8f7;
            color: var(--ink);
            padding: 18px 16px 20px;
            position: relative;
            overflow: hidden;
        }

        .lp-phone-notch {
            width: 74px;
            height: 5px;
            border-radius: 99px;
            background: rgba(16,32,24,.18);
            margin: 0 auto 14px;
        }

        .lp-phone-label { font-size: .68rem; text-transform: uppercase; letter-spacing: .08em; color: var(--muted); font-weight: 700; }

        .lp-phone-amount {
            font-family: 'Fraunces', serif;
            font-size: 1.85rem;
            font-weight: 700;
            letter-spacing: -.02em;
            margin: 2px 0 12px;
        }

        .lp-phone-bar { height: 8px; border-radius: 99px; background: #dde8e5; overflow: hidden; margin-bottom: 6px; }
        .lp-phone-bar i { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, var(--accent), var(--success)); }
        .lp-phone-sub { font-size: .72rem; color: var(--muted); margin-bottom: 16px; }

        .lp-phone-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 0;
            border-top: 1px solid var(--line);
            font-size: .8rem;
        }

        .lp-phone-row span:first-of-type { flex: 1; }
        .lp-phone-row b { font-weight: 700; }
        .lp-phone-dot { width: 26px; height: 26px; border-radius: 9px; display: grid; place-items: center; background: var(--accent-soft); color: var(--accent); font-size: .75rem; }

        /* Sticky download bar */
        .lp-dl-bar {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 60;
            background: rgba(12,28,23,.96);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255,255,255,.14);
            color: #fff;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            flex-wrap: wrap;
            transform: translateY(110%);
            transition: transform .35s cubic-bezier(.4,0,.2,1);
        }

        .lp-dl-bar.is-open { transform: translateY(0); }
        .lp-dl-bar p { font-size: .9rem; margin: 0; }
        .lp-dl-bar p strong { font-weight: 800; }

        .lp-dl-bar .lp-dl-btn { padding: 10px 18px; font-size: .9rem; border-radius: 12px; box-shadow: none; }

        .lp-dl-bar-close {
            background: transparent;
            border: 0;
            color: rgba(255,255,255,.55);
            font-size: 1.3rem;
            line-height: 1;
            cursor: pointer;
            padding: 4px 8px;
        }

        .lp-dl-bar-close:hover { color: #fff; }

        /* Download modal */
        .lp-dl-modal {
            position: fixed;
            inset: 0;
            z-index: 90;
            background: rgba(8,18,15,.72);
            backdrop-filter: blur(6px);
            display: grid;
            place-items: center;
            padding: 20px;
            opacity: 0;
            visibility: hidden;
            transition: opacity .25s ease, visibility .25s ease;
        }

        .lp-dl-modal.is-open { opacity: 1; visibility: visible; }

        .lp-dl-card {
            background: #fff;
            border-radius: 22px;
            max-width: 430px;
            width: 100%;
            padding: 30px 28px 24px;
            text-align: center;
            box-shadow: 0 30px 80px rgba(0,0,0,.4);
            transform: translateY(14px) scale(.97);
            transition: transform .25s cubic-bezier(.4,0,.2,1);
        }

        .lp-dl-modal.is-open .lp-dl-card { transform: none; }

        .lp-dl-card-ico {
            width: 62px;
            height: 62px;
            margin: 0 auto 16px;
            border-radius: 18px;
            display: grid;
            place-items: center;
            background: var(--accent-soft);
            color: var(--accent);
        }

        .lp-dl-card h3 {
            font-family: 'Fraunces', serif;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: -.02em;
            margin-bottom: 8px;
        }

        .lp-dl-card p { color: var(--muted); font-size: .92rem; margin-bottom: 16px; }

        .lp-dl-card .lp-install {
            text-align: left;
            margin: 0 0 18px;
            padding: 12px 12px 10px;
            border-radius: 14px;
            background: var(--accent-soft);
        }

        .lp-dl-card .lp-install li { color: var(--ink); font-size: .82rem; }
        .lp-dl-card .lp-install b { background: #fff; color: var(--accent); }
        .lp-dl-card .lp-install em { color: var(--accent); }
        .lp-dl-card .lp-install-hint { color: var(--muted); margin: 8px 0 0; }

        .lp-dl-card .lp-dl-btn {
            width: 100%;
            justify-content: center;
            background: var(--accent);
            color: #fff;
            box-shadow: 0 12px 28px rgba(14,124,107,.32);
        }

        .lp-dl-card .lp-dl-btn small { color: rgba(255,255,255,.72); }

        .lp-dl-later {
            display: inline-block;
            margin-top: 14px;
            background: none;
            border: 0;
            color: var(--muted);
            font-family: 'Manrope', sans-serif;
            font-size: .85rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
        }

        .lp-dl-later:hover { color: var(--ink); }

        @media (max-width: 960px) {
            .lp-app-inner { grid-template-columns: 1fr; gap: 40px; }
            .lp-phone-wrap { order: -1; }
        }

        @media (max-width: 640px) {
            .lp-app { padding: 60px 20px; }
            .lp-dl-bar { justify-content: space-between; padding: 10px 14px; gap: 10px; }
            .lp-dl-bar p { flex: 1; font-size: .82rem; }
            body.has-dl-bar { padding-bottom: 84px; }
        }
    </style>
</head>
<body>
@php
    $user = auth()->user();
    $appName = config('app.name', 'SmartSpend');

    $apkReady = \App\Support\AndroidApp::isAvailable();
    $apkVersion = \App\Support\AndroidApp::version();
    $apkSize = \App\Support\AndroidApp::size();
    $apkMinOs = \App\Support\AndroidApp::minAndroid();
    $apkUpdatedAt = \App\Support\AndroidApp::updatedAt();
    $initials = $user
        ? collect(explode(' ', $user->name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('')
        : 'U';

    $dashboardRoute = match ($user->role ?? null) {
        'instructor_admin' => 'instructor.dashboard',
        'cbma_student' => 'student.dashboard',
        'sub_admin' => 'subadmin.franchise.dashboard',
        'franchising_admin' => 'franchisingAdmin.dashboard',
        'working' => 'working.dashboard',
        'non_working' => 'nonWorking.dashboard',
        'super_admin' => 'dashboard',
        'guest' => 'guest.dashboard',
        default => 'welcome',
    };
    $isGuestRole = ($user->role ?? null) === 'guest';
@endphp

<nav class="lp-nav" id="navbar">
    <div class="lp-nav-inner">
        <a href="#home" class="lp-brand">
            <span class="lp-brand-mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </span>
            {{ $appName }}
        </a>

        <div class="lp-nav-links">
            <a href="#home">Home</a>
            <a href="#features">Features</a>
            <a href="#app">Download APK</a>
            <a href="#content">Content</a>
            <a href="#events">Events</a>
            <a href="#contact">Contact</a>

            @auth
                <div class="lp-user">
                    <button type="button" class="lp-user-btn" aria-haspopup="true">
                        @if($user->avatar_url ?? false)
                            <img src="{{ $user->avatar_url }}" alt="">
                        @elseif($user->profile_image ?? false)
                            <img src="{{ \App\Support\FilePreview::storageUrl(ltrim($user->profile_image, '/')) }}" alt="">
                        @else
                            <span class="lp-user-fallback">{{ $initials }}</span>
                        @endif
                        <span class="lp-user-name">{{ $user->name }}</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
                    </button>
                    <div class="lp-user-menu">
                        @if($isGuestRole)
                            <a href="{{ route('guest.dashboard') }}">Guest hub</a>
                            <a href="{{ route('guest.contents.index') }}">Content</a>
                            <a href="{{ route('guest.events.index') }}">Events</a>
                            <a href="{{ route('guest.documents.index') }}">Docs</a>
                        @else
                            <a href="{{ route($dashboardRoute) }}">Dashboard</a>
                            <a href="{{ route('account.profile') }}">Profile settings</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="danger">Logout</button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="lp-btn lp-btn-primary" style="padding:10px 18px; color: #000;">Login</a>
            @endauth
        </div>

        <button type="button" class="lp-menu-toggle" onclick="toggleMobileMenu()" aria-label="Menu">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>
</nav>

<div class="lp-mobile-panel" id="mobilePanel">
    <a href="#home" onclick="closeMobileMenu()">Home</a>
    <a href="#features" onclick="closeMobileMenu()">Features</a>
    <a href="#app" onclick="closeMobileMenu()">Download APK</a>
    <a href="#content" onclick="closeMobileMenu()">Content</a>
    <a href="#events" onclick="closeMobileMenu()">Events</a>
    <a href="#contact" onclick="closeMobileMenu()">Contact</a>
    @auth
        @if($isGuestRole)
            <a href="{{ route('guest.dashboard') }}">Guest hub</a>
            <a href="{{ route('guest.contents.index') }}">Content</a>
            <a href="{{ route('guest.events.index') }}">Events</a>
            <a href="{{ route('guest.documents.index') }}">Docs</a>
        @else
            <a href="{{ route($dashboardRoute) }}">Dashboard</a>
            <a href="{{ route('account.profile') }}">Profile settings</a>
        @endif
    @else
        <a href="{{ route('login') }}">Login</a>
    @endauth
</div>

<section class="lp-hero" id="home">
    <div class="lp-hero-media">
        <img src="{{ asset('images/welcomeImage.png') }}" alt="{{ $appName }} learning community">
    </div>
    <div class="lp-hero-content">
        <h1 class="lp-hero-brand">{{ $appName }}</h1>
        <p class="lp-hero-copy">Learn with purpose. Build skills, join events, and grow with a community built for ambitious students.</p>
        <div class="lp-cta-row">
            <a href="{{ $apkReady ? route('app.download') : '#app' }}" class="lp-btn lp-btn-primary" @if($apkReady) download="{{ \App\Support\AndroidApp::downloadName() }}" @endif>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                Download APK
            </a>
            <a href="#features" class="lp-btn lp-btn-ghost">Explore platform</a>
        </div>
    </div>
</section>

<section class="lp-section" id="features">
    <div class="lp-section-head">
        <div class="lp-kicker">Why {{ $appName }}</div>
        <h2>Everything you need to learn and lead</h2>
        <p>A focused platform for coursework, community content, and campus events.</p>
    </div>

    <div class="lp-features">
        <article class="lp-feature">
            <div class="lp-feature-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
            <h3>Flexible learning</h3>
            <p>Access resources and activities when your schedule allows—without losing momentum.</p>
        </article>
        <article class="lp-feature">
            <div class="lp-feature-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </div>
            <h3>Connected community</h3>
            <p>Stay close to instructors, peers, and shared updates that keep everyone aligned.</p>
        </article>
        <article class="lp-feature">
            <div class="lp-feature-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
            </div>
            <h3>Proven progress</h3>
            <p>Track attendance, submissions, and milestones so growth stays visible and measurable.</p>
        </article>
    </div>
</section>

<section class="lp-app" id="app">
    <div class="lp-app-inner">
        <div>
            <span class="lp-app-kicker">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M7 4h10a1 1 0 011 1v14a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1zm3 15h4"/></svg>
                Android app
            </span>

            <h2>Know where every peso goes.</h2>

            <p class="lp-app-lead">
                The {{ $appName }} app turns your allowance into a plan you can actually follow.
                Log spending in seconds, watch your weekly budget in real time, and stop running
                out of money three days before the week ends.
            </p>

            <div class="lp-app-points">
                <div class="lp-app-point">
                    <span class="lp-app-point-ico">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 8v8m-4-4h8M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <div>
                        <strong>Log spending in seconds</strong>
                        <span>Two taps to record a purchase, right when it happens.</span>
                    </div>
                </div>
                <div class="lp-app-point">
                    <span class="lp-app-point-ico">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M3 17l6-6 4 4 7-7M14 8h7v7"/></svg>
                    </span>
                    <div>
                        <strong>See your allowance live</strong>
                        <span>A running balance that updates the moment you spend.</span>
                    </div>
                </div>
                <div class="lp-app-point">
                    <span class="lp-app-point-ico">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/></svg>
                    </span>
                    <div>
                        <strong>Alerts before you overspend</strong>
                        <span>Get warned while you can still do something about it.</span>
                    </div>
                </div>
                <div class="lp-app-point">
                    <span class="lp-app-point-ico">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M9 17v-6m3 6V7m3 10v-4M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </span>
                    <div>
                        <strong>Weekly habit reports</strong>
                        <span>Spot the category quietly draining your budget.</span>
                    </div>
                </div>
            </div>

            <div class="lp-app-actions">
                @if($apkReady)
                    <a href="{{ route('app.download') }}" class="lp-dl-btn" data-dl download="{{ \App\Support\AndroidApp::downloadName() }}">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/></svg>
                        <span>
                            Download APK
                            <small>Direct install · Android {{ $apkMinOs }}+ · {{ $apkSize }}</small>
                        </span>
                    </a>
                    <span class="lp-app-meta">
                        v{{ $apkVersion }}
                        @if($apkUpdatedAt)
                            &middot; updated {{ $apkUpdatedAt->diffForHumans() }}
                        @endif
                        &middot; not on the Play Store
                    </span>
                @else
                    <span class="lp-dl-btn is-disabled" aria-disabled="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>
                            APK coming soon
                            <small>Direct install · Android {{ $apkMinOs }}+ · not on Play Store</small>
                        </span>
                    </span>
                    @auth
                        @if(in_array(auth()->user()->role, ['super_admin', 'admin'], true))
                            <a href="{{ route('superadmin.android-app') }}" class="lp-app-meta" style="color:#fff;text-decoration:underline;">Publish the APK from Super Admin</a>
                        @elseif(auth()->user()->role === 'sub_admin')
                            <a href="{{ route('subadmin.settings.android-app') }}" class="lp-app-meta" style="color:#fff;text-decoration:underline;">Publish the APK from Settings</a>
                        @else
                            <span class="lp-app-meta">Install directly from this site when the file is published.</span>
                        @endif
                    @else
                        <span class="lp-app-meta">Install directly from this site when the file is published.</span>
                    @endauth
                @endif
            </div>

            <div class="lp-app-note">
                <span class="lp-app-note-title">How to install</span>
                <ol class="lp-install">
                    <li><b>1</b><span>Tap <em>Download APK</em> and wait for the file to finish.</span></li>
                    <li><b>2</b><span>Open the downloaded file from the notification or your Files app.</span></li>
                    <li><b>3</b><span>Allow <em>Install unknown apps</em> for your browser when Android asks. You only need to do this once.</span></li>
                </ol>
                <p class="lp-install-hint">The app is not on the Play Store, so Android will ask for that permission the first time.</p>
            </div>
        </div>

        <div class="lp-phone-wrap">
            <div class="lp-phone" aria-hidden="true">
                <div class="lp-phone-screen">
                    <div class="lp-phone-notch"></div>
                    <div class="lp-phone-label">Allowance left this week</div>
                    <div class="lp-phone-amount">₱ 640.00</div>
                    <div class="lp-phone-bar"><i style="width:58%"></i></div>
                    <div class="lp-phone-sub">58% of ₱1,100 remaining &middot; 3 days to go</div>

                    <div class="lp-phone-row">
                        <span class="lp-phone-dot">🍜</span>
                        <span>Lunch — canteen</span>
                        <b>−₱75</b>
                    </div>
                    <div class="lp-phone-row">
                        <span class="lp-phone-dot">🚌</span>
                        <span>Jeepney fare</span>
                        <b>−₱26</b>
                    </div>
                    <div class="lp-phone-row">
                        <span class="lp-phone-dot">📚</span>
                        <span>Printing</span>
                        <b>−₱40</b>
                    </div>
                    <div class="lp-phone-row">
                        <span class="lp-phone-dot">💰</span>
                        <span>Saved today</span>
                        <b style="color:var(--success)">+₱120</b>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="lp-band" id="content">
    <div class="lp-section">
        <div class="lp-section-head">
            <div class="lp-kicker">Resources</div>
            <h2>Latest content</h2>
            <p>Fresh articles, videos, and materials from your community.</p>
        </div>

        @if(isset($recentAds) && $recentAds->count() > 0)
            <div class="lp-grid">
                @foreach($recentAds as $ad)
                    @php
                        $thumbnail = null;
                        $isVideo = false;
                        if ($ad->file_path && in_array(strtolower(pathinfo($ad->file_path, PATHINFO_EXTENSION)), ['jpg','jpeg','png','gif','webp'])) {
                            $thumbnail = \App\Support\FilePreview::storageUrl($ad->file_path);
                        } elseif (($ad->type ?? '') === 'video' && ($ad->video_url ?? false)) {
                            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $ad->video_url, $youtubeMatch);
                            if (!empty($youtubeMatch[1])) {
                                $thumbnail = 'https://img.youtube.com/vi/' . $youtubeMatch[1] . '/mqdefault.jpg';
                                $isVideo = true;
                            }
                        }
                    @endphp
                    <article class="lp-content-item">
                        <div class="lp-thumb">
                            @if($thumbnail)
                                <img src="{{ $thumbnail }}" alt="{{ $ad->title }}">
                            @endif
                            <span class="lp-badge">{{ $isVideo ? 'Video' : ucfirst($ad->type ?? 'Post') }}</span>
                        </div>
                        <div class="lp-content-body">
                            <h3>{{ \Illuminate\Support\Str::limit($ad->title, 52) }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit(strip_tags($ad->body ?? ''), 90) }}</p>
                            <div class="lp-meta">
                                <div class="lp-author">
                                    <span class="lp-avatar">{{ strtoupper(substr($ad->creator->name ?? 'U', 0, 1)) }}</span>
                                    {{ $ad->creator->name ?? 'Unknown' }}
                                </div>
                                <span>{{ optional($ad->created_at)->format('M d') }}</span>
                            </div>
                            @if(\Illuminate\Support\Facades\Route::has('working.ads.show'))
                                <a href="{{ route('working.ads.show', $ad->id) }}" class="lp-btn lp-btn-accent" style="width:100%;padding:11px 16px;">View details</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
            @if(\Illuminate\Support\Facades\Route::has('working.ads.index'))
                <a href="{{ route('working.ads.index') }}" class="lp-link-more">
                    View all content
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </a>
            @endif
        @else
            <div class="lp-empty">
                <strong>No content yet</strong>
                <p>New resources will appear here once published.</p>
            </div>
        @endif
    </div>
</section>

<section class="lp-section" id="events">
    <div class="lp-section-head">
        <div class="lp-kicker">Calendar</div>
        <h2>Upcoming events</h2>
        <p>Meetups, workshops, and moments worth showing up for.</p>
    </div>

    @php
        $upcoming = collect($upcomingEvents ?? [])->filter(fn ($e) => $e->event_date >= now());
    @endphp

    @if($upcoming->count() > 0)
        <div class="lp-events">
            @foreach($upcoming as $event)
                @php
                    $isRegistered = auth()->check()
                        ? $event->attendees()->where('user_id', auth()->id())->exists()
                        : false;
                    $isFull = $event->max_attendees && $event->attendees()->count() >= $event->max_attendees;
                @endphp
                <article class="lp-event">
                    <div class="lp-event-date">
                        <strong>{{ $event->event_date->format('d') }}</strong>
                        <span>{{ $event->event_date->format('M') }}</span>
                    </div>
                    <div>
                        <h3>{{ $event->title }}</h3>
                        <div class="lp-event-meta">
                            @if($event->event_time)
                                {{ date('g:i A', strtotime($event->event_time)) }}
                            @endif
                            @if($event->location)
                                · {{ $event->location }}
                            @endif
                        </div>
                        <p>{{ \Illuminate\Support\Str::limit($event->description, 140) }}</p>
                        <div class="lp-event-actions">
                            @if(\Illuminate\Support\Facades\Route::has('working.events.show'))
                                <a href="{{ route('working.events.show', $event->id) }}" class="lp-chip">View details</a>
                            @endif
                            @if($isRegistered)
                                <span class="lp-chip lp-chip-muted">Registered</span>
                            @elseif($isFull)
                                <span class="lp-chip lp-chip-muted">Event full</span>
                            @elseif(\Illuminate\Support\Facades\Route::has('working.events.register'))
                                <a href="{{ route('working.events.register', $event->id) }}"
                                   class="lp-chip lp-chip-solid"
                                   onclick="return confirm('Register for {{ addslashes($event->title) }}?')">
                                    Register
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="lp-empty">
            <strong>No upcoming events</strong>
            <p>Check back soon for new dates on the calendar.</p>
        </div>
    @endif
</section>

<section class="lp-cta">
    <h2>Ready when you are</h2>
    <p>Jump into your dashboard and keep learning with the tools already waiting for you.</p>
    <div class="lp-cta-row" style="justify-content:center;">
        @auth
            <a href="{{ route($dashboardRoute) }}" class="lp-btn lp-btn-primary">Go to dashboard</a>
        @else
            <a href="{{ route('login') }}" class="lp-btn lp-btn-primary">Sign in</a>
            <a href="{{ route('register') }}" class="lp-btn lp-btn-ghost">Create account</a>
        @endauth
    </div>
</section>

<footer class="lp-footer" id="contact">
    <div class="lp-footer-grid">
        <div>
            <div class="lp-footer-brand">{{ $appName }}</div>
            <p>Empowering the next generation of learners and leaders.</p>
        </div>
        <div>
            <h4>Explore</h4>
            <ul>
                <li><a href="#features">Features</a></li>
                <li><a href="#app">Download APK</a></li>
                <li><a href="#content">Content</a></li>
                <li><a href="#events">Events</a></li>
            </ul>
        </div>
        <div>
            <h4>Account</h4>
            <ul>
                @auth
                    <li><a href="{{ route($dashboardRoute) }}">Dashboard</a></li>
                @else
                    <li><a href="{{ route('login') }}">Login</a></li>
                    <li><a href="{{ route('register') }}">Register</a></li>
                @endauth
            </ul>
        </div>
        <div>
            <h4>Contact</h4>
            <ul>
                <li>{{ 'info@' . (parse_url(config('app.url'), PHP_URL_HOST) ?: 'smartspend.solutions') }}</li>
                <li>Campus support desk</li>
            </ul>
        </div>
    </div>
    <div class="lp-footer-bottom">
        &copy; {{ date('Y') }} {{ $appName }}. All rights reserved.
    </div>
</footer>

@if($apkReady)
    <div class="lp-dl-bar" id="dlBar" role="region" aria-label="Download the mobile app">
        <p><strong>Track your allowance on the go.</strong> Download the {{ $appName }} APK — {{ $apkSize }} · not on the Play Store.</p>
        <a href="{{ route('app.download') }}" class="lp-dl-btn" data-dl download="{{ \App\Support\AndroidApp::downloadName() }}">
            <span>Download APK</span>
        </a>
        <button type="button" class="lp-dl-bar-close" onclick="dismissDownloadBar()" aria-label="Dismiss">&times;</button>
    </div>

    <div class="lp-dl-modal" id="dlModal" role="dialog" aria-modal="true" aria-labelledby="dlModalTitle">
        <div class="lp-dl-card">
            <div class="lp-dl-card-ico">
                <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 4h10a1 1 0 011 1v14a1 1 0 01-1 1H7a1 1 0 01-1-1V5a1 1 0 011-1zm3 15h4"/></svg>
            </div>
            <h3 id="dlModalTitle">Stop guessing where your money went</h3>
            <p>
                Install the {{ $appName }} app and track every peso of your allowance —
                live balance, spending alerts, and weekly reports on your phone.
            </p>
            <ol class="lp-install">
                <li><b>1</b><span>Tap download and wait for the file.</span></li>
                <li><b>2</b><span>Open the downloaded APK.</span></li>
                <li><b>3</b><span>Allow <em>Install unknown apps</em> for your browser when Android asks. You only need to do this once.</span></li>
            </ol>
            <a href="{{ route('app.download') }}" class="lp-dl-btn" data-dl download="{{ \App\Support\AndroidApp::downloadName() }}">
                <span>
                    Download APK
                    <small>v{{ $apkVersion }} · {{ $apkSize }} · not on Play Store</small>
                </span>
            </a>
            <button type="button" class="lp-dl-later" onclick="closeDownloadModal()">Continue to the website</button>
        </div>
    </div>
@endif

<script>
    const navbar = document.getElementById('navbar');
    const mobilePanel = document.getElementById('mobilePanel');

    function onScroll() {
        navbar.classList.toggle('is-scrolled', window.scrollY > 40);
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    function toggleMobileMenu() {
        mobilePanel.classList.toggle('open');
    }

    function closeMobileMenu() {
        mobilePanel.classList.remove('open');
    }

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', function (e) {
            const href = this.getAttribute('href');
            if (!href || href === '#') return;
            const target = document.querySelector(href);
            if (!target) return;
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            closeMobileMenu();
        });
    });
</script>

@if($apkReady)
<script>
(function () {
    const BAR_KEY = 'smartspend.dlbar.dismissed';
    const MODAL_KEY = 'smartspend.dlmodal.seen';

    const bar = document.getElementById('dlBar');
    const modal = document.getElementById('dlModal');

    // localStorage throws in private mode on some browsers
    function remember(key) {
        try { localStorage.setItem(key, '1'); } catch (e) { /* ignore */ }
    }

    function seen(key) {
        try { return localStorage.getItem(key) === '1'; } catch (e) { return false; }
    }

    function showBar() {
        bar.classList.add('is-open');
        document.body.classList.add('has-dl-bar');
    }

    function hideBar() {
        bar.classList.remove('is-open');
        document.body.classList.remove('has-dl-bar');
    }

    window.dismissDownloadBar = function () {
        hideBar();
        remember(BAR_KEY);
    };

    window.closeDownloadModal = function () {
        modal.classList.remove('is-open');
        remember(MODAL_KEY);
        if (!seen(BAR_KEY)) showBar();
    };

    // Downloading counts as acting on the prompt — stop nagging.
    document.querySelectorAll('[data-dl]').forEach(function (link) {
        link.addEventListener('click', function () {
            remember(MODAL_KEY);
            remember(BAR_KEY);
            modal.classList.remove('is-open');
            hideBar();
        });
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeDownloadModal();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) closeDownloadModal();
    });

    window.setTimeout(function () {
        if (!seen(MODAL_KEY)) {
            modal.classList.add('is-open');
        } else if (!seen(BAR_KEY)) {
            showBar();
        }
    }, 1500);
})();
</script>
@endif
@include('partials.sweetalert')
</body>
</html>
