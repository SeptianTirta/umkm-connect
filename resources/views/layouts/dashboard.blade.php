<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Usaha — UMKM Connect')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') . '?v=' . filemtime(public_path('assets/css/app.css')) }}">
</head>
<body>
    @php
        $user = auth()->user();
        $business = $currentBusiness ?? ($user ? $user->currentBusiness() : null);
        $pendingOrdersCount = $newOrdersCount ?? ($business ? $business->orders()->whereIn('status', ['pending_payment', 'paid'])->count() : 0);

        $dashboardUrl = Route::has('dashboard') ? route('dashboard') : url('/');
        $productsUrl = Route::has('dashboard.products.index') ? route('dashboard.products.index') : '#';
        $ordersUrl = Route::has('dashboard.orders.index') ? route('dashboard.orders.index') : '#';
        $posUrl = Route::has('dashboard.pos.create') ? route('dashboard.pos.create') : '#';
        $financeUrl = route('dashboard.finance.index');
        $aiUrl = Route::has('dashboard.ai.index') ? route('dashboard.ai.index') : '#';
        $profileUrl = Route::has('dashboard.business.edit') ? route('dashboard.business.edit') : '#';
        $publicStoreUrl = ($business && Route::has('marketplace.store.show')) ? route('marketplace.store.show', $business->slug) : (Route::has('home') ? route('home') : url('/'));
        $logoutUrl = Route::has('logout') ? route('logout') : '#';
    @endphp

    <div class="app-shell">
        <div class="sidebar-backdrop" data-sidebar-backdrop></div>

        <aside class="sidebar" data-sidebar aria-label="Menu Operasional UMKM">
            <div class="sidebar-header">
                <a href="{{ $dashboardUrl }}" class="sidebar-brand">
                    <span class="brand-mark" aria-hidden="true">UC</span>
                    <span>UMKM CONNECT</span>
                </a>
                <button type="button" class="sidebar-close" aria-label="Tutup menu" data-sidebar-close>&times;</button>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">Operasional</span>
                <a href="{{ $dashboardUrl }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="9" rx="1" />
                            <rect x="14" y="3" width="7" height="5" rx="1" />
                            <rect x="14" y="12" width="7" height="9" rx="1" />
                            <rect x="3" y="16" width="7" height="5" rx="1" />
                        </svg>
                        <span>Ringkasan Dashboard</span>
                    </span>
                </a>
                <a href="{{ $posUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.pos.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="14" rx="2" />
                            <path d="M7 20h10M9 10h6M9 14h2" />
                        </svg>
                        <span>Kasir (POS)</span>
                    </span>
                </a>
                <a href="{{ $productsUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.products.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                            <path d="M3 8l9 5 9-5M12 13v8" />
                        </svg>
                        <span>Produk &amp; Jasa</span>
                    </span>
                </a>
                <a href="{{ route('dashboard.inventories.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.inventories.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h10" />
                        </svg>
                        <span>Inventaris</span>
                    </span>
                </a>
                <a href="{{ route('dashboard.suppliers.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.suppliers.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M3 7h11v10H3zM14 10h4l3 3v4h-7" />
                            <circle cx="7" cy="19" r="2" />
                            <circle cx="18" cy="19" r="2" />
                        </svg>
                        <span>Pemasok</span>
                    </span>
                </a>
                <a href="{{ route('dashboard.purchase-orders.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.purchase-orders.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                            <rect x="9" y="3" width="6" height="4" rx="1" />
                            <path d="M9 12h6M9 16h4" />
                        </svg>
                        <span>Purchase Order</span>
                    </span>
                </a>
                <a href="{{ $ordersUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.orders.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                            <path d="M3 6h18M16 10a4 4 0 0 1-8 0" />
                        </svg>
                        <span>Pesanan Masuk</span>
                    </span>
                    @if ($pendingOrdersCount > 0)
                        <span class="cart-count">{{ $pendingOrdersCount }}</span>
                    @endif
                </a>

                <span class="sidebar-section-label">Keuangan &amp; Analitik</span>
                <a href="{{ $financeUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.finance.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M3 3v18h18" />
                            <path d="M7 14l4-4 4 3 5-6" />
                        </svg>
                        <span>Keuangan &amp; Arus Kas</span>
                    </span>
                </a>
                <a href="{{ $aiUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.ai.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z" />
                        </svg>
                        <span>AI Business Assistant</span>
                    </span>
                </a>

                <span class="sidebar-section-label">Pengaturan</span>
                <a href="{{ $profileUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.business.*') ? 'is-active' : '' }}">
                    <span class="sidebar-link-main">
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M3 9l1-5h16l1 5M5 9v11h14V9M9 20v-6h6v6" />
                        </svg>
                        <span>Profil Usaha</span>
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
                    <div>
                        <strong>{{ $business?->name ?? ($user?->name ?? 'Usaha Saya') }}</strong>
                    </div>
                    @if ($business)
                        <x-status-badge :status="$business->verification_status" />
                    @endif
                    <span class="sync-status" title="Koneksi sistem sinkron">
                        <span class="sync-dot" aria-hidden="true"></span>
                        <span>ONLINE</span>
                    </span>
                </div>

                <div class="topbar-right">
                    <span class="text-sm text-muted">{{ now()->format('d M Y') }}</span>
                    <a href="{{ $publicStoreUrl }}" class="btn btn-outline btn-sm">Lihat Toko Publik</a>
                    <form action="{{ $logoutUrl }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
                    </form>
                </div>
            </header>

            <main class="content-body">
                @hasSection('alerts')
                    @yield('alerts')
                @else
                    <x-alert />
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <nav class="mobile-bottom-nav" aria-label="Navigasi Dashboard Mobile">
        <a href="{{ $dashboardUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="3" y="3" width="7" height="9" rx="1" />
                <rect x="14" y="3" width="7" height="5" rx="1" />
                <rect x="14" y="12" width="7" height="9" rx="1" />
                <rect x="3" y="16" width="7" height="5" rx="1" />
            </svg>
            <span>Ringkasan</span>
        </a>
        <a href="{{ $posUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('dashboard.pos.*') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="3" y="4" width="18" height="14" rx="2" />
                <path d="M7 20h10M9 10h6" />
            </svg>
            <span>Kasir POS</span>
        </a>
        <a href="{{ $ordersUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('dashboard.orders.*') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z" />
                <path d="M3 6h18" />
            </svg>
            <span>Pesanan</span>
        </a>
        <a href="{{ $productsUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('dashboard.products.*') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
            </svg>
            <span>Produk</span>
        </a>
        <a href="{{ $profileUrl }}" class="mobile-bottom-nav-item {{ request()->routeIs('dashboard.business.*') ? 'is-active' : '' }}">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path d="M3 9l1-5h16l1 5M5 9v11h14V9" />
            </svg>
            <span>Profil</span>
        </a>
    </nav>

    <script src="{{ asset('assets/js/app.js') . '?v=' . filemtime(public_path('assets/js/app.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
