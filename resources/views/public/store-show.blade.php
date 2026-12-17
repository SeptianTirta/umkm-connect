@extends('layouts.public')

@section('title', $business->name.' — UMKM Connect')

@section('content')
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('marketplace.catalog') }}">Marketplace</a>
        <span aria-hidden="true">/</span>
        <span>{{ $business->name }}</span>
    </nav>

    <section class="store-profile card">
        <div class="store-profile-avatar">
            @if ($business->logo_path)
                <img src="{{ asset('storage/'.$business->logo_path) }}" alt="Logo {{ $business->name }}">
            @else
                <span>{{ strtoupper(substr($business->name, 0, 1)) }}</span>
            @endif
        </div>
        <div class="store-profile-content">
            <div class="action-group">
                <x-status-badge :status="$business->verification_status" />
                <x-status-badge :status="$business->business_type === 'creative' ? 'creative_service' : 'physical'" />
                @if ($business->category)
                    <span class="badge badge-neutral">{{ $business->category->name }}</span>
                @endif
            </div>
            <h1>{{ $business->name }}</h1>
            <p class="text-sm text-muted">Dikelola oleh <strong>{{ $business->user?->name }}</strong></p>

            <div class="store-story-box">
                &ldquo;{{ $business->description ?: 'Usaha lokal terverifikasi yang menghadirkan produk dan layanan berkualitas melalui ekosistem UMKM Connect.' }}&rdquo;
            </div>

            <div class="store-location-grid" aria-label="Lokasi produksi usaha">
                <div class="store-location-pill">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10z" />
                        <circle cx="12" cy="11" r="2.2" />
                    </svg>
                    <span><strong>Lokasi Produksi:</strong> {{ $business->address }}, {{ $business->district }}, {{ $business->city }}</span>
                </div>
                <div class="store-location-pill">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                    </svg>
                    <span><strong>Katalog Aktif:</strong> {{ $products->total() }} item</span>
                </div>
            </div>
        </div>
    </section>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Produk &amp; Jasa {{ $business->name }}</h2>
                <p class="text-muted">Seluruh item aktif yang siap dipesan langsung dari toko ini.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="{{ route('marketplace.catalog') }}">Lihat Semua Toko</a>
        </div>
        @if ($products->isNotEmpty())
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('public.partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @else
            <x-empty-state title="Belum ada produk atau jasa aktif" description="Usaha ini belum menampilkan item di katalognya." />
        @endif
    </section>
@endsection
