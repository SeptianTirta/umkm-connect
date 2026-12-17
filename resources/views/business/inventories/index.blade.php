@extends('layouts.dashboard')

@section('title', 'Manajemen Inventaris — UMKM Connect')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Manajemen Inventaris</h1>
            <p class="page-subtitle">Pantau persediaan produk fisik dan catat setiap perubahan stok.</p>
        </div>
    </div>

    <div class="grid grid-3 mb-lg">
        <x-metric-card
            title="Total SKU Fisik"
            :value="number_format($totalSku, 0, ',', '.')"
            subtitle="Produk fisik yang dikelola"
        />
        <x-metric-card
            title="Produk Stok Menipis"
            :value="number_format($lowStockCount, 0, ',', '.')"
            subtitle="Stok saat ini sama dengan atau di bawah batas minimum"
            variant="warning"
        />
        <x-metric-card
            title="Nilai Persediaan"
            :value="'Rp ' . number_format((float) $inventoryValue, 0, ',', '.')"
            subtitle="Stok berjalan dikalikan harga modal"
            variant="primary"
        />
    </div>

    @if ($business->business_type === 'product')
        @if ($physicalProducts->isNotEmpty())
            <div class="card mb-lg">
                <div class="card-header">
                    <h2 class="card-title">Penyesuaian Stok Manual</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('dashboard.inventories.adjust') }}" method="POST">
                        @csrf
                        <div class="grid grid-2">
                            <div class="form-group">
                                <label for="product_id" class="form-label">Produk Fisik</label>
                                <select
                                    id="product_id"
                                    name="product_id"
                                    class="form-select @error('product_id') is-invalid @enderror"
                                    required
                                >
                                    <option value="">-- Pilih Produk --</option>
                                    @foreach ($physicalProducts as $product)
                                        <option
                                            value="{{ $product->id }}"
                                            {{ (string) old('product_id') === (string) $product->id ? 'selected' : '' }}
                                        >
                                            {{ $product->name }}{{ $product->sku ? ' — ' . $product->sku : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('product_id')
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="direction" class="form-label">Arah Perubahan</label>
                                <select
                                    id="direction"
                                    name="direction"
                                    class="form-select @error('direction') is-invalid @enderror"
                                    required
                                >
                                    <option value="">-- Pilih Arah Stok --</option>
                                    <option value="in" {{ old('direction') === 'in' ? 'selected' : '' }}>Stok Masuk</option>
                                    <option value="out" {{ old('direction') === 'out' ? 'selected' : '' }}>Stok Keluar</option>
                                </select>
                                @error('direction')
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="grid grid-2">
                            <div class="form-group">
                                <label for="qty" class="form-label">Jumlah Stok</label>
                                <input
                                    type="number"
                                    id="qty"
                                    name="qty"
                                    value="{{ old('qty') }}"
                                    class="form-control @error('qty') is-invalid @enderror"
                                    min="1"
                                    step="1"
                                    required
                                >
                                @error('qty')
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="notes" class="form-label">Alasan Penyesuaian</label>
                                <input
                                    type="text"
                                    id="notes"
                                    name="notes"
                                    value="{{ old('notes') }}"
                                    class="form-control @error('notes') is-invalid @enderror"
                                    maxlength="255"
                                    required
                                >
                                @error('notes')
                                    <span class="form-error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="flex-between flex-wrap">
                            <span class="text-sm text-muted">Stok keluar tidak dapat melebihi saldo persediaan saat ini.</span>
                            <button type="submit" class="btn btn-primary">Catat Penyesuaian</button>
                        </div>
                    </form>
                </div>
            </div>
        @else
            <x-empty-state
                title="Belum ada produk fisik"
                description="Tambahkan produk fisik terlebih dahulu sebelum melakukan penyesuaian stok."
                :actionUrl="route('dashboard.products.create')"
                actionLabel="Tambah Produk"
                class="mb-lg"
            />
        @endif
    @else
        <x-empty-state
            title="Inventaris tidak digunakan untuk jasa kreatif"
            description="Manajemen stok fisik hanya tersedia untuk usaha produk."
            class="mb-lg"
        />
    @endif

    <div class="card mb-lg">
        <div class="card-header">
            <h2 class="card-title">Daftar Stok Produk Fisik</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('dashboard.inventories.index') }}" method="GET" class="grid grid-3">
                <div class="form-group">
                    <label for="q" class="form-label">Cari Nama Produk atau SKU</label>
                    <input
                        type="search"
                        id="q"
                        name="q"
                        value="{{ $search }}"
                        class="form-control"
                    >
                </div>
                <div class="form-group">
                    <label for="low_stock" class="form-label">Filter Kondisi Stok</label>
                    <select id="low_stock" name="low_stock" class="form-select">
                        <option value="0" {{ $lowStockOnly ? '' : 'selected' }}>Semua Produk</option>
                        <option value="1" {{ $lowStockOnly ? 'selected' : '' }}>Stok Menipis</option>
                    </select>
                </div>
                <div class="form-group flex-col justify-center">
                    <button type="submit" class="btn btn-secondary">Terapkan Filter</button>
                </div>
            </form>
        </div>

        @if ($stockProducts->isEmpty())
            <div class="card-body">
                <x-empty-state
                    title="Tidak ada produk stok yang cocok"
                    description="Ubah kata pencarian atau filter stok, atau tambahkan produk fisik ke katalog."
                />
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Produk</th>
                            <th scope="col">SKU</th>
                            <th scope="col">Stok Berjalan</th>
                            <th scope="col">Batas Minimum</th>
                            <th scope="col">Nilai per Unit</th>
                            <th scope="col">Status Stok</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($stockProducts as $product)
                            @php
                                $inventory = $product->inventory;
                                $isLowStock = $inventory && $inventory->current_stock <= $inventory->min_stock;
                            @endphp
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->sku ?: '—' }}</td>
                                <td>{{ number_format($inventory?->current_stock ?? 0, 0, ',', '.') }} {{ $product->unit }}</td>
                                <td>{{ number_format($inventory?->min_stock ?? 0, 0, ',', '.') }} {{ $product->unit }}</td>
                                <td>Rp {{ number_format((float) $product->cost_price, 0, ',', '.') }}</td>
                                <td>
                                    @if ($isLowStock)
                                        <span class="badge badge-warning">Stok Menipis</span>
                                    @elseif ($inventory)
                                        <span class="badge badge-success">Stok Aman</span>
                                    @else
                                        <span class="badge badge-neutral">Data Stok Tidak Tersedia</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($stockProducts->hasPages())
                <div class="card-body">{{ $stockProducts->links() }}</div>
            @endif
        @endif
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Riwayat Mutasi Stok</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('dashboard.inventories.index') }}" method="GET" class="grid grid-3">
                <div class="form-group">
                    <label for="movement_product_id" class="form-label">Filter Produk</label>
                    <select id="movement_product_id" name="product_id" class="form-select">
                        <option value="">Semua Produk</option>
                        @foreach ($physicalProducts as $product)
                            <option
                                value="{{ $product->id }}"
                                {{ (string) request('product_id') === (string) $product->id ? 'selected' : '' }}
                            >
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="movement_type" class="form-label">Filter Jenis Mutasi</label>
                    <select id="movement_type" name="type" class="form-select">
                        <option value="">Semua Jenis Mutasi</option>
                        @foreach ($movementTypes as $movementType => $movementLabel)
                            <option value="{{ $movementType }}" {{ request('type') === $movementType ? 'selected' : '' }}>
                                {{ $movementLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group flex-col justify-center">
                    <button type="submit" class="btn btn-secondary">Terapkan Filter</button>
                </div>
            </form>
        </div>

        @if ($movements->isEmpty())
            <div class="card-body">
                <x-empty-state
                    title="Belum ada riwayat mutasi"
                    description="Mutasi stok akan tercatat di sini setelah stok awal atau penyesuaian dilakukan."
                />
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Produk</th>
                            <th scope="col">Jenis Mutasi</th>
                            <th scope="col">Perubahan</th>
                            <th scope="col">Saldo Setelah</th>
                            <th scope="col">Alasan / Referensi</th>
                            <th scope="col">Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($movements as $movement)
                            <tr>
                                <td>{{ $movement->created_at?->format('d M Y H:i') ?? '—' }}</td>
                                <td>{{ $movement->product?->name ?? 'Produk tidak tersedia' }}</td>
                                <td><x-status-badge :status="$movement->type" /></td>
                                <td>{{ $movement->qty_change > 0 ? '+' : '' }}{{ number_format($movement->qty_change, 0, ',', '.') }}</td>
                                <td>{{ number_format($movement->balance_after, 0, ',', '.') }}</td>
                                <td>{{ $movement->notes ?: $movement->reference_type ?: '—' }}</td>
                                <td>{{ $movement->creator?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($movements->hasPages())
                <div class="card-body">{{ $movements->links() }}</div>
            @endif
        @endif
    </div>
@endsection
