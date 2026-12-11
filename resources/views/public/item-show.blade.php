@extends('layouts.public')

@section('title', $product->name.' — '.$business->name)

@section('content')
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="{{ route('marketplace.catalog') }}">Marketplace</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('marketplace.store.show', $business->slug) }}">{{ $business->name }}</a>
        <span aria-hidden="true">/</span>
        <span>{{ $product->name }}</span>
    </nav>

    <section class="product-detail card">
        <div class="product-detail-image">
            @if ($product->image_path)
                <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}">
            @else
                <span class="product-image-placeholder" aria-hidden="true">UMKM CONNECT</span>
            @endif
        </div>
        <div class="product-detail-content">
            <div class="action-group">
                <x-status-badge :status="$product->item_type" />
                <x-status-badge :status="$business->verification_status" />
            </div>
            <p class="text-muted">{{ $product->category?->name }}</p>
            <h1>{{ $product->name }}</h1>
            <p class="product-detail-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }} <span>/ {{ $product->unit }}</span></p>
            <p>{{ $product->description ?: 'Informasi lebih lanjut dapat ditanyakan kepada pemilik usaha.' }}</p>

            @if ($product->item_type === 'physical')
                @if (($product->inventory?->current_stock ?? 0) > 0)
                    <p class="availability availability--in-stock">Tersedia · {{ $product->inventory->current_stock }} {{ $product->unit }}</p>
                @else
                    <p class="availability availability--out-of-stock">Stok sedang habis</p>
                @endif
            @else
                <p class="availability availability--in-stock">Layanan tersedia</p>
            @endif

            <div class="store-summary">
                <strong>Ditawarkan oleh</strong>
                <a href="{{ route('marketplace.store.show', $business->slug) }}">{{ $business->name }}</a>
                <span>{{ $business->district }}, {{ $business->city }}</span>
                <span>Pemilik: {{ $business->user?->name }}</span>
            </div>

            @auth
                @if (auth()->user()->role === 'customer')
                <form action="{{ route('cart.items.store') }}" method="POST" class="item-cart-form">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="form-group">
                        <label for="item-qty">Jumlah</label>
                        <input class="form-control" id="item-qty" name="qty" type="number" min="1" value="1" required>
                    </div>
                    <button class="btn btn-primary" type="submit">Tambah ke Keranjang</button>
                </form>
                @else
                    <div class="alert alert-info" role="status">
                        <div class="alert-content">Keranjang hanya tersedia untuk akun konsumen.</div>
                    </div>
                @endif
            @else
                <a class="btn btn-primary" href="{{ route('login') }}">Masuk untuk Menambahkan ke Keranjang</a>
            @endif
        </div>
    </section>

    @if ($otherItems->isNotEmpty())
        <section class="public-section">
            <div class="section-heading"><h2>Item lain dari toko ini</h2></div>
            <div class="product-grid">
                @foreach ($otherItems as $otherProduct)
                    @include('public.partials.product-card', ['product' => $otherProduct])
                @endforeach
            </div>
        </section>
    @endif
@endsection
