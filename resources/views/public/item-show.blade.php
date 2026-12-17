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
                <span class="product-image-placeholder" aria-hidden="true">
                    <svg class="icon-lg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path d="M21 8l-9-5-9 5v8l9 5 9-5V8z" />
                        <path d="M3 8l9 5 9-5M12 13v8" />
                    </svg>
                    <span>UMKM CONNECT</span>
                </span>
            @endif
        </div>

        <div class="product-detail-content">
            <div class="action-group">
                <x-status-badge :status="$product->item_type" />
                <x-status-badge :status="$business->verification_status" />
                @if ($product->category)
                    <span class="badge badge-neutral">{{ $product->category->name }}</span>
                @endif
            </div>

            <h1>{{ $product->name }}</h1>
            <p class="product-detail-price">
                Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                <span>/ {{ $product->unit }}</span>
            </p>

            @if ($product->item_type === 'physical')
                @if (($product->inventory?->current_stock ?? 0) > 0)
                    <p class="availability availability--in-stock">Tersedia &middot; {{ $product->inventory->current_stock }} {{ $product->unit }}</p>
                @else
                    <p class="availability availability--out-of-stock">Stok sedang habis</p>
                @endif
            @else
                <p class="availability availability--in-stock">Layanan tersedia &middot; Siap dipesan</p>
            @endif

            @auth
                @if (auth()->user()->role === 'customer')
                    @if (auth()->user()->currentBusiness()?->id === $business->id)
                        <div class="alert alert-info" role="status">
                            <div class="alert-content">Ini adalah produk usaha Anda. Anda tidak dapat menambahkan atau membeli produk dari usaha Anda sendiri.</div>
                        </div>
                    @else
                        @php($maxStock = $product->item_type === 'physical' ? (int) ($product->inventory?->current_stock ?? 0) : null)
                        <form action="{{ route('cart.items.store') }}" method="POST" class="item-cart-form">
                            @csrf
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            <div class="qty-stepper-wrap">
                                <div>
                                    <label class="form-label" for="item-qty">Jumlah ({{ $product->unit }})</label>
                                    <div
                                        class="qty-stepper"
                                        data-qty-stepper
                                        data-unit-price="{{ (float) $product->price }}"
                                        data-max-stock="{{ $maxStock !== null ? $maxStock : '' }}"
                                    >
                                        <button type="button" class="qty-stepper-btn" data-qty-dec aria-label="Kurangi jumlah">&minus;</button>
                                        <input
                                            class="qty-stepper-input"
                                            id="item-qty"
                                            name="qty"
                                            type="number"
                                            min="1"
                                            value="1"
                                            data-qty-input
                                            required
                                        >
                                        <button type="button" class="qty-stepper-btn" data-qty-inc aria-label="Tambah jumlah">+</button>
                                    </div>
                                </div>

                                <div class="qty-subtotal-preview">
                                    <span class="text-xs text-muted">Estimasi Subtotal</span>
                                    <strong class="text-primary" data-qty-subtotal>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</strong>
                                </div>
                            </div>

                            <button
                                class="btn btn-accent btn-lg btn-block"
                                type="submit"
                                @disabled($product->item_type === 'physical' && ($product->inventory?->current_stock ?? 0) <= 0)
                            >
                                Tambah ke Keranjang
                            </button>
                        </form>
                    @endif
                @elseif (in_array(auth()->user()->role, ['umkm_owner', 'creative_partner'], true))
                    <div class="alert alert-info" role="status">
                        <div class="alert-content">Akun usaha tidak melakukan pembelian lewat keranjang.</div>
                    </div>
                @else
                    <div class="alert alert-info" role="status">
                        <div class="alert-content">Akun Anda tidak dapat membuat pesanan.</div>
                    </div>
                @endif
            @else
                <a class="btn btn-accent btn-lg" href="{{ route('login') }}">Masuk untuk Menambahkan ke Keranjang</a>
            @endauth

            <div class="store-identity-card">
                <div class="store-identity-info">
                    <span class="store-avatar">{{ strtoupper(substr($business->name, 0, 1)) }}</span>
                    <div class="store-identity-meta">
                        <span class="text-xs text-muted">Ditawarkan oleh</span>
                        <strong>{{ $business->name }}</strong>
                        <span class="text-sm text-muted">{{ $business->district }}, {{ $business->city }}</span>
                        <span class="text-xs text-muted">Pemilik: {{ $business->user?->name }}</span>
                    </div>
                </div>
                <a class="btn btn-outline btn-sm" href="{{ route('marketplace.store.show', $business->slug) }}">Kunjungi Toko</a>
            </div>
        </div>
    </section>

    <section class="card detail-tabs-card" data-detail-tabs>
        <div class="detail-tabs-list" role="tablist" aria-label="Informasi terstruktur produk">
            <button
                type="button"
                class="detail-tab-btn is-active"
                role="tab"
                id="tab-btn-description"
                aria-selected="true"
                aria-controls="tab-panel-description"
                data-detail-tab="description"
            >
                Deskripsi Produk
            </button>
            <button
                type="button"
                class="detail-tab-btn"
                role="tab"
                id="tab-btn-story"
                aria-selected="false"
                aria-controls="tab-panel-story"
                data-detail-tab="story"
            >
                Cerita &amp; Proses Produksi
            </button>
            <button
                type="button"
                class="detail-tab-btn"
                role="tab"
                id="tab-btn-store"
                aria-selected="false"
                aria-controls="tab-panel-store"
                data-detail-tab="store"
            >
                Info Toko
            </button>
        </div>

        <div
            class="detail-tab-panel"
            role="tabpanel"
            id="tab-panel-description"
            aria-labelledby="tab-btn-description"
            data-detail-panel="description"
        >
            <h3>Detail {{ $product->item_type === 'creative_service' ? 'Layanan Kreatif' : 'Produk' }}</h3>
            <p>{{ $product->description ?: 'Informasi lebih lanjut dapat ditanyakan kepada pemilik usaha.' }}</p>
            <p class="text-sm text-muted">
                Satuan pemesanan: <strong>{{ $product->unit }}</strong>
                @if ($product->sku)
                    &middot; Kode SKU: <strong>{{ $product->sku }}</strong>
                @endif
            </p>
        </div>

        <div
            class="detail-tab-panel is-hidden"
            role="tabpanel"
            id="tab-panel-story"
            aria-labelledby="tab-btn-story"
            data-detail-panel="story"
            hidden
        >
            <h3>Cerita &amp; Proses Produksi</h3>
            <p class="store-story-box">
                &ldquo;{{ $business->description ?: 'Diproduksi langsung oleh pelaku usaha lokal terverifikasi dengan perhatian penuh terhadap kualitas bahan dan ketelitian proses.' }}&rdquo;
            </p>
            <p class="mt-md text-sm text-muted">
                Asal produksi: <strong>{{ $business->district }}, {{ $business->city }}</strong> oleh <strong>{{ $business->name }}</strong>.
            </p>
        </div>

        <div
            class="detail-tab-panel is-hidden"
            role="tabpanel"
            id="tab-panel-store"
            aria-labelledby="tab-btn-store"
            data-detail-panel="store"
            hidden
        >
            <h3>Identitas &amp; Lokasi Toko</h3>
            <dl class="order-information">
                <div>
                    <dt>Nama Usaha</dt>
                    <dd><a href="{{ route('marketplace.store.show', $business->slug) }}">{{ $business->name }}</a></dd>
                </div>
                <div>
                    <dt>Kategori</dt>
                    <dd>{{ $business->category?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt>Alamat Lengkap</dt>
                    <dd>{{ $business->address }}, {{ $business->district }}, {{ $business->city }}</dd>
                </div>
                <div>
                    <dt>Pemilik Usaha</dt>
                    <dd>{{ $business->user?->name ?? '-' }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @if ($otherItems->isNotEmpty())
        <section class="public-section">
            <div class="section-heading">
                <div>
                    <h2>Item Lain dari Toko Ini</h2>
                    <p class="text-muted">Jelajahi karya lainnya dari {{ $business->name }}.</p>
                </div>
            </div>
            <div class="product-grid">
                @foreach ($otherItems as $otherProduct)
                    @include('public.partials.product-card', ['product' => $otherProduct])
                @endforeach
            </div>
        </section>
    @endif
@endsection
