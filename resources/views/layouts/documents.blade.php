<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Document Library') - {{ config('app.name', 'SmartSpend') }}</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/theme-switch.css') }}">
    <script>
        (function () {
            var dark = localStorage.getItem('darkMode') === 'enabled'
                || localStorage.getItem('ss_theme') === 'dark';
            if (dark) document.documentElement.classList.add('dark-mode');
            document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        })();
    </script>
    <!-- Custom CSS -->
    <style>
        :root {
            --primary-color: #0b1714;
            --secondary-color: #0e7c6b;
            --accent-color: #a16207;
            --light-gray: #f3f8f6;
            --dark-gray: #12332c;
            --bs-primary: #0e7c6b;
            --bs-primary-rgb: 14, 124, 107;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
        }

        .navbar-custom {
            background: #0b1714;
            box-shadow: none;
            border-bottom: 1px solid rgba(29,184,154,.18);
        }

        .document-card {
            transition: all 0.3s ease;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            height: 100%;
        }

        .document-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 28px rgba(16,32,24,.06);
            border-color: #0e7c6b;
        }

        .document-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }

        .featured-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #a16207;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            z-index: 1;
        }

        .category-badge {
            background-color: rgba(14,124,107,.1);
            color: #0e7c6b;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
        }

        .file-size-badge {
            background-color: #f5f5f5;
            color: #666;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 0.75rem;
        }

        .search-box {
            max-width: 600px;
            margin: 0 auto;
        }

        .hero-section {
            background: #0b1714;
            color: #e7f3ee;
            padding: 48px 0 40px;
            margin-bottom: 32px;
        }

        .sidebar-card {
            position: sticky;
            top: 20px;
        }

        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .stat-icon {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .footer {
            background-color: var(--primary-color);
            color: white;
            padding: 40px 0;
            margin-top: 60px;
        }

        .document-detail-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            overflow: hidden;
        }

        .viewer-container {
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            min-height: 500px;
        }

        .download-btn {
            background: #0e7c6b;
            border: none;
            padding: 10px 25px;
            border-radius: 999px;
            color: white;
            font-weight: 700;
        }

        .download-btn:hover {
            background: #0b5c4e;
            color: white;
        }

        .btn-outline-primary {
            border-color: var(--secondary-color);
            color: var(--secondary-color);
        }

        .btn-outline-primary:hover {
            background-color: var(--secondary-color);
            color: white;
        }

        .breadcrumb {
            background-color: transparent;
            padding: 0;
        }

        @media (max-width: 768px) {
            .hero-section {
                padding: 40px 0;
            }

            .document-card {
                margin-bottom: 20px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="{{ url('/') }}">
                <i class="fas fa-folder-open me-2"></i>
                <strong>{{ config('app.name', 'SmartSpend') }}</strong>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item me-2 d-flex align-items-center">
                        <x-theme-switch id="themeToggleDocuments" />
                    </li>
                         <li class="nav-item">
                        <a class="nav-link" href="{{ route('nonWorking.dashboard') }}">
                           <x-icon-dashboard class="me-1" />Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('nonWorking.documents.public.index') }}">
                            <i class="fas fa-home me-1"></i> Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('nonWorking.documents.public.index') }}?sort=featured">
                            <i class="fas fa-star me-1"></i> Featured
                        </a>
                    </li>
                    @auth
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i> {{ Auth::user()->name }}
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}">Dashboard</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item">
                                            <i class="fas fa-sign-out-alt me-1"></i> Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('login') }}">
                                <i class="fas fa-sign-in-alt me-1"></i> Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('register') }}">
                                <i class="fas fa-user-plus me-1"></i> Register
                            </a>
                        </li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main>
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><i class="fas fa-folder-open me-2"></i> Document Library</h5>
                    <p class="mt-3">Access and download documents shared by the administration.</p>
                    <div class="mt-3">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled mt-3">
                        <li><a href="{{ route('nonWorking.documents.public.index') }}" class="text-white-50 text-decoration-none">Home</a></li>
                        <li><a href="{{ route('nonWorking.documents.public.index') }}?sort=featured" class="text-white-50 text-decoration-none">Featured Documents</a></li>
                        <li><a href="{{ route('nonWorking.documents.public.index') }}?sort=latest" class="text-white-50 text-decoration-none">Latest Documents</a></li>
                        <li><a href="#" class="text-white-50 text-decoration-none">Help & Support</a></li>
                    </ul>
                </div>
                <div class="col-md-4 mb-4">
                    <h5>Contact Info</h5>
                    <ul class="list-unstyled mt-3">
                        <li class="mb-2"><i class="fas fa-envelope me-2"></i> support@example.com</li>
                        <li class="mb-2"><i class="fas fa-phone me-2"></i> +1 234 567 8900</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i> 123 Document Street, City, Country</li>
                    </ul>
                </div>
            </div>
            <hr class="bg-light">
            <div class="text-center pt-3">
                <p class="mb-0">&copy; {{ date('Y') }} {{ config('app.name', 'SmartSpend') }}. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- Custom Scripts -->
    <script>
        $(document).ready(function() {
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                $('.alert').fadeOut('slow');
            }, 5000);

            // Smooth scrolling for anchor links
            $('a[href^="#"]').on('click', function(event) {
                if (this.hash !== "") {
                    event.preventDefault();
                    const hash = this.hash;
                    $('html, body').animate({
                        scrollTop: $(hash).offset().top - 70
                    }, 800);
                }
            });

            // Document card hover effect enhancement
            $('.document-card').hover(
                function() {
                    $(this).find('.document-icon').css('transform', 'scale(1.1)');
                },
                function() {
                    $(this).find('.document-icon').css('transform', 'scale(1)');
                }
            );

            // Copy link to clipboard
            $('.copy-link').click(function(e) {
                e.preventDefault();
                const url = $(this).attr('href');
                navigator.clipboard.writeText(url).then(function() {
                    alert('Link copied to clipboard!');
                });
            });
        });
    </script>

    <script src="{{ asset('js/theme-switch.js') }}"></script>
    @stack('scripts')
</body>
</html>
