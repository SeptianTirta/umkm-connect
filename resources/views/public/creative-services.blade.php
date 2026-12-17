@extends('layouts.public')

@section('title', 'Direktori Jasa Kreatif — UMKM Connect')

@section('content')
    <header class="page-header">
        <div>
            <span class="eyebrow">Kolaborasi Mitra Kreatif</span>
            <h1 class="page-title mt-sm">Direktori Jasa Kreatif</h1>
            <p class="page-subtitle">Temukan mitra kreatif terverifikasi untuk fotografi produk, desain kemasan, dan branding UMKM.</p>
        </div>
        <a href="{{ route('marketplace.catalog') }}" class="btn btn-outline">Semua Katalog Produk</a>
    </header>

    <form action="{{ route('marketplace.creative') }}" method="GET" class="card card--sand catalog-filters">
        <div class="grid grid-3">
            <div class="form-group">
                <label class="form-label" for="creative-q">Cari layanan</label>
                <input class="form-control" id="creative-q" name="q" value="{{ $filters['q'] ?? '' }}" type="search" placeholder="Desain logo, foto produk, video...">
            </div>
            <div class="form-group">
                <label class="form-label" for="creative-category">Kategori kreatif</label>
                <select class="form-control" id="creative-category" name="category">
                    <option value="">Semua kategori kreatif</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="creative-city">Kota / Kabupaten</label>
                <select class="form-control" id="creative-city" name="city">
                    <option value="">Semua wilayah</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="creative-district">Kecamatan</label>
                <select class="form-control" id="creative-district" name="district">
                    <option value="">Semua kecamatan</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district }}" @selected(($filters['district'] ?? '') === $district)>{{ $district }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="creative-sort">Urutkan</label>
                <select class="form-control" id="creative-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Harga terendah</option>
                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga tertinggi</option>
                </select>
            </div>
        </div>
        <div class="action-group">
            <button type="submit" class="btn btn-accent">Cari Jasa Kreatif</button>
            <a href="{{ route('marketplace.creative') }}" class="btn btn-secondary">Atur Ulang</a>
        </div>
    </form>

    <section class="public-section">
        <div class="section-heading">
            <h2>{{ $products->total() }} layanan ditemukan</h2>
        </div>
        @if ($products->isNotEmpty())
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('public.partials.product-card', ['product' => $product])
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
        @else
            <x-empty-state title="Jasa kreatif belum ditemukan" description="Coba ubah pencarian atau filter wilayah Anda." />
        @endif
    </section>
@endsection
