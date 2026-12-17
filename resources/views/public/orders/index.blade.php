@extends('layouts.public')

@section('title', 'Pesanan Saya — UMKM Connect')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Pesanan Saya</h1>
            <p class="page-subtitle">Lihat status pesanan dari semua toko dalam satu tempat.</p>
        </div>
    </header>

    <form action="{{ route('orders.index') }}" method="GET" class="card order-filters">
        <div class="form-group">
            <label for="order-group">Kode grup pesanan</label>
            <input class="form-control" id="order-group" name="group" value="{{ $filters['group'] ?? '' }}" type="search">
        </div>
        <div class="form-group">
            <label for="order-status">Status pesanan</label>
            <select class="form-control" id="order-status" name="status">
                <option value="">Semua status</option>
                @foreach ([
                    'pending_payment' => 'Menunggu Pembayaran',
                    'paid' => 'Dibayar',
                    'processing' => 'Diproses',
                    'ready' => 'Siap Diambil / Dikirim',
                    'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                ] as $status => $label)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="action-group">
            <button type="submit" class="btn btn-primary">Filter Pesanan</button>
            <a href="{{ route('orders.index') }}" class="btn btn-outline">Atur Ulang</a>
        </div>
    </form>

    @if ($orders->isNotEmpty())
        <div class="order-list">
            @foreach ($orders as $order)
                <article class="card order-card">
                    <div class="order-card-header">
                        <div>
                            <span class="text-muted">Nomor Pesanan</span>
                            <h2><a href="{{ route('orders.show', $order) }}">{{ $order->order_number }}</a></h2>
                        </div>
                        <x-status-badge :status="$order->status" />
                    </div>
                    <div class="order-card-details">
                        <span><strong>Toko:</strong> {{ $order->business->name }}</span>
                        <span><strong>Grup:</strong> {{ $order->order_group_code }}</span>
                        <span><strong>Tanggal:</strong> {{ $order->created_at->format('d M Y, H:i') }}</span>
                        <span><strong>Jumlah item:</strong> {{ number_format($order->items->sum('qty')) }}</span>
                        @if ($order->payment)
                            <span class="order-payment-status">
                                <strong>Pembayaran:</strong>
                                <x-status-badge :status="$order->payment->status" />
                            </span>
                        @endif
                    </div>
                    <div class="order-card-footer">
                        <strong>Total: Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
                        <a class="btn btn-outline" href="{{ route('orders.show', $order) }}">Lihat Detail</a>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $orders->links() }}</div>
    @else
        <x-empty-state
            title="Belum ada pesanan"
            description="Pesanan yang Anda buat akan muncul di halaman ini."
            :actionUrl="route('marketplace.catalog')"
            actionLabel="Jelajahi Marketplace"
        />
    @endif
@endsection
