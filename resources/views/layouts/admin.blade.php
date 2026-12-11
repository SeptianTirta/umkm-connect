<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Admin — UMKM CONNECT')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    @php
        $adminDashboardUrl = Route::has('admin.dashboard') ? route('admin.dashboard') : url('/');
        $verificationsUrl = Route::has('admin.businesses.index') ? route('admin.businesses.index') : '#';
        $categoriesUrl = Route::has('admin.categories.index') ? route('admin.categories.index') : '#';
        $moderationUrl = Route::has('admin.moderation.index') ? route('admin.moderation.index') : '#';
        $publicHomeUrl = Route::has('home') ? route('home') : url('/');
        $logoutUrl = Route::has('logout') ? route('logout') : '#';
    @endphp

    <div class="app-shell">
        <div class="sidebar-backdrop" data-sidebar-backdrop></div>

        <aside class="sidebar sidebar--admin" data-sidebar aria-label="Menu Administrator Platform">
            <div class="sidebar-header">
                <a href="{{ $adminDashboardUrl }}" class="sidebar-brand">
                    <span class="brand-mark">UC</span>
                    <span>Admin Platform</span>
                </a>
                <button type="button" class="sidebar-close" aria-label="Tutup menu" data-sidebar-close>&times;</button>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">Tata Kelola Platform</span>
                <a href="{{ $adminDashboardUrl }}" class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                    <span>Overview Ekosistem</span>
                </a>
                <a href="{{ $verificationsUrl }}" class="sidebar-link {{ request()->routeIs('admin.businesses.*') ? 'is-active' : '' }}">
                    <span>Verifikasi UMKM</span>
                </a>
                <a href="{{ $categoriesUrl }}" class="sidebar-link {{ request()->routeIs('admin.categories.*') ? 'is-active' : '' }}">
                    <span>Master Kategori</span>
                </a>
                <a href="{{ $moderationUrl }}" class="sidebar-link {{ request()->routeIs('admin.moderation.*') ? 'is-active' : '' }}">
                    <span>Moderasi</span>
                </a>
            </nav>
        </aside>

        <div class="main-panel">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="sidebar-toggle" aria-label="Buka menu" data-sidebar-toggle>
                        Menu
                    </button>
                    <strong>@yield('page_title', 'Panel Administrator')</strong>
                    <span class="badge badge-info">Admin</span>
                </div>

                <div class="topbar-right">
                    <a href="{{ $publicHomeUrl }}" class="btn btn-secondary btn-sm">Beranda Publik</a>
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

    <script src="{{ asset('assets/js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
