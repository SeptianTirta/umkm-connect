@extends('layouts.dashboard')

@section('title', 'Purchase Order — UMKM CONNECT')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Purchase Order</h1>
            <p class="page-subtitle">Catat pembelian stok dan terima barang ke inventaris usaha.</p>
        </div>
        <a href="{{ route('dashboard.purchase-orders.create') }}" class="btn btn-primary">Buat Purchase Order</a>
    </div>

    <div class="card">
        @if ($purchaseOrders->isEmpty())
            <div class="card-body">
                <x-empty-state
                    title="Belum ada Purchase Order"
                    description="Buat Purchase Order untuk mencatat rencana pembelian stok dari pemasok."
                    :actionUrl="route('dashboard.purchase-orders.create')"
                    actionLabel="Buat Purchase Order"
                />
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Nomor PO</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Pemasok</th>
                            <th scope="col">Jumlah Item</th>
                            <th scope="col">Total</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchaseOrders as $purchaseOrder)
                            <tr>
                                <td><strong>{{ $purchaseOrder->po_number }}</strong></td>
                                <td>{{ $purchaseOrder->created_at?->format('d M Y') ?? '—' }}</td>
                                <td>{{ $purchaseOrder->supplier?->name ?? 'Tanpa pemasok' }}</td>
                                <td>{{ number_format($purchaseOrder->items_count, 0, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $purchaseOrder->total_amount, 0, ',', '.') }}</td>
                                <td><x-status-badge :status="$purchaseOrder->status" /></td>
                                <td>
                                    <a href="{{ route('dashboard.purchase-orders.show', $purchaseOrder) }}" class="btn btn-secondary btn-sm">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($purchaseOrders->hasPages())
                <div class="card-body">{{ $purchaseOrders->links() }}</div>
            @endif
        @endif
    </div>
@endsection
