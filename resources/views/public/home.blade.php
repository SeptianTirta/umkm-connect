@extends('layouts.public')

@section('title', 'UMKM CONNECT — Marketplace Usaha Lokal')

@section('content')
    <section class="marketplace-hero">
        <div class="marketplace-hero-content">
            <span class="eyebrow">Ekosistem bisnis lokal terintegrasi</span>
            <h1>Temukan produk lokal dan jasa kreatif terbaik.</h1>
            <p>Jelajahi usaha terverifikasi dari berbagai wilayah dan dukung pertumbuhan ekonomi daerah.</p>
            <div class="action-group">
                <a class="btn btn-primary" href="{{ route('marketplace.catalog') }}">Jelajahi Marketplace</a>
                <a class="btn btn-outline" href="{{ route('marketplace.creative') }}">Lihat Jasa Kreatif</a>
            </div>
        </div>
        <div class="marketplace-stats" aria-label="Ringkasan ekosistem publik">
            <x-metric-card title="UMKM Terverifikasi" :value="number_format($businessCount)" subtitle="Usaha aktif di marketplace" />
            <x-metric-card title="Produk Fisik" :value="number_format($physicalCount)" subtitle="Produk aktif" variant="primary" />
            <x-metric-card title="Jasa Kreatif" :value="number_format($creativeCount)" subtitle="Paket layanan aktif" variant="warning" />
        </div>
    </section>

    <form action="{{ route('marketplace.catalog') }}" method="GET" class="marketplace-region-search card">
        <div class="form-group">
            <label for="home-city">Kota / Kabupaten</label>
            <select class="form-control" id="home-city" name="city">
                <option value="">Semua wilayah</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="home-district">Kecamatan</label>
            <select class="form-control" id="home-district" name="district">
                <option value="">Semua kecamatan</option>
                @foreach ($districts as $district)
                    <option value="{{ $district }}" @selected(request('district') === $district)>{{ $district }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Cari di Wilayah Ini</button>
    </form>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Jelajahi kategori</h2>
                <p class="text-muted">Temukan kebutuhan dari kategori usaha lokal.</p>
            </div>
            <a href="{{ route('marketplace.catalog') }}">Semua katalog</a>
        </div>
        @if ($categories->isNotEmpty())
            <div class="category-list">
                @foreach ($categories as $category)
                    <a class="category-chip" href="{{ route('marketplace.catalog', ['category' => $category->slug]) }}">
                        {{ $category->name }}
                        <x-status-badge :status="$category->type === 'creative' ? 'creative_service' : 'physical'" />
                    </a>
                @endforeach
            </div>
        @else
            <x-empty-state title="Kategori belum tersedia" description="Kategori produk dan jasa akan muncul di sini." />
        @endif
    </section>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Produk lokal terbaru</h2>
                <p class="text-muted">Produk fisik dari usaha terverifikasi.</p>
            </div>
            <a href="{{ route('marketplace.catalog', ['type' => 'physical']) }}">Lihat semua produk</a>
        </div>
        @if ($featuredProducts->isNotEmpty())
            <div class="product-grid">
                @foreach ($featuredProducts as $product)
                    @include('public.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @else
            <x-empty-state title="Belum ada produk fisik" description="Produk baru dari usaha lokal akan ditampilkan di sini." />
        @endif
    </section>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Paket jasa kreatif</h2>
                <p class="text-muted">Temukan layanan dari mitra kreatif daerah.</p>
            </div>
            <a href="{{ route('marketplace.creative') }}">Lihat direktori kreatif</a>
        </div>
        @if ($creativeServices->isNotEmpty())
            <div class="product-grid">
                @foreach ($creativeServices as $product)
                    @include('public.partials.product-card', ['product' => $product])
                @endforeach
            </div>
        @else
            <x-empty-state title="Belum ada jasa kreatif" description="Paket layanan mitra kreatif akan ditampilkan di sini." />
        @endif
    </section>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Usaha terverifikasi terbaru</h2>
                <p class="text-muted">Kenali toko dan studio kreatif di sekitar Anda.</p>
            </div>
        </div>
        @if ($recentBusinesses->isNotEmpty())
            <div class="store-grid">
                @foreach ($recentBusinesses as $business)
                    <a class="store-card" href="{{ route('marketplace.store.show', $business->slug) }}">
                        <span class="store-avatar">{{ strtoupper(substr($business->name, 0, 1)) }}</span>
                        <span class="store-card-content">
                            <strong>{{ $business->name }}</strong>
                            <span>{{ $business->category?->name }} · {{ $business->city }}</span>
                            <x-status-badge :status="$business->verification_status" />
                        </span>
                    </a>
                @endforeach
            </div>
        @else
            <x-empty-state title="Belum ada usaha terverifikasi" description="Toko dan studio yang telah disetujui akan tampil di sini." />
        @endif
    </section>
@endsection
