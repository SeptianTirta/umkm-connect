@extends('layouts.dashboard')

@section('title', 'Buat Purchase Order — UMKM CONNECT')

@section('content')
    @php
        $oldItems = old('items');
        if (is_array($oldItems)) {
            $oldItems = array_filter($oldItems, 'is_array');
        }
        if (! is_array($oldItems) || $oldItems === []) {
            $oldItems = [['product_id' => '', 'qty' => 1, 'unit_cost' => '']];
        }
        $nextItemIndex = max(array_map('intval', array_keys($oldItems))) + 1;
    @endphp

    <div class="page-header">
        <div>
            <h1 class="page-title">Buat Purchase Order</h1>
            <p class="page-subtitle">Tambahkan produk fisik yang akan dipesan. Stok baru bertambah setelah barang diterima.</p>
        </div>
    </div>

    @if ($products->isEmpty())
        <x-empty-state
            title="Belum ada produk fisik"
            description="Buat produk fisik terlebih dahulu agar dapat dicantumkan pada Purchase Order."
            :actionUrl="route('dashboard.products.create')"
            actionLabel="Tambah Produk"
        />
    @else
        <div class="card">
            <div class="card-body">
                <form
                    action="{{ route('dashboard.purchase-orders.store') }}"
                    method="POST"
                    data-purchase-order-form
                    data-next-index="{{ $nextItemIndex }}"
                >
                    @csrf

                    <div class="grid grid-2">
                        <div class="form-group">
                            <label for="supplier_id" class="form-label">Pemasok (Opsional)</label>
                            <select
                                id="supplier_id"
                                name="supplier_id"
                                class="form-select @error('supplier_id') is-invalid @enderror"
                            >
                                <option value="">-- Tanpa Pemasok --</option>
                                @foreach ($suppliers as $supplier)
                                    <option
                                        value="{{ $supplier->id }}"
                                        {{ (string) old('supplier_id') === (string) $supplier->id ? 'selected' : '' }}
                                    >
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('supplier_id')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="notes" class="form-label">Catatan Purchase Order (Opsional)</label>
                            <textarea
                                id="notes"
                                name="notes"
                                class="form-textarea @error('notes') is-invalid @enderror"
                            >{{ old('notes') }}</textarea>
                            @error('notes')
                                <span class="form-error">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="flex-between flex-wrap mb-md">
                        <h2 class="card-title">Item Pembelian</h2>
                        <button type="button" class="btn btn-secondary" data-add-po-item>Tambah Baris Item</button>
                    </div>

                    <div data-purchase-items>
                        @foreach ($oldItems as $index => $item)
                            @include('business.purchase-orders._item-row', compact('index', 'item', 'products'))
                        @endforeach
                    </div>
                    @error('items')
                        <span class="form-error mb-md">{{ $message }}</span>
                    @enderror
                    @error('items.*.product_id')
                        <span class="form-error mb-md">{{ $message }}</span>
                    @enderror
                    @error('items.*.qty')
                        <span class="form-error mb-md">{{ $message }}</span>
                    @enderror
                    @error('items.*.unit_cost')
                        <span class="form-error mb-md">{{ $message }}</span>
                    @enderror

                    <template data-po-item-template>
                        @include('business.purchase-orders._item-row', [
                            'index' => '__INDEX__',
                            'item' => ['product_id' => '', 'qty' => 1, 'unit_cost' => ''],
                            'products' => $products,
                        ])
                    </template>

                    <div class="flex-between flex-wrap mt-lg mb-lg">
                        <span class="text-sm text-muted">Estimasi Total: <strong data-po-estimated-total>Rp 0</strong></span>
                        <span class="text-sm text-muted">Total akhir dihitung kembali saat disimpan.</span>
                    </div>

                    <div class="flex-between flex-wrap">
                        <a href="{{ route('dashboard.purchase-orders.index') }}" class="btn btn-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">Simpan sebagai Draf</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
