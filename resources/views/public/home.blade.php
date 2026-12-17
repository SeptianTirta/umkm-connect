@extends('layouts.public')

@section('title', 'UMKM Connect — Marketplace Usaha Lokal')

@section('content')
    <section class="hero-story">
        <div class="hero-story-content">
            <span class="eyebrow">Ekosistem Bisnis Lokal Terintegrasi</span>
            <h1 class="hero-display-title">Produk lokal berkualitas dengan cerita di setiap karya.</h1>
            <p class="hero-lead">
                Hubungkan diri dengan pelaku UMKM dan mitra jasa kreatif terverifikasi di daerah Anda.
                Belanja transparan, langsung dari pembuatnya.
            </p>

            <form action="{{ route('marketplace.catalog') }}" method="GET" class="hero-search-bar" role="search">
                <div class="form-group">
                    <label class="sr-only" for="hero-q">Cari produk atau jasa</label>
                    <input
                        class="form-control"
                        id="hero-q"
                        name="q"
                        type="search"
                        value="{{ request('q') }}"
                        placeholder="Cari kopi, batik, kerajinan, desain..."
                    >
                </div>
                <div class="form-group">
                    <label class="sr-only" for="hero-category">Kategori</label>
                    <select class="form-control" id="hero-category" name="category">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label class="sr-only" for="hero-city">Kota / Kabupaten</label>
                    <select class="form-control" id="hero-city" name="city">
                        <option value="">Semua wilayah</option>
                        @foreach ($cities as $city)
                            <option value="{{ $city }}" @selected(request('city') === $city)>{{ $city }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-accent">Cari Sekarang</button>
            </form>

            <div class="action-group">
                <a class="btn btn-accent" href="{{ route('marketplace.catalog') }}">Jelajahi Marketplace</a>
                <a class="btn btn-outline" href="{{ route('marketplace.creative') }}">Lihat Jasa Kreatif</a>
            </div>

            <div class="hero-metrics-grid" aria-label="Ringkasan dampak ekosistem publik">
                <x-metric-card
                    title="UMKM Terverifikasi"
                    :value="number_format($businessCount)"
                    subtitle="Mitra aktif & terkurasi"
                    variant="success"
                />
                <x-metric-card
                    title="Produk Fisik"
                    :value="number_format($physicalCount)"
                    subtitle="Karya lokal siap kirim"
                    variant="primary"
                />
                <x-metric-card
                    title="Jasa Kreatif"
                    :value="number_format($creativeCount)"
                    subtitle="Kolaborasi mitra daerah"
                    variant="warning"
                />
            </div>
        </div>

        <div class="hero-visual-collage" aria-label="Nilai ekosistem UMKM Connect">
            <div class="hero-collage-card hero-collage-card--navy">
                <span class="badge badge-accent">UMKM Connect</span>
                <h3>Dari Dapur &amp; Bengkel Karya Langsung ke Pembeli</h3>
                <p>Setiap usaha melewati proses verifikasi admin untuk menjamin keaslian produk, transparansi stok, dan kejelasan transaksi.</p>
            </div>
            <div class="hero-collage-pillars">
                <div class="hero-pillar-item">
                    <strong>Transaksi Multi-Toko</strong>
                    <p>Gabungkan belanja dari beberapa UMKM sekaligus dalam satu kali checkout.</p>
                </div>
                <div class="hero-pillar-item">
                    <strong>Dukungan Jasa Kreatif</strong>
                    <p>Kolaborasi foto produk, kemasan, dan desain bersama mitra kreatif lokal.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Kategori Cepat</h2>
                <p class="text-muted">Pilih kategori kebutuhan dari pelaku usaha lokal dan mitra kreatif.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="{{ route('marketplace.catalog') }}">Semua Katalog</a>
        </div>

        @php
            $quickCategories = $categories->take(5)->values();
        @endphp

        <div class="quick-category-grid">
            @foreach ($quickCategories as $category)
                <a class="quick-category-card" href="{{ route('marketplace.catalog', ['category' => $category->slug]) }}">
                    <span class="quick-category-icon" aria-hidden="true">
                        @if ($category->type === 'creative')
                            <svg class="icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 2l2.4 7.4H22l-6.2 4.5 2.4 7.4L12 16.8l-6.2 4.5 2.4-7.4L2 9.4h7.6z" />
                            </svg>
                        @else
                            <svg class="icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                                <path d="M3 8l9 5 9-5M12 13v8" />
                            </svg>
                        @endif
                    </span>
                    <span>{{ $category->name }}</span>
                    <span class="quick-category-meta">{{ $category->type === 'creative' ? 'Jasa Kreatif' : 'Produk Lokal' }}</span>
                </a>
            @endforeach

            @if ($quickCategories->count() < 5)
                <a class="quick-category-card" href="{{ route('marketplace.creative') }}">
                    <span class="quick-category-icon" aria-hidden="true">
                        <svg class="icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M9 12l2 2 4-4" />
                        </svg>
                    </span>
                    <span>Direktori Kreatif</span>
                    <span class="quick-category-meta">Kolaborasi Brand</span>
                </a>
            @endif

            <a class="quick-category-card" href="{{ route('marketplace.regional') }}">
                <span class="quick-category-icon" aria-hidden="true">
                    <svg class="icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 20h18M6 16v-5M12 16V7M18 16v-8" />
                    </svg>
                </span>
                <span>Data Regional</span>
                <span class="quick-category-meta">{{ count($cities) }} Kota/Kab</span>
            </a>
        </div>
    </section>

    <section class="public-section">
        <div class="section-heading">
            <div>
                <h2>Produk Unggulan</h2>
                <p class="text-muted">Produk fisik pilihan langsung dari usaha terverifikasi di sekitar Anda.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="{{ route('marketplace.catalog', ['type' => 'physical']) }}">Lihat Semua Produk</a>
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
                <h2>Paket Jasa Kreatif</h2>
                <p class="text-muted">Temukan layanan foto produk, desain kemasan, dan branding dari mitra daerah.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="{{ route('marketplace.creative') }}">Lihat Direktori Kreatif</a>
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
                <h2>Sorotan Cerita UMKM</h2>
                <p class="text-muted">Kenali perjalanan pengrajin, pelaku kuliner, dan studio kreatif lokal.</p>
            </div>
            <a class="btn btn-outline btn-sm" href="{{ route('marketplace.regional') }}">Sebaran Wilayah</a>
        </div>
        @if ($recentBusinesses->isNotEmpty())
            <div class="story-spotlight-grid">
                @foreach ($recentBusinesses as $business)
                    <article class="story-spotlight-card">
                        <div class="story-avatar">
                            @if ($business->logo_path)
                                <img src="{{ asset('storage/'.$business->logo_path) }}" alt="Logo {{ $business->name }}">
                            @else
                                <span>{{ strtoupper(substr($business->name, 0, 1)) }}</span>
                            @endif
                        </div>
                        <div class="story-spotlight-body">
                            <div class="flex-between flex-wrap">
                                <strong>{{ $business->name }}</strong>
                                <x-status-badge :status="$business->verification_status" />
                            </div>
                            <span class="text-xs text-muted">{{ $business->category?->name }} &middot; {{ $business->district }}, {{ $business->city }}</span>
                            <p class="story-quote">
                                &ldquo;{{ \Illuminate\Support\Str::limit($business->description ?: 'Menghadirkan karya lokal berkualitas dari dapur dan bengkel produksi kami untuk pelanggan daerah.', 120) }}&rdquo;
                            </p>
                            <div>
                                <a class="btn btn-primary btn-sm" href="{{ route('marketplace.store.show', $business->slug) }}">
                                    Baca Cerita Kami
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <x-empty-state title="Belum ada usaha terverifikasi" description="Toko dan studio yang telah disetujui akan tampil di sini." />
        @endif
    </section>

    <section class="public-section">
        <div class="partner-banner">
            <div>
                <span class="badge badge-accent">Gabung Ekosistem Digital</span>
                <h2 class="mt-sm">Kembangkan Usaha Lokal Anda dalam 3 Langkah Mudah</h2>
                <p>Kelola etalase produk, kasir POS harian, pencatatan keuangan, dan rekomendasi stok cerdas dalam satu panel.</p>
                <div class="partner-steps">
                    <div class="partner-step">
                        <span class="partner-step-num">1</span>
                        <strong>Daftar Akun</strong>
                        <span>Pilih peran Pemilik UMKM atau Mitra Kreatif.</span>
                    </div>
                    <div class="partner-step">
                        <span class="partner-step-num">2</span>
                        <strong>Unggah Produk</strong>
                        <span>Lengkapi profil toko dan unggah foto karya Anda.</span>
                    </div>
                    <div class="partner-step">
                        <span class="partner-step-num">3</span>
                        <strong>Mulai Jualan</strong>
                        <span>Terima pesanan marketplace dan catat transaksi POS.</span>
                    </div>
                </div>
            </div>
            <div class="action-group">
                @auth
                    <a class="btn btn-accent btn-lg" href="{{ route('marketplace.catalog') }}">Eksplorasi Katalog</a>
                @else
                    <a class="btn btn-accent btn-lg" href="{{ route('register') }}">Daftar Mitra UMKM</a>
                    <a class="btn btn-outline-light btn-lg" href="{{ route('login') }}">Masuk Akun</a>
                @endauth
            </div>
        </div>
    </section>
@endsection
