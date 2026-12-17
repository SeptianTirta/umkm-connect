<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UMKM Connect — Ekosistem Bisnis Lokal Terintegrasi')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') . '?v=' . filemtime(public_path('assets/css/app.css')) }}">
</head>
<body>
    @php
        $homeUrl = Route::has('home') ? route('home') : url('/');
        $marketplaceUrl = route('marketplace.catalog');
        $creativeUrl = Route::has('marketplace.creative') ? route('marketplace.creative') : $homeUrl;
        $regionalUrl = Route::has('marketplace.regional') ? route('marketplace.regional') : $homeUrl;
        $cartUrl = route('cart.index');
        $loginUrl = Route::has('login') ? route('login') : '#';
        $registerUrl = Route::has('register') ? route('register') : '#';

        $cartItemCount = 0;
        if (auth()->check()) {
            $user = auth()->user();
            if ($user->role === 'customer') {
                $cartItemCount = (int) ($user->cart?->items()->sum('qty') ?? 0);
            } elseif (in_array($user->role, ['umkm_owner', 'creative_partner'], true)) {
                $business = $user->currentBusiness();
                if ($business) {
                    $cartItemCount = (int) \App\Models\CartItem::query()
                        ->whereHas('product', fn ($query) => $query->where('business_id', $business->id))
                        ->sum('qty');
                }
            }
        }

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
            <div class="navbar-primary-group">
                <a href="{{ $homeUrl }}" class="navbar-brand">
                    <span class="brand-mark" aria-hidden="true">UC</span>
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
                    <button type="submit" class="btn btn-primary btn-sm">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path d="M21 21l-4.35-4.35" />
                        </svg>
                        <span>Cari</span>
                    </button>
                </form>
            </div>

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
            </nav>

            <div class="navbar-actions">
                @auth
                    @if (in_array(auth()->user()->role, ['customer', 'umkm_owner', 'creative_partner'], true))
                        <a href="{{ $cartUrl }}" class="nav-link {{ request()->routeIs('cart.*') ? 'is-active' : '' }}">
                            <span>Keranjang</span>
                            <span class="cart-count">{{ $cartItemCount }}</span>
                        </a>
                    @endif
                @endauth

                @auth
                    @if (auth()->user()->role === 'customer')
                        <a href="{{ route('orders.index') }}" class="btn btn-accent btn-sm">Pesanan Saya</a>
                    @else
                        <a href="{{ $panelUrl }}" class="btn btn-accent btn-sm">Dashboard</a>
                    @endif
                    <form action="{{ route('logout') }}" method="POST" class="navbar-logout-form">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                @else
                    <a href="{{ $loginUrl }}" class="btn btn-secondary btn-sm">Masuk</a>
                    <a href="{{ $registerUrl }}" class="btn btn-accent btn-sm">Daftar Mitra</a>
                @endauth
            </div>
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
        <div class="container flex-between flex-wrap gap-md">
            <span>&copy; {{ date('Y') }} UMKM Connect — Ekosistem Bisnis Lokal Terintegrasi.</span>
            <span>Mendukung UMKM Lokal &amp; Pelaku Jasa Kreatif Nusantara.</span>
        </div>
    </footer>

    <nav class="mobile-bottom-nav" aria-label="Navigasi Cepat Mobile">
        <a href="{{ $homeUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('home') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M3 10.5L12 3l9 7.5V21a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" />
            </svg>
            <span>Beranda</span>
        </a>
        <a href="{{ $marketplaceUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('marketplace.catalog', 'marketplace.item.show', 'marketplace.store.show') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="3" y="4" width="7" height="7" rx="1" />
                <rect x="14" y="4" width="7" height="7" rx="1" />
                <rect x="3" y="14" width="7" height="7" rx="1" />
                <rect x="14" y="14" width="7" height="7" rx="1" />
            </svg>
            <span>Katalog</span>
        </a>
        <a href="{{ $creativeUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('marketplace.creative') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z" />
            </svg>
            <span>Jasa</span>
        </a>
        @auth
            @if (in_array(auth()->user()->role, ['customer', 'umkm_owner', 'creative_partner'], true))
                <a href="{{ $cartUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('cart.*') ? 'is-active' : '' }}">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="9" cy="20" r="1.5" />
                        <circle cx="18" cy="20" r="1.5" />
                        <path d="M2 3h3l2.5 12h11l2-8H6" />
                    </svg>
                    <span>Keranjang ({{ $cartItemCount }})</span>
                </a>
            @endif
            <a href="{{ $panelUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('orders.*', 'dashboard*', 'admin.*') ? 'is-active' : '' }}">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21a8 8 0 0 1 16 0" />
                </svg>
                <span>{{ auth()->user()->role === 'customer' ? 'Pesanan' : 'Panel' }}</span>
            </a>
        @else
            <a href="{{ $regionalUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('marketplace.regional') ? 'is-active' : '' }}">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M3 20h18M6 16v-5M12 16V7M18 16v-8" />
                </svg>
                <span>Regional</span>
            </a>
            <a href="{{ $loginUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('login', 'register') ? 'is-active' : '' }}">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                </svg>
                <span>Masuk</span>
            </a>
        @endauth
    </nav>

    <script src="{{ asset('assets/js/app.js') . '?v=' . filemtime(public_path('assets/js/app.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
