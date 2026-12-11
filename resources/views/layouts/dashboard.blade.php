<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Usaha — UMKM CONNECT')</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body>
    @php
        $user = auth()->user();
        $business = $currentBusiness ?? ($user ? $user->currentBusiness() : null);
        $pendingOrdersCount = $newOrdersCount ?? ($business ? $business->orders()->whereIn('status', ['pending_payment', 'paid'])->count() : 0);

        $dashboardUrl = Route::has('dashboard') ? route('dashboard') : url('/');
        $productsUrl = Route::has('dashboard.products.index') ? route('dashboard.products.index') : '#';
        $ordersUrl = Route::has('dashboard.orders.index') ? route('dashboard.orders.index') : '#';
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
                    <span class="brand-mark">UC</span>
                    <span>Panel UMKM</span>
                </a>
                <button type="button" class="sidebar-close" aria-label="Tutup menu" data-sidebar-close>&times;</button>
            </div>

            <nav class="sidebar-nav">
                <span class="sidebar-section-label">Operasional</span>
                <a href="{{ $dashboardUrl }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                    <span>Ringkasan Dashboard</span>
                </a>
                <a href="{{ $productsUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.products.*') ? 'is-active' : '' }}">
                    <span>Produk &amp; Jasa</span>
                </a>
                <a href="{{ route('dashboard.inventories.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.inventories.*', 'dashboard.suppliers.*', 'dashboard.purchase-orders.*') ? 'is-active' : '' }}">
                    <span>Inventaris</span>
                </a>
                <a href="{{ route('dashboard.suppliers.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.suppliers.*') ? 'is-active' : '' }}">
                    <span>Pemasok</span>
                </a>
                <a href="{{ route('dashboard.purchase-orders.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.purchase-orders.*') ? 'is-active' : '' }}">
                    <span>Purchase Order</span>
                </a>
                <a href="{{ $ordersUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.orders.*') ? 'is-active' : '' }}">
                    <span>Pesanan Masuk</span>
                    @if ($pendingOrdersCount > 0)
                        <span class="cart-count">{{ $pendingOrdersCount }}</span>
                    @endif
                </a>
                <a href="{{ route('dashboard.pos.create') }}" class="sidebar-link {{ request()->routeIs('dashboard.pos.*') ? 'is-active' : '' }}">
                    <span>Kasir (POS)</span>
                </a>

                <span class="sidebar-section-label">Keuangan &amp; Analitik</span>
                <a href="{{ $financeUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.finance.*') ? 'is-active' : '' }}">
                    <span>Keuangan &amp; Arus Kas</span>
                </a>
                <a href="{{ $aiUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.ai.*') ? 'is-active' : '' }}">
                    <span>AI Business Assistant</span>
                </a>

                <span class="sidebar-section-label">Pengaturan</span>
                <a href="{{ $profileUrl }}" class="sidebar-link {{ request()->routeIs('dashboard.business.*') ? 'is-active' : '' }}">
                    <span>Profil Usaha</span>
                </a>
            </nav>
        </aside>

        <div class="main-panel">
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="sidebar-toggle" aria-label="Buka menu" data-sidebar-toggle>
                        Menu
                    </button>
                    <div>
                        <strong>{{ $business?->name ?? ($user?->name ?? 'Usaha Saya') }}</strong>
                    </div>
                    @if ($business)
                        <x-status-badge :status="$business->verification_status" />
                    @endif
                </div>

                <div class="topbar-right">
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

    <script src="{{ asset('assets/js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
