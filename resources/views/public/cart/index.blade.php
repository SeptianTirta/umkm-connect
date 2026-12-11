@extends('layouts.public')

@section('title', 'Keranjang Belanja — UMKM CONNECT')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Keranjang Belanja</h1>
            <p class="page-subtitle">Item dikelompokkan berdasarkan toko atau mitra kreatif.</p>
        </div>
    </header>

    @if (empty($summary['groups']))
        <x-empty-state
            title="Keranjang Anda masih kosong"
            description="Jelajahi produk lokal dan jasa kreatif, lalu tambahkan item yang Anda butuhkan."
            :actionUrl="route('marketplace.catalog')"
            actionLabel="Jelajahi Marketplace"
        />
    @else
        <div class="cart-layout">
            <div class="cart-groups">
                @foreach ($summary['groups'] as $group)
                    <section class="card cart-store-group">
                        <header class="cart-store-header">
                            <div>
                                <span class="text-muted">Toko / Mitra Kreatif</span>
                                <h2><a href="{{ route('marketplace.store.show', $group['business']->slug) }}">{{ $group['business']->name }}</a></h2>
                            </div>
                            <x-status-badge :status="$group['business']->verification_status" />
                        </header>

                        <div class="cart-items">
                            @foreach ($group['items'] as $item)
                                <article class="cart-line-item">
                                    <a class="cart-product-image" href="{{ route('marketplace.item.show', ['business' => $item->product->business->slug, 'productSlug' => $item->product->slug]) }}">
                                        @if ($item->product->image_path)
                                            <img src="{{ asset('storage/'.$item->product->image_path) }}" alt="{{ $item->product->name }}">
                                        @else
                                            <span aria-hidden="true">Foto belum tersedia</span>
                                        @endif
                                    </a>
                                    <div class="cart-product-info">
                                        <div class="action-group">
                                            <x-status-badge :status="$item->product->item_type" />
                                            @if (! $item->product->is_active || $item->product->business->verification_status !== 'approved')
                                                <span class="badge badge-danger">Tidak tersedia</span>
                                            @endif
                                        </div>
                                        <h3>
                                            <a href="{{ route('marketplace.item.show', ['business' => $item->product->business->slug, 'productSlug' => $item->product->slug]) }}">
                                                {{ $item->product->name }}
                                            </a>
                                        </h3>
                                        <p class="text-muted">Rp {{ number_format((float) $item->product->price, 0, ',', '.') }} / {{ $item->product->unit }}</p>
                                        @if ($item->product->item_type === 'physical')
                                            <p class="text-muted">Stok tersedia: {{ $item->product->inventory?->current_stock ?? 0 }}</p>
                                        @endif
                                    </div>
                                    <div class="cart-line-actions">
                                        <form action="{{ route('cart.items.update', $item) }}" method="POST" class="cart-quantity-form">
                                            @csrf
                                            @method('PATCH')
                                            <div class="form-group">
                                                <label for="cart-qty-{{ $item->id }}">Jumlah</label>
                                                <input
                                                    class="form-control"
                                                    id="cart-qty-{{ $item->id }}"
                                                    name="qty"
                                                    type="number"
                                                    min="1"
                                                    value="{{ $item->qty }}"
                                                    required
                                                >
                                            </div>
                                            <button type="submit" class="btn btn-secondary">Perbarui</button>
                                        </form>
                                        <form action="{{ route('cart.items.destroy', $item) }}" method="POST" data-confirm="Hapus {{ $item->product->name }} dari keranjang?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger">Hapus</button>
                                        </form>
                                    </div>
                                    <strong class="cart-line-subtotal">
                                        Rp {{ number_format((float) $item->product->price * $item->qty, 0, ',', '.') }}
                                    </strong>
                                </article>
                            @endforeach
                        </div>

                        <footer class="cart-store-total">
                            <span>{{ number_format($group['total_items']) }} item</span>
                            <strong>Subtotal toko: Rp {{ number_format($group['subtotal'], 0, ',', '.') }}</strong>
                        </footer>
                    </section>
                @endforeach
            </div>

            <aside class="card cart-summary-card">
                <h2>Ringkasan Keranjang</h2>
                <div class="cart-summary-row">
                    <span>Total item</span>
                    <strong>{{ number_format($summary['total_items']) }}</strong>
                </div>
                <div class="cart-summary-row cart-grand-total">
                    <span>Grand total</span>
                    <strong>Rp {{ number_format($summary['grand_total'], 0, ',', '.') }}</strong>
                </div>
                @if (Route::has('checkout.index'))
                    <a class="btn btn-primary btn-block" href="{{ route('checkout.index') }}">Lanjut ke Checkout</a>
                @else
                    <button class="btn btn-primary btn-block" type="button" disabled>Checkout belum tersedia</button>
                    <p class="form-help">Fitur checkout akan tersedia pada tahap berikutnya.</p>
                @endif
                <a class="btn btn-outline btn-block" href="{{ route('marketplace.catalog') }}">Lanjut Belanja</a>
            </aside>
        </div>
    @endif
@endsection
