@extends('layouts.public')

@section('title', 'Katalog Marketplace — UMKM CONNECT')

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Katalog Produk &amp; Jasa</h1>
            <p class="page-subtitle">Jelajahi item aktif dari usaha yang telah terverifikasi.</p>
        </div>
    </header>

    <form action="{{ route('marketplace.catalog') }}" method="GET" class="card catalog-filters">
        <div class="grid grid-3">
            <div class="form-group">
                <label for="catalog-q">Kata kunci</label>
                <input class="form-control" id="catalog-q" name="q" value="{{ $filters['q'] ?? '' }}" type="search">
            </div>
            <div class="form-group">
                <label for="catalog-type">Jenis item</label>
                <select class="form-control" id="catalog-type" name="type">
                    <option value="">Semua jenis</option>
                    <option value="physical" @selected(($filters['type'] ?? '') === 'physical')>Produk fisik</option>
                    <option value="creative_service" @selected(($filters['type'] ?? '') === 'creative_service')>Jasa kreatif</option>
                </select>
            </div>
            <div class="form-group">
                <label for="catalog-category">Kategori</label>
                <select class="form-control" id="catalog-category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="catalog-city">Kota / Kabupaten</label>
                <select class="form-control" id="catalog-city" name="city">
                    <option value="">Semua wilayah</option>
                    @foreach ($cities as $city)
                        <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="catalog-district">Kecamatan</label>
                <select class="form-control" id="catalog-district" name="district">
                    <option value="">Semua kecamatan</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district }}" @selected(($filters['district'] ?? '') === $district)>{{ $district }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="catalog-sort">Urutkan</label>
                <select class="form-control" id="catalog-sort" name="sort">
                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>Terbaru</option>
                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Harga terendah</option>
                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga tertinggi</option>
                </select>
            </div>
        </div>
        <div class="action-group">
            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
            <a href="{{ route('marketplace.catalog') }}" class="btn btn-outline">Atur Ulang</a>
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
