@extends('layouts.dashboard')

@section('title', 'Detail '.$order->order_number.' — UMKM CONNECT')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header order-detail-header">
        <div>
            <p class="text-muted">Pesanan pelanggan {{ $order->customer->name }}</p>
            <h1 class="page-title">{{ $order->order_number }}</h1>
            <p class="page-subtitle">Grup {{ $order->order_group_code }} · {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
        <div class="action-group">
            <x-status-badge :status="$order->status" />
            <x-status-badge :status="$order->payment?->status ?? 'unpaid'" />
            <x-status-badge :status="$order->source_channel" />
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
                                <span class="text-muted">{{ $item->qty }} × Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</span>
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
                <h2>Informasi Konsumen &amp; Pengiriman</h2>
                <dl class="order-information">
                    <div><dt>Nama konsumen</dt><dd>{{ $order->customer->name }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $order->customer->email }}</dd></div>
                    <div><dt>Alamat pengiriman</dt><dd>{{ $order->shipping_address ?: 'Tidak memerlukan alamat pengiriman.' }}</dd></div>
                    @if ($order->customer_notes)
                        <div><dt>Catatan</dt><dd>{{ $order->customer_notes }}</dd></div>
                    @endif
                </dl>
            </section>
        </div>

        <aside class="order-detail-sidebar">
            @php($nextStatus = ['paid' => 'processing', 'processing' => 'ready', 'ready' => 'completed'][$order->status] ?? null)
            @if ($nextStatus)
                <form action="{{ route('dashboard.orders.update-status', $order) }}" method="POST" class="mb-lg">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $nextStatus }}">
                    <button class="btn btn-primary btn-block" type="submit">
                        {{ ['processing' => 'Proses Pesanan', 'ready' => 'Tandai Siap', 'completed' => 'Selesaikan Pesanan'][$nextStatus] }}
                    </button>
                </form>
            @endif
            <section class="card order-detail-card">
                <h2>Bukti Pembayaran</h2>
                @if ($order->payment?->proof_image_path)
                    <a href="{{ Storage::disk('public')->url($order->payment->proof_image_path) }}" target="_blank" rel="noopener">
                        <img
                            class="payment-proof-preview"
                            src="{{ Storage::disk('public')->url($order->payment->proof_image_path) }}"
                            alt="Bukti transfer {{ $order->order_number }}"
                        >
                    </a>
                @else
                    <p class="text-muted">Konsumen belum mengunggah bukti pembayaran.</p>
                @endif

                @if ($order->payment?->rejection_reason)
                    <div class="alert alert-warning" role="status">
                        <div class="alert-content"><strong>Alasan penolakan:</strong> {{ $order->payment->rejection_reason }}</div>
                    </div>
                @endif

                @if ($order->payment?->status === 'proof_submitted')
                    <form action="{{ route('dashboard.orders.verify-payment', $order) }}" method="POST" class="payment-review-form">
                        @csrf
                        @method('PATCH')
                        <div class="form-group">
                            <label for="decision" class="form-label">Keputusan pembayaran</label>
                            <select class="form-control @error('decision') is-invalid @enderror" id="decision" name="decision" required>
                                <option value="verified" @selected(old('decision') === 'verified')>Verifikasi pembayaran</option>
                                <option value="rejected" @selected(old('decision') === 'rejected')>Tolak bukti pembayaran</option>
                            </select>
                            @error('decision')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="rejection-reason" class="form-label">Alasan penolakan (wajib jika bukti ditolak)</label>
                            <textarea
                                class="form-control @error('rejection_reason') is-invalid @enderror"
                                id="rejection-reason"
                                name="rejection_reason"
                                rows="3"
                                maxlength="1000"
                            >{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                        <button class="btn btn-primary btn-block" type="submit">Simpan Keputusan</button>
                    </form>
                @endif
            </section>
        </aside>
    </div>
@endsection
