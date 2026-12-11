@extends('layouts.public')

@section('title', $business->name.' — UMKM CONNECT')

@section('content')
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
            </div>
            <h1>{{ $business->name }}</h1>
            <p class="text-muted">{{ $business->category?->name }}</p>
            <p>{{ $business->description ?: 'Usaha lokal yang terhubung melalui UMKM CONNECT.' }}</p>
            <div class="store-location">
                <strong>Lokasi</strong>
                <span>{{ $business->address }}</span>
                <span>{{ $business->district }}, {{ $business->city }}</span>
            </div>
            <p><strong>Pemilik:</strong> {{ $business->user?->name }}</p>
        </div>
    </section>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Produk &amp; jasa</h2>
                <p class="text-muted">Item aktif yang ditawarkan {{ $business->name }}.</p>
            </div>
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
