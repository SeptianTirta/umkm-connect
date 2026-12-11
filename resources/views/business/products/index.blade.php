@extends('layouts.dashboard')

@section('title', 'Produk & Jasa — UMKM CONNECT')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Produk &amp; Jasa</h1>
            <p class="page-subtitle">Kelola katalog {{ $business->business_type === 'creative' ? 'jasa kreatif' : 'produk fisik' }} usaha Anda.</p>
        </div>
        <a href="{{ route('dashboard.products.create') }}" class="btn btn-primary">Tambah Produk / Jasa</a>
    </div>

    @if ($products->isEmpty())
        <x-empty-state
            title="Belum ada produk atau jasa"
            description="Tambahkan item pertama agar katalog usaha Anda siap dikelola."
            :actionUrl="route('dashboard.products.create')"
            actionLabel="Tambah Produk / Jasa"
        />
    @else
        <div class="card">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Jenis</th>
                            @if ($business->business_type === 'product')
                                <th scope="col">Stok</th>
                            @endif
                            <th scope="col">Harga</th>
                            <th scope="col">Status</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="flex-center">
                                        @if ($product->image_path)
                                            <img src="{{ asset('storage/' . $product->image_path) }}" alt="Foto {{ $product->name }}" class="product-thumb">
                                        @else
                                            <div class="product-thumb" aria-hidden="true"></div>
                                        @endif
                                        <div>
                                            <strong>{{ $product->name }}</strong>
                                            @if ($product->sku)
                                                <div class="text-sm text-muted">SKU: {{ $product->sku }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $product->category->name }}</td>
                                <td><x-status-badge :status="$product->item_type" /></td>
                                @if ($business->business_type === 'product')
                                    <td>{{ number_format($product->inventory?->current_stock ?? 0) }} {{ $product->unit }}</td>
                                @endif
                                <td>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
                                <td>
                                    @if ($product->is_active)
                                        <span class="badge badge-success">Aktif</span>
                                    @else
                                        <span class="badge badge-neutral">Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="action-group">
                                        <a href="{{ route('dashboard.products.edit', $product) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        <form action="{{ route('dashboard.products.destroy', $product) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($products->hasPages())
                <div class="card-body">{{ $products->links() }}</div>
            @endif
        </div>
    @endif
@endsection
