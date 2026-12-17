@extends('layouts.public')

@section('title', 'Detail '.$order->order_number.' — UMKM Connect')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header order-detail-header">
        <div>
            <p class="text-muted">Pesanan {{ $order->order_group_code }}</p>
            <h1 class="page-title">{{ $order->order_number }}</h1>
            <p class="page-subtitle">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
        <div class="action-group">
            <x-status-badge :status="$order->status" />
            @if ($order->payment)
                <x-status-badge :status="$order->payment->status" />
            @endif
        </div>
    </header>

    <div class="order-detail-layout">
        <div class="order-detail-main">
            <section class="card order-detail-card">
                <h2>Item Pesanan</h2>
                <div class="order-items-list">
                    @foreach ($order->items as $item)
                        <article class="order-item-line">
                            <div>
                                <strong>{{ $item->product_name_snapshot }}</strong>
                                <span class="text-muted">{{ $item->qty }} &times; Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span>
                            </div>
                            <strong>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                        </article>
                    @endforeach
                </div>
                <div class="order-grand-total">
                    <span>Total pesanan</span>
                    <strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
                </div>
            </section>

            <section class="card order-detail-card">
                <h2>Informasi Pesanan</h2>
                <dl class="order-information">
                    <div>
                        <dt>Toko</dt>
                        <dd><a href="{{ route('marketplace.store.show', $order->business->slug) }}">{{ $order->business->name }}</a></dd>
                    </div>
                    <div>
                        <dt>Alamat pengiriman</dt>
                        <dd>{{ $order->shipping_address ?: 'Tidak memerlukan alamat pengiriman.' }}</dd>
                    </div>
                    @if ($order->customer_notes)
                        <div>
                            <dt>Catatan</dt>
                            <dd>{{ $order->customer_notes }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>

        <aside class="order-detail-sidebar">
            <section class="card order-detail-card">
                <h2>Instruksi Pembayaran</h2>
                <p>Silakan transfer secara manual ke rekening milik {{ $order->business->name }}.</p>
                @if ($order->business->bank_name || $order->business->bank_account_number)
                    <dl class="bank-details">
                        <div>
                            <dt>Bank</dt>
                            <dd>{{ $order->business->bank_name ?: 'Belum diinformasikan' }}</dd>
                        </div>
                        <div>
                            <dt>Nomor Rekening</dt>
                            <dd class="copy-row">
                                <strong>{{ $order->business->bank_account_number ?: 'Belum diinformasikan' }}</strong>
                                @if ($order->business->bank_account_number)
                                    <button
                                        type="button"
                                        class="btn btn-secondary btn-sm"
                                        data-copy="{{ $order->business->bank_account_number }}"
                                        data-copy-label="Nomor rekening {{ $order->business->bank_name }}"
                                    >
                                        Salin Rekening
                                    </button>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt>Atas Nama</dt>
                            <dd>{{ $order->business->bank_account_holder ?: 'Belum diinformasikan' }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="text-muted">Informasi rekening belum tersedia. Silakan hubungi toko.</p>
                @endif
                <p class="order-transfer-amount">
                    Transfer tepat sebesar <strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>.
                </p>

                @if ($order->payment?->proof_image_path)
                    <div class="payment-proof">
                        <h3>Bukti Transfer</h3>
                        <a href="{{ Storage::disk('public')->url($order->payment->proof_image_path) }}" target="_blank" rel="noopener">
                            <img
                                class="payment-proof-preview"
                                src="{{ Storage::disk('public')->url($order->payment->proof_image_path) }}"
                                alt="Bukti transfer pesanan {{ $order->order_number }}"
                            >
                        </a>
                    </div>
                @endif

                @if ($order->payment?->status === 'rejected')
                    <div class="alert alert-warning" role="status">
                        <div class="alert-content">
                            <strong>Bukti pembayaran ditolak.</strong>
                            <p>{{ $order->payment->rejection_reason }}</p>
                        </div>
                    </div>
                @endif

                @if ($order->status === 'pending_payment' && in_array($order->payment?->status, ['unpaid', 'rejected'], true))
                    <form action="{{ route('orders.payment.store', $order) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label for="payment-proof" class="form-label">Unggah bukti transfer (JPG, PNG, atau WebP, maks. 2 MB)</label>
                            <input
                                class="form-control @error('proof_image') is-invalid @enderror"
                                id="payment-proof"
                                name="proof_image"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                required
                            >
                            @error('proof_image')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <button class="btn btn-accent btn-block" type="submit">Kirim Bukti Transfer</button>
                    </form>
                @elseif ($order->payment?->status === 'proof_submitted')
                    <div class="alert alert-info" role="status">
                        <div class="alert-content">Bukti transfer Anda sedang menunggu verifikasi toko.</div>
                    </div>
                @endif
            </section>

            @if ($order->status === 'pending_payment')
                <form action="{{ route('orders.cancel', $order) }}" method="POST" data-confirm="Batalkan pesanan {{ $order->order_number }}?">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-danger btn-block" type="submit">Batalkan Pesanan</button>
                </form>
            @endif
        </aside>
    </div>
@endsection
