<!DOCTYPE html>
<html lang="en">
<head>
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) document.documentElement.classList.add('dark-mode');
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ config('app.name', 'SmartSpend') }} — learn with purpose, track your allowance, join events, and grow with your campus community.">
    <title>{{ config('app.name', 'SmartSpend') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/default-avatar.png') }}">
    <link rel="stylesheet" href="{{ asset('css/halo-landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
</head>
<body class="halo-page">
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
    $dashboardRoute = $user ? $user->dashboardRouteName() : 'welcome';
    $isGuestRole = ($user->role ?? null) === 'guest';
    $upcoming = collect($upcomingEvents ?? [])->filter(fn ($e) => $e->event_date >= now());
@endphp

    <div class="halo-viewport" id="home">
        <header class="halo-nav" id="navbar" role="banner">
            <div class="halo-nav-inner">
                <a href="{{ route('welcome') }}" class="halo-brand" aria-label="{{ $appName }} home">
                    <span class="halo-brand-mark">
                        <x-smartspend-mark :size="18" />
                    </span>
                    <span class="halo-brand-name">{{ $appName }}</span>
                </a>

                <nav class="halo-nav-links" aria-label="Primary">
                    <a href="#home">Home</a>
                    <a href="#features">Features</a>
                    <a href="#app">Download APK</a>
                    <a href="#content">Content</a>
                    <a href="#events">Events</a>
                    <a href="#contact">Contact</a>
                </nav>

                <div class="halo-nav-actions">
                    <x-theme-switch id="themeToggle" />

                    @auth
                        <div class="ss-user">
                            <button type="button" class="ss-user-btn" aria-haspopup="true" aria-expanded="false">
                                @if($user->avatar_url ?? false)
                                    <img src="{{ $user->avatar_url }}" alt="">
                                @elseif($user->profile_image ?? false)
                                    <img src="{{ \App\Support\FilePreview::storageUrl(ltrim($user->profile_image, '/')) }}" alt="">
                                @else
                                    <span class="ss-user-fallback">{{ $initials }}</span>
                                @endif
                                <span class="ss-user-name">{{ $user->name }}</span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                            </button>
                            <div class="ss-user-menu">
                                @if($isGuestRole)
                                    <a href="{{ route('guest.dashboard') }}">Guest hub</a>
                                    <a href="{{ route('guest.contents.index') }}">Content</a>
                                    <a href="{{ route('guest.events.index') }}">Events</a>
                                    <a href="{{ route('guest.documents.index') }}">Docs</a>
                                @else
                                    <a href="{{ route($dashboardRoute) }}">Dashboard</a>
                                    @if(\Illuminate\Support\Facades\Route::has('account.profile'))
                                        <a href="{{ route('account.profile') }}">Profile settings</a>
                                    @endif
                                @endif
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="danger">Logout</button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="halo-btn-pill">Login</a>
                    @endauth

                    <button type="button" class="halo-menu-toggle" id="menuToggle" aria-label="Open menu" aria-controls="mobilePanel" aria-expanded="false">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>
            </div>
        </header>

        <div class="halo-mobile-panel" id="mobilePanel" hidden>
            <a href="#home" data-close-menu>Home</a>
            <a href="#features" data-close-menu>Features</a>
            <a href="#app" data-close-menu>Download APK</a>
            <a href="#content" data-close-menu>Content</a>
            <a href="#events" data-close-menu>Events</a>
            <a href="#contact" data-close-menu>Contact</a>
            @auth
                @if($isGuestRole)
                    <a href="{{ route('guest.dashboard') }}">Guest hub</a>
                    <a href="{{ route('guest.contents.index') }}">Content</a>
                    <a href="{{ route('guest.events.index') }}">Events</a>
                    <a href="{{ route('guest.documents.index') }}">Docs</a>
                @else
                    <a href="{{ route($dashboardRoute) }}">Dashboard</a>
                    @if(\Illuminate\Support\Facades\Route::has('account.profile'))
                        <a href="{{ route('account.profile') }}">Profile settings</a>
                    @endif
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="danger">Logout</button>
                </form>
            @else
                <a href="{{ route('login') }}">Login</a>
                <a href="{{ route('register') }}">Register</a>
            @endauth
        </div>

        <section class="halo-hero" aria-label="Hero">
            <div class="halo-media">
                <img
                    class="halo-media-img"
                    src="{{ asset('images/welcomeImage.png') }}"
                    alt="{{ $appName }} learning community"
                >
                <div class="halo-media-overlay" aria-hidden="true"></div>

                <div class="halo-hero-content">
                    <h1 class="halo-hero-title">Learn with<br>purpose</h1>
                    <p class="halo-hero-desc">
                        Build skills, track your allowance, join campus events, and grow with a community built for ambitious students.
                    </p>

                    <a href="{{ $apkReady ? route('app.download') : '#app' }}" class="halo-cta" @if($apkReady) download="{{ \App\Support\AndroidApp::downloadName() }}" data-dl @endif>
                        <span>Download APK</span>
                        <span class="halo-cta-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
                            </svg>
                        </span>
                    </a>

                    <div class="halo-brand-marquee" aria-hidden="true">
                        <div class="halo-brand-track">
                            @foreach ([1, 2] as $dup)
                                <div class="halo-brand-group">
                                    <span class="halo-brand-item is-learn">Learning</span>
                                    <span class="halo-brand-item is-budget">Budget</span>
                                    <span class="halo-brand-item is-events">Events</span>
                                    <span class="halo-brand-item is-content">Content</span>
                                    <span class="halo-brand-item is-community">Community</span>
                                    <span class="halo-brand-item is-attendance">Attendance</span>
                                    <span class="halo-brand-item is-docs">Docs</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <section class="halo-section" id="features" aria-labelledby="features-heading">
        <div class="halo-container">
            <div class="halo-intro-grid">
                <div>
                    <h2 id="features-heading" class="halo-section-title">Meet {{ $appName }}.</h2>
                    <a href="#app" class="halo-btn-discover">
                        <span>Discover it</span>
                        <span class="halo-cta-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14" />
                                <path d="m13 6 6 6-6 6" />
                            </svg>
                        </span>
                    </a>
                </div>
                <div>
                    <p class="halo-intro-copy">
                        A focused platform for coursework, community content, campus events, and smarter allowance habits.
                    </p>
                </div>
            </div>

            <div class="halo-feature-grid">
                <article
                    class="halo-card halo-card--wide"
                    style="background-image: linear-gradient(160deg, rgba(245,245,245,0.15), rgba(245,245,245,0.82)), url('{{ asset('images/welcomeImage.png') }}');"
                >
                    <h3 class="halo-card-title">Flexible learning</h3>
                    <p class="halo-card-desc">
                        Access resources and activities when your schedule allows—without losing momentum.
                    </p>
                </article>

                <article class="halo-card halo-card--dark">
                    <h3 class="halo-card-title">Connected<br>community</h3>
                    <p class="halo-card-desc">
                        Stay close to instructors, peers, and shared updates that keep everyone aligned.
                    </p>
                </article>

                <article class="halo-card halo-card--dark">
                    <h3 class="halo-card-title">Proven<br>progress</h3>
                    <p class="halo-card-desc">
                        Track attendance, submissions, and milestones so growth stays visible and measurable.
                    </p>
                </article>
            </div>
        </div>
    </section>

    <section class="halo-backed" aria-label="Platform capabilities">
        <div class="halo-container">
            <div class="halo-backed-grid">
                <p class="halo-backed-copy">
                    Built for students, instructors,<br>
                    and campus teams who need clarity.
                </p>
                <div class="halo-partner-marquee" aria-hidden="true">
                    <div class="halo-partner-track">
                        @foreach ([1, 2] as $dup)
                            <div class="halo-partner-group">
                                <span class="halo-partner-item">Courses</span>
                                <span class="halo-partner-item">Events</span>
                                <span class="halo-partner-item">Documents</span>
                                <span class="halo-partner-item">Attendance</span>
                                <span class="halo-partner-item">Messaging</span>
                                <span class="halo-partner-item">Guest access</span>
                                <span class="halo-partner-item">Android APK</span>
                                <span class="halo-partner-item">Allowance tracking</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="halo-section" id="app" aria-labelledby="app-heading">
        <div class="halo-container">
            <div class="halo-usecases-grid">
                <div>
                    <p class="halo-eyebrow">Android app</p>
                    <h2 id="app-heading" class="halo-usecases-title">Know where every peso goes</h2>
                    <p class="halo-usecases-desc">
                        The {{ $appName }} app turns your allowance into a plan you can follow—log spending in seconds, watch your weekly budget live, and stop running out early.
                    </p>

                    @if($apkReady)
                        <a href="{{ route('app.download') }}" class="halo-cta" download="{{ \App\Support\AndroidApp::downloadName() }}" data-dl>
                            <span>Download APK</span>
                            <span class="halo-cta-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 3v12m0 0l-4.5-4.5M12 15l4.5-4.5M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2"/>
                                </svg>
                            </span>
                        </a>
                        <p class="halo-eyebrow" style="margin-top:14px;">
                            v{{ $apkVersion }} · Android {{ $apkMinOs }}+ · {{ $apkSize }}
                            @if($apkUpdatedAt)
                                · updated {{ $apkUpdatedAt->diffForHumans() }}
                            @endif
                            · not on the Play Store
                        </p>
                    @else
                        <span class="halo-cta" style="opacity:0.55;pointer-events:none;" aria-disabled="true">
                            <span>APK coming soon</span>
                            <span class="halo-cta-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </span>
                        </span>
                        <p class="halo-eyebrow" style="margin-top:14px;">
                            @auth
                                @if(auth()->user()->hasAnyRole(['super_admin', 'admin']) && \Illuminate\Support\Facades\Route::has('superadmin.android-app'))
                                    <a href="{{ route('superadmin.android-app') }}">Publish the APK from Super Admin</a>
                                @elseif(($user->role ?? null) === 'sub_admin' && \Illuminate\Support\Facades\Route::has('subadmin.settings.android-app'))
                                    <a href="{{ route('subadmin.settings.android-app') }}">Publish the APK from Settings</a>
                                @else
                                    Install directly from this site when the file is published.
                                @endif
                            @else
                                Install directly from this site when the file is published.
                            @endauth
                        </p>
                    @endif
                </div>

                <article class="halo-use-media">
                    <div class="halo-use-content">
                        <h3 class="halo-use-title">Allowance</h3>
                        <p class="halo-use-desc">
                            Live balance, spending alerts, and weekly habit reports—so you can see the category quietly draining your budget.
                        </p>

                        <div class="ss-phone-preview" aria-hidden="true">
                            <div class="ss-phone-label">Allowance left this week</div>
                            <div class="ss-phone-amount">₱ 640.00</div>
                            <div class="ss-phone-bar"><i></i></div>
                            <div class="ss-phone-sub">58% of ₱1,100 remaining · 3 days to go</div>
                            <div class="ss-phone-row"><span>Lunch — canteen</span><b>−₱75</b></div>
                            <div class="ss-phone-row"><span>Jeepney fare</span><b>−₱26</b></div>
                            <div class="ss-phone-row"><span>Printing</span><b>−₱40</b></div>
                            <div class="ss-phone-row"><span>Saved today</span><b class="plus">+₱120</b></div>
                        </div>

                        <a href="{{ $apkReady ? route('app.download') : '#features' }}" class="halo-link-more" @if($apkReady) download="{{ \App\Support\AndroidApp::downloadName() }}" data-dl @endif>
                            <span class="halo-link-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14" />
                                    <path d="m13 6 6 6-6 6" />
                                </svg>
                            </span>
                            <span>{{ $apkReady ? 'Get the app' : 'Explore platform' }}</span>
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="halo-section" id="content" aria-labelledby="content-heading" style="padding-top:48px;">
        <div class="halo-container">
            <div class="halo-intro-grid" style="margin-bottom:32px;">
                <div>
                    <p class="halo-eyebrow">Resources</p>
                    <h2 id="content-heading" class="halo-section-title" style="margin-bottom:0;">Latest content</h2>
                </div>
                <div>
                    <p class="halo-intro-copy" style="font-size:20px;">
                        Fresh articles, videos, and materials from your community.
                    </p>
                </div>
            </div>

            @if(isset($recentAds) && $recentAds->count() > 0)
                <div class="ss-grid">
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
                        <article class="ss-content-card">
                            <div class="ss-thumb">
                                @if($thumbnail)
                                    <img src="{{ $thumbnail }}" alt="{{ $ad->title }}">
                                @endif
                                <span class="ss-badge">{{ $isVideo ? 'Video' : ucfirst($ad->type ?? 'Post') }}</span>
                            </div>
                            <div class="ss-content-body">
                                <h3>{{ \Illuminate\Support\Str::limit($ad->title, 52) }}</h3>
                                <p>{{ \Illuminate\Support\Str::limit(strip_tags($ad->body ?? ''), 90) }}</p>
                                <div class="ss-meta">
                                    <div class="ss-author">
                                        <span class="ss-avatar">{{ strtoupper(substr($ad->creator->name ?? 'U', 0, 1)) }}</span>
                                        {{ $ad->creator->name ?? 'Unknown' }}
                                    </div>
                                    <span>{{ optional($ad->created_at)->format('M d') }}</span>
                                </div>
                                @if(\Illuminate\Support\Facades\Route::has('working.ads.show'))
                                    <a href="{{ route('working.ads.show', $ad->id) }}" class="halo-btn-pill" style="margin-top:8px;width:100%;">View details</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
                @if(\Illuminate\Support\Facades\Route::has('working.ads.index'))
                    <div class="ss-section-actions">
                        <a href="{{ route('working.ads.index') }}" class="halo-link-more" style="color:#000;">
                            <span class="halo-link-icon" style="background:rgba(0,0,0,0.06);color:#000;" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 12h14" />
                                    <path d="m13 6 6 6-6 6" />
                                </svg>
                            </span>
                            <span>View all content</span>
                        </a>
                    </div>
                @endif
            @else
                <div class="ss-empty">
                    <strong>No content yet</strong>
                    <p>New resources will appear here once published.</p>
                </div>
            @endif
        </div>
    </section>

    <section class="halo-section" id="events" aria-labelledby="events-heading" style="padding-top:48px;">
        <div class="halo-container">
            <div class="halo-intro-grid" style="margin-bottom:32px;">
                <div>
                    <p class="halo-eyebrow">Calendar</p>
                    <h2 id="events-heading" class="halo-section-title" style="margin-bottom:0;">Upcoming events</h2>
                </div>
                <div>
                    <p class="halo-intro-copy" style="font-size:20px;">
                        Meetups, workshops, and moments worth showing up for.
                    </p>
                </div>
            </div>

            @if($upcoming->count() > 0)
                <div class="ss-events">
                    @foreach($upcoming as $event)
                        @php
                            $isRegistered = auth()->check()
                                ? $event->attendees()->where('user_id', auth()->id())->exists()
                                : false;
                            $isFull = $event->max_attendees && $event->attendees()->count() >= $event->max_attendees;
                        @endphp
                        <article class="ss-event">
                            <div class="ss-event-date">
                                <strong>{{ $event->event_date->format('d') }}</strong>
                                <span>{{ $event->event_date->format('M') }}</span>
                            </div>
                            <div>
                                <h3>{{ $event->title }}</h3>
                                <div class="ss-event-meta">
                                    @if($event->event_time)
                                        {{ date('g:i A', strtotime($event->event_time)) }}
                                    @endif
                                    @if($event->location)
                                        · {{ $event->location }}
                                    @endif
                                </div>
                                <p>{{ \Illuminate\Support\Str::limit($event->description, 140) }}</p>
                                <div class="ss-event-actions">
                                    @auth
                                        @php
                                            $eventShowRoute = match ($user->role ?? null) {
                                                'guest' => 'guest.events.show',
                                                'non_working' => 'nonWorking.events.show',
                                                'working' => 'working.events.show',
                                                default => null,
                                            };
                                        @endphp
                                        @if($eventShowRoute && \Illuminate\Support\Facades\Route::has($eventShowRoute))
                                            <a href="{{ route($eventShowRoute, $event->id) }}" class="ss-chip">View details</a>
                                        @endif
                                        @if($isRegistered)
                                            <span class="ss-chip ss-chip-muted">Registered</span>
                                        @elseif($isFull)
                                            <span class="ss-chip ss-chip-muted">Event full</span>
                                        @elseif($eventShowRoute && \Illuminate\Support\Facades\Route::has($eventShowRoute))
                                            <a href="{{ route($eventShowRoute, $event->id) }}#register" class="ss-chip ss-chip-solid">
                                                Register
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}" class="ss-chip ss-chip-solid">
                                            Login to register
                                        </a>
                                    @endauth
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="ss-empty">
                    <strong>No upcoming events</strong>
                    <p>Check back soon for new dates on the calendar.</p>
                </div>
            @endif
        </div>
    </section>

    <section class="ss-cta-band" aria-label="Get started">
        <h2>Ready when you are</h2>
        <p>Jump into your dashboard and keep learning with the tools already waiting for you.</p>
        <div class="ss-cta-row">
            @auth
                <a href="{{ route($dashboardRoute) }}" class="halo-btn-pill" style="background:#fff;color:#000;">Go to dashboard</a>
            @else
                <a href="{{ route('login') }}" class="halo-btn-pill" style="background:#fff;color:#000;">Sign in</a>
                <a href="{{ route('register') }}" class="ss-btn-ghost">Create account</a>
            @endauth
        </div>
    </section>

    <footer class="ss-footer" id="contact">
        <div class="ss-footer-grid">
            <div>
                <div class="ss-footer-brand">{{ $appName }}</div>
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
                    <li>SmartSpend.edu.ph</li>
                    <li>Campus support desk</li>
                </ul>
            </div>
        </div>
        <div class="ss-footer-bottom">
            &copy; {{ date('Y') }} {{ $appName }}. All rights reserved.
        </div>
    </footer>

    @if($apkReady)
        <div class="ss-dl-bar" id="dlBar" role="region" aria-label="Download the mobile app">
            <p><strong>Track your allowance on the go.</strong> Download the {{ $appName }} APK — {{ $apkSize }} · not on the Play Store.</p>
            <a href="{{ route('app.download') }}" class="ss-dl-btn" data-dl download="{{ \App\Support\AndroidApp::downloadName() }}">
                <span>Download APK</span>
            </a>
            <button type="button" class="ss-dl-bar-close" id="dlBarClose" aria-label="Dismiss">&times;</button>
        </div>

        <div class="ss-dl-modal" id="dlModal" role="dialog" aria-modal="true" aria-labelledby="dlModalTitle">
            <div class="ss-dl-card">
                <h3 id="dlModalTitle">Stop guessing where your money went</h3>
                <p>
                    Install the {{ $appName }} app and track every peso of your allowance —
                    live balance, spending alerts, and weekly reports on your phone.
                </p>
                <ol class="ss-install">
                    <li><b>1</b><span>Tap download and wait for the file.</span></li>
                    <li><b>2</b><span>Open the downloaded APK.</span></li>
                    <li><b>3</b><span>Allow <em>Install unknown apps</em> for your browser when Android asks. You only need to do this once.</span></li>
                </ol>
                <a href="{{ route('app.download') }}" class="ss-dl-btn" data-dl download="{{ \App\Support\AndroidApp::downloadName() }}">
                    <span>
                        Download APK
                        <small>v{{ $apkVersion }} · {{ $apkSize }} · not on Play Store</small>
                    </span>
                </a>
                <button type="button" class="ss-dl-later" id="dlModalLater">Continue to the website</button>
            </div>
        </div>
    @endif

    <script src="{{ asset('js/theme-switch.js') }}"></script>
    <script src="{{ asset('js/halo-landing.js') }}" defer></script>
    @include('partials.sweetalert')
</body>
</html>
