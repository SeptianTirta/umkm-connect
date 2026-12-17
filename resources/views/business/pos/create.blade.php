@extends('layouts.dashboard')

@section('title', 'Kasir (POS) — UMKM Connect')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    @php
        $products->loadMissing('category');
        $posCategories = $products->pluck('category')->filter()->unique('id')->values();
        $initialItems = old('items', []);
        $selectedPaymentMethod = old('payment_method', 'cash');
    @endphp

    <header class="page-header">
        <div>
            <h1 class="page-title">Kasir (POS)</h1>
            <p class="page-subtitle">Catat transaksi tatap muka di {{ $business->name }} dengan cepat.</p>
        </div>
        <a href="{{ route('dashboard.orders.index') }}" class="btn btn-outline btn-sm">Riwayat Pesanan</a>
    </header>

    @if ($products->isEmpty())
        <x-empty-state
            title="Belum ada produk atau jasa aktif"
            description="Aktifkan setidaknya satu produk atau jasa sebelum membuat transaksi POS."
            :actionUrl="route('dashboard.products.index')"
            actionLabel="Kelola Produk &amp; Jasa"
        />
    @else
        <div
            class="pos-workspace"
            data-pos-workspace
            data-initial-items='@json($initialItems)'
        >
            <section class="pos-catalog-panel" aria-label="Katalog produk kasir">
                <div class="card pos-toolbar">
                    <div class="form-group mb-sm">
                        <label class="form-label" for="pos-search-input">Cari cepat produk atau jasa</label>
                        <input
                            type="search"
                            id="pos-search-input"
                            class="form-control"
                            placeholder="Ketik nama produk atau jasa..."
                            data-pos-search
                        >
                    </div>

                    <div class="filter-tabs" role="group" aria-label="Filter kategori POS">
                        <button type="button" class="filter-tab is-active" data-pos-filter-tab="all" aria-pressed="true">
                            Semua ({{ $products->count() }})
                        </button>
                        <button type="button" class="filter-tab" data-pos-filter-tab="physical" aria-pressed="false">
                            Produk Fisik
                        </button>
                        <button type="button" class="filter-tab" data-pos-filter-tab="creative_service" aria-pressed="false">
                            Jasa Kreatif
                        </button>
                        @foreach ($posCategories as $category)
                            <button type="button" class="filter-tab" data-pos-filter-tab="cat:{{ $category->id }}" aria-pressed="false">
                                {{ $category->name }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @error('items')
                    <div class="alert alert-error" role="alert">
                        <div class="alert-content">{{ $message }}</div>
                    </div>
                @enderror
                @error('qty')
                    <div class="alert alert-error" role="alert">
                        <div class="alert-content">{{ $message }}</div>
                    </div>
                @enderror

                <div class="pos-product-grid" data-pos-grid>
                    @foreach ($products as $product)
                        @php
                            $stockCount = $product->item_type === 'physical' ? (int) ($product->inventory?->current_stock ?? 0) : null;
                            $isOutOfStock = $product->item_type === 'physical' && $stockCount <= 0;
                        @endphp
                        <article
                            class="pos-product-card {{ $isOutOfStock ? 'is-out-of-stock' : '' }}"
                            data-pos-card
                            data-product-id="{{ $product->id }}"
                            data-product-name="{{ $product->name }}"
                            data-product-price="{{ (float) $product->price }}"
                            data-item-type="{{ $product->item_type }}"
                            data-stock="{{ $stockCount ?? 999999 }}"
                            data-unit="{{ $product->unit }}"
                            data-category-id="{{ $product->category_id }}"
                        >
                            <div class="pos-product-thumb">
                                @if ($product->image_path)
                                    <img src="{{ asset('storage/'.$product->image_path) }}" alt="{{ $product->name }}">
                                @else
                                    <span class="product-image-placeholder" aria-hidden="true">{{ $product->category?->name ?? 'ITEM' }}</span>
                                @endif
                            </div>

                            <div class="pos-product-body">
                                <div class="flex-between flex-wrap">
                                    <x-status-badge :status="$product->item_type" />
                                    @if ($product->item_type === 'physical')
                                        <span class="text-xs {{ $isOutOfStock ? 'text-danger font-bold' : 'text-muted' }}">
                                            Stok: {{ number_format($stockCount, 0, ',', '.') }} {{ $product->unit }}
                                        </span>
                                    @else
                                        <span class="text-xs text-success font-semibold">Selalu siap</span>
                                    @endif
                                </div>

                                <h2 class="pos-product-name">{{ $product->name }}</h2>
                                <p class="pos-product-price">
                                    Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                    <span class="text-xs text-muted">/ {{ $product->unit }}</span>
                                </p>

                                <div class="pos-product-actions">
                                    <button
                                        type="button"
                                        class="btn btn-primary btn-block"
                                        data-pos-card-add
                                        @disabled($isOutOfStock)
                                    >
                                        {{ $isOutOfStock ? 'Stok Habis' : '+ Tambah' }}
                                    </button>

                                    <div class="pos-card-stepper is-hidden" data-pos-card-stepper>
                                        <button type="button" class="pos-card-stepper-btn" data-pos-card-dec aria-label="Kurangi {{ $product->name }}">&minus;</button>
                                        <span class="pos-card-stepper-qty" data-pos-card-qty>1</span>
                                        <button type="button" class="pos-card-stepper-btn" data-pos-card-inc aria-label="Tambah {{ $product->name }}">+</button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="is-hidden" data-pos-filter-empty>
                    <x-empty-state
                        title="Item tidak cocok"
                        description="Coba ubah kata kunci pencarian atau pilih tab kategori lain."
                    />
                </div>
            </section>

            <aside class="card pos-cart-panel" aria-label="Keranjang transaksi POS">
                <form
                    action="{{ route('dashboard.pos.store') }}"
                    method="POST"
                    class="pos-form"
                    data-pos-checkout-form
                >
                    @csrf

                    <div class="pos-cart-header">
                        <div>
                            <h2 class="card-title">Keranjang Transaksi</h2>
                            <span class="text-xs text-muted">Nomor transaksi dibuat otomatis</span>
                        </div>
                        <span class="badge badge-primary" data-pos-items-count>0 item</span>
                    </div>

                    <div class="pos-cart-empty" data-pos-cart-empty>
                        <x-empty-state
                            title="Belum ada item dipilih"
                            description="Klik tombol + Tambah pada kartu produk di sebelah kiri."
                        />
                    </div>

                    <div class="pos-cart-list" data-pos-cart-list></div>
                    <div class="is-hidden" data-pos-hidden-inputs></div>

                    <div class="form-group">
                        <label class="form-label" for="customer-id">Pelanggan terdaftar (opsional)</label>
                        <select class="form-control @error('customer_id') is-invalid @enderror" id="customer-id" name="customer_id">
                            <option value="">Pelanggan umum / walk-in</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>
                                    {{ $customer->name }} — {{ $customer->email }}
                                </option>
                            @endforeach
                        </select>
                        @error('customer_id')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="payment-method">Metode pembayaran</label>
                        <div class="pos-payment-methods mb-sm" role="group" aria-label="Pilihan cepat metode pembayaran">
                            <button type="button" class="pos-method-btn {{ $selectedPaymentMethod === 'cash' ? 'is-active' : '' }}" data-pos-method-btn="cash" aria-pressed="{{ $selectedPaymentMethod === 'cash' ? 'true' : 'false' }}">
                                Tunai
                            </button>
                            <button type="button" class="pos-method-btn {{ $selectedPaymentMethod === 'qris' ? 'is-active' : '' }}" data-pos-method-btn="qris" aria-pressed="{{ $selectedPaymentMethod === 'qris' ? 'true' : 'false' }}">
                                QRIS
                            </button>
                            <button type="button" class="pos-method-btn {{ $selectedPaymentMethod === 'manual_transfer' ? 'is-active' : '' }}" data-pos-method-btn="manual_transfer" aria-pressed="{{ $selectedPaymentMethod === 'manual_transfer' ? 'true' : 'false' }}">
                                Transfer
                            </button>
                        </div>
                        <select class="form-control @error('payment_method') is-invalid @enderror" id="payment-method" name="payment_method" data-pos-payment-select required>
                            <option value="cash" @selected($selectedPaymentMethod === 'cash')>Tunai (Cash)</option>
                            <option value="qris" @selected($selectedPaymentMethod === 'qris')>QRIS</option>
                            <option value="manual_transfer" @selected($selectedPaymentMethod === 'manual_transfer')>Transfer manual</option>
                        </select>
                        @error('payment_method')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="customer-notes">Catatan transaksi (opsional)</label>
                        <textarea
                            class="form-control @error('customer_notes') is-invalid @enderror"
                            id="customer-notes"
                            name="customer_notes"
                            rows="2"
                            maxlength="500"
                            placeholder="Contoh: Bungkus terpisah, tanpa gula..."
                        >{{ old('customer_notes') }}</textarea>
                        @error('customer_notes')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pos-totals-box">
                        <div class="pos-total-line">
                            <span class="text-muted">Subtotal Item</span>
                            <strong data-pos-subtotal-total>Rp 0</strong>
                        </div>
                        <div class="pos-total-line">
                            <span class="text-muted">Biaya Admin POS</span>
                            <strong>Rp 0</strong>
                        </div>
                        <div class="pos-total-line pos-total-grand">
                            <span>Total Tagihan</span>
                            <strong data-pos-grand-total>Rp 0</strong>
                        </div>
                    </div>

                    <button class="btn btn-accent btn-lg btn-block" type="submit" data-pos-submit-btn>
                        Konfirmasi &amp; Simpan Transaksi
                    </button>
                </form>
            </aside>
        </div>
    @endif
@endsection
