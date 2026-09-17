<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Feed') · SmartSpend</title>
    <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { margin: 0; background: #f6faf8; color: #12332c; min-height: 100vh; }
        a { color: inherit; }
        .browse-header {
            position: sticky; top: 0; z-index: 40;
            background: rgba(255,255,255,.92); backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(14,124,107,.12);
        }
        .browse-bar {
            max-width: 1100px; margin: 0 auto; padding: 0 1rem;
            height: 58px; display: flex; align-items: center; justify-content: space-between; gap: .75rem;
        }
        .browse-brand {
            font-weight: 800; letter-spacing: -.03em; color: #0f5c50; text-decoration: none; white-space: nowrap;
        }
        .browse-nav {
            display: flex; align-items: center; gap: .25rem; overflow-x: auto; scrollbar-width: none;
            flex: 1; justify-content: center;
        }
        .browse-nav::-webkit-scrollbar { display: none; }
        .browse-nav a {
            text-decoration: none; white-space: nowrap; font-size: .86rem; font-weight: 700;
            color: #5b6f69; padding: .45rem .75rem; border-radius: 10px;
        }
        .browse-nav a:hover { background: #eef7f4; color: #0e7c6b; }
        .browse-nav a.is-active { background: #e7f5f1; color: #0e7c6b; }
        .browse-actions { display: flex; align-items: center; gap: .5rem; flex-shrink: 0; }
        .browse-actions .user { font-size: .75rem; font-weight: 700; color: #8a9b95; max-width: 110px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .browse-actions .btn-dash,
        .browse-actions .btn-out {
            border: 0; border-radius: 10px; padding: .4rem .7rem; font-size: .75rem; font-weight: 800;
            text-decoration: none; cursor: pointer; font-family: inherit;
        }
        .browse-actions .btn-dash { background: #e7f5f1; color: #0e7c6b; }
        .browse-actions .btn-out { background: #fff1f2; color: #be123c; }
        .browse-main { max-width: 1100px; margin: 0 auto; padding: 1.75rem 1rem 3rem; }
        .browse-flash {
            margin-bottom: 1rem; border-radius: 14px; padding: .85rem 1rem;
            background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; font-size: .9rem; font-weight: 700;
        }
        @media (max-width: 720px) {
            .browse-actions .user { display: none; }
            .browse-nav { justify-content: flex-start; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $nav = $browseNav ?? [];
@endphp
<header class="browse-header">
    <div class="browse-bar">
        <a class="browse-brand" href="{{ $nav['feed'] ?? '#' }}">{{ $nav['brand'] ?? 'SmartSpend' }}</a>
        <nav class="browse-nav">
            @foreach(($nav['links'] ?? []) as $link)
                <a href="{{ $link['url'] }}" class="{{ !empty($link['active']) ? 'is-active' : '' }}">{{ $link['label'] }}</a>
            @endforeach
        </nav>
        <div class="browse-actions">
            @auth
                <span class="user">{{ auth()->user()->name }}</span>
                @if(!empty($nav['dashboard']))
                    <a class="btn-dash" href="{{ $nav['dashboard'] }}"><i class="fas fa-th-large"></i> Dashboard</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn-out">Logout</button>
                </form>
            @endauth
        </div>
    </div>
</header>
<main class="browse-main">
    @if(session('success'))
        <div class="browse-flash">{{ session('success') }}</div>
    @endif
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
