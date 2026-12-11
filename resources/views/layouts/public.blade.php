<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UMKM CONNECT — Ekosistem Bisnis Lokal Terintegrasi')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    @php
        $homeUrl = Route::has('home') ? route('home') : url('/');
        $marketplaceUrl = Route::has('marketplace.catalog') ? route('marketplace.catalog') : $homeUrl;
        $creativeUrl = Route::has('marketplace.creative') ? route('marketplace.creative') : $homeUrl;
        $regionalUrl = Route::has('marketplace.regional') ? route('marketplace.regional') : $homeUrl;
        $cartUrl = route('cart.index');
        $loginUrl = Route::has('login') ? route('login') : '#';
        $registerUrl = Route::has('register') ? route('register') : '#';

        $cartItemCount = auth()->check() && auth()->user()->role === 'customer'
            ? (auth()->user()->cart?->items()->sum('qty') ?? 0)
            : 0;

        $panelUrl = $homeUrl;
        if (auth()->check()) {
            $role = auth()->user()->role;
            if ($role === 'admin' && Route::has('admin.dashboard')) {
                $panelUrl = route('admin.dashboard');
            } elseif (in_array($role, ['umkm_owner', 'creative_partner'], true) && Route::has('dashboard')) {
                $panelUrl = route('dashboard');
            } elseif ($role === 'customer' && Route::has('orders.index')) {
                $panelUrl = route('orders.index');
            }
        }
    @endphp

    <header class="navbar">
        <div class="container navbar-inner">
            <a href="{{ $homeUrl }}" class="navbar-brand">
                <span class="brand-mark">UC</span>
                <span>UMKM CONNECT</span>
            </a>

            <form action="{{ $marketplaceUrl }}" method="GET" class="navbar-search" role="search">
                <label class="sr-only" for="quick-search">Cari produk atau jasa</label>
                <input
                    type="search"
                    name="q"
                    id="quick-search"
                    value="{{ request('q') }}"
                    class="form-control"
                    placeholder="Cari produk lokal atau jasa kreatif..."
                    aria-label="Cari produk atau jasa"
                >
                <label class="sr-only" for="quick-search-city">Filter kota</label>
                <input
                    type="search"
                    name="city"
                    id="quick-search-city"
                    value="{{ request('city') }}"
                    class="form-control"
                    placeholder="Kota"
                    aria-label="Filter kota atau wilayah"
                >
                <button type="submit" class="btn btn-primary">Cari</button>
            </form>

            <nav class="navbar-nav" aria-label="Navigasi Utama">
                <a href="{{ $marketplaceUrl }}" class="nav-link {{ request()->routeIs('marketplace.catalog', 'marketplace.item.show', 'marketplace.store.show') ? 'is-active' : '' }}">
                    Marketplace
                </a>
                <a href="{{ $creativeUrl }}" class="nav-link {{ request()->routeIs('marketplace.creative') ? 'is-active' : '' }}">
                    Jasa Kreatif
                </a>
                <a href="{{ $regionalUrl }}" class="nav-link {{ request()->routeIs('marketplace.regional') ? 'is-active' : '' }}">
                    Data Regional
                </a>
                <a href="{{ $cartUrl }}" class="nav-link {{ request()->routeIs('cart.*') ? 'is-active' : '' }}">
                    <span>Keranjang</span>
                    <span class="cart-count">{{ $cartItemCount }}</span>
                </a>

                @auth
                    @if (auth()->user()->role === 'customer')
                        <a href="{{ route('orders.index') }}" class="btn btn-primary btn-sm">Pesanan Saya</a>
                    @else
                        <a href="{{ $panelUrl }}" class="btn btn-primary btn-sm">Dashboard</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="navbar-logout-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ $loginUrl }}" class="btn btn-secondary btn-sm">Masuk</a>
                    <a href="{{ $registerUrl }}" class="btn btn-primary btn-sm">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container page-main">
        @hasSection('alerts')
            @yield('alerts')
        @else
            <x-alert />
        @endif
        @yield('content')
    </main>

    <footer class="footer">
        <div class="container flex-between flex-wrap">
            <span>&copy; {{ date('Y') }} UMKM CONNECT — Integrated Regional Business Ecosystem.</span>
            <span>Mendukung UMKM Lokal &amp; Pelaku Jasa Kreatif Daerah.</span>
        </div>
    </footer>

    <script src="{{ asset('assets/js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
