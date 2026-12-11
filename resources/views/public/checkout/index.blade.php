@extends('layouts.public')

@section('title', 'Checkout — UMKM CONNECT')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Checkout Multi-Toko</h1>
            <p class="page-subtitle">Periksa pesanan Anda sebelum membuat pesanan untuk setiap toko.</p>
        </div>
    </header>

    <form action="{{ route('checkout.store') }}" method="POST" class="checkout-form">
        @csrf
        <div class="checkout-layout">
            <div class="checkout-stores">
                @foreach ($summary['groups'] as $group)
                    <section class="card checkout-store-group">
                        <header class="checkout-store-header">
                            <div>
                                <span class="text-muted">Pesanan untuk</span>
                                <h2>{{ $group['business']->name }}</h2>
                            </div>
                            <x-status-badge :status="$group['business']->business_type === 'creative' ? 'creative_service' : 'physical'" />
                        </header>

                        <div class="checkout-lines">
                            @foreach ($group['items'] as $item)
                                <div class="checkout-line">
                                    <div>
                                        <strong>{{ $item->product->name }}</strong>
                                        <span class="text-muted">{{ $item->qty }} × Rp {{ number_format((float) $item->product->price, 0, ',', '.') }}</span>
                                    </div>
                                    <strong>Rp {{ number_format((float) $item->product->price * $item->qty, 0, ',', '.') }}</strong>
                                </div>
                            @endforeach
                        </div>

                        <div class="checkout-store-subtotal">
                            <span>Subtotal toko</span>
                            <strong>Rp {{ number_format($group['subtotal'], 0, ',', '.') }}</strong>
                        </div>

                        <div class="form-group checkout-store-note">
                            <label for="store-note-{{ $group['business']->id }}">Catatan untuk {{ $group['business']->name }} (opsional)</label>
                            <textarea
                                class="form-control form-textarea"
                                id="store-note-{{ $group['business']->id }}"
                                name="customer_notes_by_business[{{ $group['business']->id }}]"
                                rows="2"
                            >{{ old('customer_notes_by_business.'.$group['business']->id) }}</textarea>
                        </div>
                    </section>
                @endforeach
            </div>

            <aside class="card checkout-summary">
                <h2>Alamat &amp; Ringkasan</h2>
                <div class="form-group">
                    <label for="shipping-address">
                        Alamat Pengiriman{{ $requiresShippingAddress ? '' : ' (opsional untuk jasa kreatif)' }}
                    </label>
                    <textarea
                        class="form-control form-textarea"
                        id="shipping-address"
                        name="shipping_address"
                        rows="4"
                        @required($requiresShippingAddress)
                    >{{ old('shipping_address') }}</textarea>
                </div>
                <div class="form-group">
                    <label for="customer-notes">Catatan umum untuk semua toko (opsional)</label>
                    <textarea
                        class="form-control form-textarea"
                        id="customer-notes"
                        name="customer_notes"
                        rows="3"
                    >{{ old('customer_notes') }}</textarea>
                </div>
                <div class="checkout-total-row">
                    <span>Total item</span>
                    <strong>{{ number_format($summary['total_items']) }}</strong>
                </div>
                <div class="checkout-total-row checkout-grand-total">
                    <span>Grand total</span>
                    <strong>Rp {{ number_format($summary['grand_total'], 0, ',', '.') }}</strong>
                </div>
                <button class="btn btn-primary btn-block" type="submit">Buat Pesanan</button>
                <a class="btn btn-outline btn-block" href="{{ route('cart.index') }}">Kembali ke Keranjang</a>
            </aside>
        </div>
    </form>
@endsection
