@extends('layouts.dashboard')

@section('title', 'Detail Purchase Order — UMKM CONNECT')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Purchase Order {{ $purchaseOrder->po_number }}</h1>
            <p class="page-subtitle">Dibuat {{ $purchaseOrder->created_at?->format('d M Y H:i') ?? '—' }}</p>
        </div>
        <x-status-badge :status="$purchaseOrder->status" />
    </div>

    <div class="card mb-lg">
        <div class="card-header">
            <h2 class="card-title">Informasi Pembelian</h2>
        </div>
        <div class="card-body">
            <div class="grid grid-2">
                <div>
                    <strong>Pemasok</strong>
                    <p class="text-muted">{{ $purchaseOrder->supplier?->name ?? 'Tanpa pemasok' }}</p>
                </div>
                <div>
                    <strong>Total Purchase Order</strong>
                    <p class="text-primary font-bold">Rp {{ number_format((float) $purchaseOrder->total_amount, 0, ',', '.') }}</p>
                </div>
                @if ($purchaseOrder->received_at)
                    <div>
                        <strong>Diterima Pada</strong>
                        <p class="text-muted">{{ $purchaseOrder->received_at->format('d M Y H:i') }}</p>
                    </div>
                @endif
                @if ($purchaseOrder->notes)
                    <div>
                        <strong>Catatan</strong>
                        <p class="text-muted">{{ $purchaseOrder->notes }}</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="card mb-lg">
        <div class="card-header">
            <h2 class="card-title">Rincian Item</h2>
        </div>
        @if ($purchaseOrder->items->isEmpty())
            <div class="card-body">
                <x-empty-state title="PO tidak memiliki item" description="Tidak ada rincian item yang dapat ditampilkan." />
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Biaya per Unit</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchaseOrder->items as $item)
                            <tr>
                                <td>{{ $item->product?->name ?? 'Produk tidak tersedia' }}</td>
                                <td>{{ number_format($item->qty, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $item->unit_cost, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="flex-between flex-wrap">
        <a href="{{ route('dashboard.purchase-orders.index') }}" class="btn btn-secondary">Kembali ke Purchase Order</a>
        @if ($purchaseOrder->status === 'draft')
            <div class="action-group">
                <form
                    action="{{ route('dashboard.purchase-orders.receive', $purchaseOrder) }}"
                    method="POST"
                >
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="btn btn-primary"
                        data-confirm="Terima semua barang pada PO {{ $purchaseOrder->po_number }}? Stok dan pengeluaran akan dicatat."
                    >
                        Terima Barang
                    </button>
                </form>
                <form
                    action="{{ route('dashboard.purchase-orders.cancel', $purchaseOrder) }}"
                    method="POST"
                >
                    @csrf
                    @method('PATCH')
                    <button
                        type="submit"
                        class="btn btn-danger"
                        data-confirm="Batalkan PO {{ $purchaseOrder->po_number }}? Tindakan ini tidak dapat dibatalkan."
                    >
                        Batalkan PO
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
