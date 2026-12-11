@extends('layouts.dashboard')

@section('title', 'Kasir (POS) — UMKM CONNECT')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Kasir (POS)</h1>
            <p class="page-subtitle">Catat transaksi langsung di {{ $business->name }}.</p>
        </div>
    </header>

    @if ($products->isEmpty())
        <x-empty-state
            title="Belum ada produk atau jasa aktif"
            description="Aktifkan setidaknya satu produk atau jasa sebelum membuat transaksi POS."
            :actionUrl="route('dashboard.products.index')"
            actionLabel="Kelola Produk &amp; Jasa"
        />
    @else
        <form
            action="{{ route('dashboard.pos.store') }}"
            method="POST"
            class="card pos-form"
            data-pos-form
            data-next-index="{{ count(old('items', [['product_id' => '', 'qty' => 1]])) }}"
        >
            @csrf

            <div class="grid grid-2">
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
                    <select class="form-control @error('payment_method') is-invalid @enderror" id="payment-method" name="payment_method" required>
                        <option value="">Pilih metode pembayaran</option>
                        <option value="cash" @selected(old('payment_method') === 'cash')>Tunai</option>
                        <option value="qris" @selected(old('payment_method') === 'qris')>QRIS</option>
                        <option value="manual_transfer" @selected(old('payment_method') === 'manual_transfer')>Transfer manual</option>
                    </select>
                    @error('payment_method')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="customer-notes">Catatan transaksi (opsional)</label>
                <textarea
                    class="form-control @error('customer_notes') is-invalid @enderror"
                    id="customer-notes"
                    name="customer_notes"
                    rows="2"
                    maxlength="500"
                >{{ old('customer_notes') }}</textarea>
                @error('customer_notes')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <section class="pos-items-section" aria-labelledby="pos-items-heading">
                <div class="flex-between flex-wrap">
                    <h2 id="pos-items-heading">Item Transaksi</h2>
                    <button class="btn btn-outline" type="button" data-add-pos-item>Tambah Item</button>
                </div>
                @error('items')
                    <span class="form-error">{{ $message }}</span>
                @enderror
                <div class="pos-items" data-pos-items>
                    @foreach (old('items', [['product_id' => '', 'qty' => 1]]) as $index => $item)
                        <div class="pos-item-row" data-pos-item-row>
                            <div class="form-group">
                                <label class="form-label" for="pos-product-{{ $index }}">Produk atau jasa</label>
                                <select
                                    class="form-control @error('items.'.$index.'.product_id') is-invalid @enderror"
                                    id="pos-product-{{ $index }}"
                                    name="items[{{ $index }}][product_id]"
                                    data-pos-product
                                    required
                                >
                                    <option value="">Pilih produk atau jasa</option>
                                    @foreach ($products as $product)
                                        <option
                                            value="{{ $product->id }}"
                                            data-price="{{ $product->price }}"
                                            data-item-type="{{ $product->item_type }}"
                                            data-stock="{{ $product->inventory?->current_stock ?? 0 }}"
                                            @selected((string) ($item['product_id'] ?? '') === (string) $product->id)
                                        >
                                            {{ $product->name }} — Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                            @if ($product->item_type === 'physical')
                                                (Stok: {{ number_format($product->inventory?->current_stock ?? 0, 0, ',', '.') }} {{ $product->unit }})
                                            @else
                                                (Jasa kreatif)
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('items.'.$index.'.product_id')
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                                <span class="text-sm text-muted" data-pos-stock-info>Pilih item untuk melihat keterangan stok.</span>
                            </div>

                            <div class="pos-item-quantity">
                                <div class="form-group">
                                    <label class="form-label" for="pos-qty-{{ $index }}">Kuantitas</label>
                                    <input
                                        class="form-control @error('items.'.$index.'.qty') is-invalid @enderror"
                                        id="pos-qty-{{ $index }}"
                                        name="items[{{ $index }}][qty]"
                                        type="number"
                                        min="1"
                                        step="1"
                                        value="{{ $item['qty'] ?? 1 }}"
                                        data-pos-qty
                                        required
                                    >
                                    @error('items.'.$index.'.qty')
                                        <span class="form-error">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="pos-item-subtotal">
                                    <span class="text-muted">Subtotal</span>
                                    <strong data-pos-subtotal>Rp 0</strong>
                                </div>
                                <button class="btn btn-outline btn-sm" type="button" data-remove-pos-item>Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <template data-pos-item-template>
                <div class="pos-item-row" data-pos-item-row>
                    <div class="form-group">
                        <label class="form-label" for="pos-product-__INDEX__">Produk atau jasa</label>
                        <select
                            class="form-control"
                            id="pos-product-__INDEX__"
                            name="items[__INDEX__][product_id]"
                            data-pos-product
                            required
                        >
                            <option value="">Pilih produk atau jasa</option>
                            @foreach ($products as $product)
                                <option
                                    value="{{ $product->id }}"
                                    data-price="{{ $product->price }}"
                                    data-item-type="{{ $product->item_type }}"
                                    data-stock="{{ $product->inventory?->current_stock ?? 0 }}"
                                >
                                    {{ $product->name }} — Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                    @if ($product->item_type === 'physical')
                                        (Stok: {{ number_format($product->inventory?->current_stock ?? 0, 0, ',', '.') }} {{ $product->unit }})
                                    @else
                                        (Jasa kreatif)
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        <span class="text-sm text-muted" data-pos-stock-info>Pilih item untuk melihat keterangan stok.</span>
                    </div>
                    <div class="pos-item-quantity">
                        <div class="form-group">
                            <label class="form-label" for="pos-qty-__INDEX__">Kuantitas</label>
                            <input
                                class="form-control"
                                id="pos-qty-__INDEX__"
                                name="items[__INDEX__][qty]"
                                type="number"
                                min="1"
                                step="1"
                                value="1"
                                data-pos-qty
                                required
                            >
                        </div>
                        <div class="pos-item-subtotal">
                            <span class="text-muted">Subtotal</span>
                            <strong data-pos-subtotal>Rp 0</strong>
                        </div>
                        <button class="btn btn-outline btn-sm" type="button" data-remove-pos-item>Hapus</button>
                    </div>
                </div>
            </template>

            <div class="pos-total-row">
                <span>Estimasi total transaksi</span>
                <strong data-pos-estimated-total>Rp 0</strong>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Simpan Transaksi POS</button>
        </form>
    @endif
@endsection
