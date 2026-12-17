<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin — UMKM Connect')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') . '?v=' . filemtime(public_path('assets/css/app.css')) }}">
</head>
<body>
    @php
        $adminDashboardUrl = Route::has('admin.dashboard') ? route('admin.dashboard') : url('/');
        $verificationsUrl = Route::has('admin.businesses.index') ? route('admin.businesses.index') : '#';
        $publicHomeUrl = Route::has('home') ? route('home') : url('/');
        $regionalUrl = Route::has('marketplace.regional') ? route('marketplace.regional') : $publicHomeUrl;
        $logoutUrl = Route::has('logout') ? route('logout') : '#';
    @endphp

    <div class="app-shell">
        <div class="sidebar-backdrop" data-sidebar-backdrop></div>

        <aside class="sidebar sidebar--admin" data-sidebar aria-label="Menu Administrator Platform">
            <div class="sidebar-header">
                <a href="{{ $adminDashboardUrl }}" class="sidebar-brand">
                    <span class="brand-mark" aria-hidden="true">UC</span>
                    <span>UMKM CONNECT</span>
                </a>
                <button type="button" class="sidebar-close" aria-label="Tutup menu" data-sidebar-close>&times;</button>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">Tata Kelola Platform</span>
                <a href="{{ $adminDashboardUrl }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="9" rx="1" />
                            <rect x="14" y="3" width="7" height="5" rx="1" />
                            <rect x="14" y="12" width="7" height="9" rx="1" />
                            <rect x="3" y="16" width="7" height="5" rx="1" />
                        </svg>
                        <span>Overview Ekosistem</span>
                    </span>
                </a>
                <a href="{{ $verificationsUrl }}" class="sidebar-link {{ request()->routeIs('admin.businesses.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M9 12l2 2 4-4" />
                            <path d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z" />
                        </svg>
                        <span>Verifikasi UMKM</span>
                    </span>
                </a>
                <a href="{{ $regionalUrl }}" class="sidebar-link">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M3 20h18M6 16v-5M12 16V7M18 16v-8" />
                        </svg>
                        <span>Data Regional</span>
                    </span>
                </a>
            </nav>
        </aside>

        <div class="main-panel">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="sidebar-toggle" aria-label="Buka menu" data-sidebar-toggle>
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <span>Menu</span>
                    </button>
                    <strong>@yield('page_title', 'Panel Administrator')</strong>
                    <span class="badge badge-info">Admin</span>
                    <span class="sync-status">
                        <span class="sync-dot" aria-hidden="true"></span>
                        <span>ONLINE</span>
                    </span>
                </div>

                <div class="topbar-right">
                    <a href="{{ $publicHomeUrl }}" class="btn btn-outline btn-sm">Beranda Publik</a>
                    <form action="{{ $logoutUrl }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="content-body">
                <x-alert />
                @yield('content')
            </main>
        </div>
    </div>

    <nav class="mobile-bottom-nav" aria-label="Navigasi Admin Mobile">
        <a href="{{ $adminDashboardUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="3" y="3" width="7" height="9" rx="1" />
                <rect x="14" y="3" width="7" height="5" rx="1" />
                <rect x="14" y="12" width="7" height="9" rx="1" />
                <rect x="3" y="16" width="7" height="5" rx="1" />
            </svg>
            <span>Overview</span>
        </a>
        <a href="{{ $verificationsUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('admin.businesses.*') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M9 12l2 2 4-4" />
                <path d="M12 2l7 4v6c0 5-3.5 9-7 10-3.5-1-7-5-7-10V6l7-4z" />
            </svg>
            <span>Verifikasi</span>
        </a>
        <a href="{{ $publicHomeUrl }}" class="mobile-bottom-nav-item">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M3 10.5L12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
            </svg>
            <span>Beranda</span>
        </a>
    </nav>

    <script src="{{ asset('assets/js/app.js') . '?v=' . filemtime(public_path('assets/js/app.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
