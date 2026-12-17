@extends('layouts.public')

@section('title', 'Katalog Marketplace — UMKM Connect')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">Eksplorasi Lokal</span>
            <h1 class="page-title mt-sm">Katalog Produk &amp; Jasa</h1>
            <p class="page-subtitle">Jelajahi produk fisik dan layanan mitra kreatif dari usaha yang telah terverifikasi.</p>
        </div>
        <a href="{{ route('marketplace.creative') }}" class="btn btn-outline">Direktori Jasa Kreatif</a>
    </header>

    @if ($categories->isNotEmpty())
        <div class="filter-tabs mb-md" aria-label="Filter cepat kategori">
            <a
                class="filter-tab {{ empty($filters['category']) ? 'is-active' : '' }}"
                href="{{ route('marketplace.catalog', array_filter(request()->except('category', 'page'))) }}"
            >
                Semua Kategori
            </a>
            @foreach ($categories as $category)
                <a
                    class="filter-tab {{ ($filters['category'] ?? '') === $category->slug ? 'is-active' : '' }}"
                    href="{{ route('marketplace.catalog', array_merge(request()->except('page'), ['category' => $category->slug])) }}"
                >
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
    @endif

    <form action="{{ route('marketplace.catalog') }}" method="GET" class="card card--sand catalog-filters">
        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="catalog-q">Kata kunci</label>
                <input class="form-control" id="catalog-q" name="q" value="{{ $filters['q'] ?? '' }}" type="search" placeholder="Nama produk atau kata kunci...">
            </div>
            <div class="form-group">
                <label class="form-label" for="catalog-type">Jenis item</label>
                <select class="form-control" id="catalog-type" name="type">
                    <option value="">Semua jenis</option>
                    <option value="physical" @selected(($filters['type'] ?? '') === 'physical')>Produk fisik</option>
                    <option value="creative_service" @selected(($filters['type'] ?? '') === 'creative_service')>Jasa kreatif</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="catalog-category">Kategori</label>
                <select class="form-control" id="catalog-category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="catalog-city">Kota / Kabupaten</label>
                <select class="form-control" id="catalog-city" name="city">
                    <option value="">Semua wilayah</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="catalog-district">Kecamatan</label>
                <select class="form-control" id="catalog-district" name="district">
                    <option value="">Semua kecamatan</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district }}" @selected(($filters['district'] ?? '') === $district)>{{ $district }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="catalog-sort">Urutkan</label>
                <select class="form-control" id="catalog-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Harga terendah</option>
                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga tertinggi</option>
                </select>
            </div>
        </div>
        <div class="action-group">
            <button type="submit" class="btn btn-accent">Terapkan Filter</button>
            <a href="{{ route('marketplace.catalog') }}" class="btn btn-secondary">Atur Ulang</a>
        </div>
    </form>

    <section class="public-section">
        <div class="section-heading">
            <h2>{{ $products->total() }} item ditemukan</h2>
        </div>
        @if ($products->isNotEmpty())
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('public.partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @else
            <x-empty-state title="Item tidak ditemukan" description="Coba ubah kata kunci atau filter wilayah dan kategori Anda." />
        @endif
    </section>
@endsection
