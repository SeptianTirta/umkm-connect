@extends('layouts.dashboard')

@section('title', 'Pesanan Masuk — UMKM Connect')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Pesanan Masuk</h1>
            <p class="page-subtitle">Kelola pembayaran untuk pesanan {{ $business->name }}.</p>
        </div>
    </header>

    <form action="{{ route('dashboard.orders.index') }}" method="GET" class="card business-order-filters">
        <div class="form-group">
            <label for="order-search" class="form-label">Cari nomor pesanan</label>
            <input id="order-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}">
        </div>
        <div class="form-group">
            <label for="order-status" class="form-label">Status pesanan</label>
            <select id="order-status" class="form-control" name="status">
                <option value="">Semua status</option>
                @foreach (['pending_payment' => 'Menunggu Pembayaran', 'paid' => 'Dibayar', 'processing' => 'Diproses', 'ready' => 'Siap', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label for="payment-status" class="form-label">Status pembayaran</label>
            <select id="payment-status" class="form-control" name="payment_status">
                <option value="">Semua status</option>
                @foreach (['unpaid' => 'Belum dibayar', 'proof_submitted' => 'Menunggu verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="action-group">
            <button type="submit" class="btn btn-primary">Terapkan Filter</button>
            <a href="{{ route('dashboard.orders.index') }}" class="btn btn-outline">Atur Ulang</a>
        </div>
    </form>

    @if ($orders->isEmpty())
        <x-empty-state
            title="Belum ada pesanan masuk"
            description="Pesanan dari marketplace akan muncul di sini."
        />
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor Pesanan</th>
                            <th scope="col">Konsumen</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status Pesanan</th>
                            <th scope="col">Pembayaran</th>
                            <th scope="col">Kanal</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td>{{ $order->order_number }}</td>
                                <td>{{ $order->customer->name }}</td>
                                <td>{{ $order->created_at->format('d M Y, H:i') }}</td>
                                <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                                <td><x-status-badge :status="$order->payment?->status ?? 'unpaid'" /></td>
                                <td><x-status-badge :status="$order->source_channel" /></td>
                                <td>
                                    <div class="action-group">
                                        <a class="btn btn-outline btn-sm" href="{{ route('dashboard.orders.show', $order) }}">Detail</a>
                                        @php($nextStatus = ['paid' => 'processing', 'processing' => 'ready', 'ready' => 'completed'][$order->status] ?? null)
                                        @if ($nextStatus)
                                            <form action="{{ route('dashboard.orders.update-status', $order) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ $nextStatus }}">
                                                <button class="btn btn-primary btn-sm" type="submit">
                                                    {{ ['processing' => 'Proses Pesanan', 'ready' => 'Tandai Siap', 'completed' => 'Selesaikan Pesanan'][$nextStatus] }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())
                <div class="card-body">{{ $orders->links() }}</div>
            @endif
        </div>
    @endif
@endsection
