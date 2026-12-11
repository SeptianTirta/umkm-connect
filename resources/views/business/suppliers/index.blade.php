@extends('layouts.dashboard')

@section('title', 'Pemasok — UMKM CONNECT')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Pemasok</h1>
            <p class="page-subtitle">Simpan kontak pemasok untuk memudahkan pencatatan pembelian stok.</p>
        </div>
    </div>

    <div class="card mb-lg">
        <div class="card-header">
            <h2 class="card-title">Tambah Pemasok</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('dashboard.suppliers.store') }}" method="POST">
                @csrf
                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="name" class="form-label">Nama Pemasok</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name') }}"
                            class="form-control @error('name') is-invalid @enderror"
                            maxlength="150"
                            required
                        >
                        @error('name')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="contact_person" class="form-label">Nama Kontak (Opsional)</label>
                        <input
                            type="text"
                            id="contact_person"
                            name="contact_person"
                            value="{{ old('contact_person') }}"
                            class="form-control @error('contact_person') is-invalid @enderror"
                            maxlength="100"
                        >
                        @error('contact_person')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="phone" class="form-label">Nomor Telepon (Opsional)</label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="{{ old('phone') }}"
                            class="form-control @error('phone') is-invalid @enderror"
                            maxlength="30"
                        >
                        @error('phone')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label for="address" class="form-label">Alamat Pemasok (Opsional)</label>
                        <textarea
                            id="address"
                            name="address"
                            class="form-textarea @error('address') is-invalid @enderror"
                        >{{ old('address') }}</textarea>
                        @error('address')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Pemasok</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Daftar Pemasok</h2>
        </div>
        @if ($suppliers->isEmpty())
            <div class="card-body">
                <x-empty-state
                    title="Belum ada pemasok"
                    description="Tambahkan pemasok di atas agar informasi kontak tersimpan untuk pembelian berikutnya."
                />
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Nama Pemasok</th>
                            <th scope="col">Kontak</th>
                            <th scope="col">Telepon</th>
                            <th scope="col">Purchase Order</th>
                            <th scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($suppliers as $supplier)
                            <tr>
                                <td>
                                    <strong>{{ $supplier->name }}</strong>
                                    @if ($supplier->address)
                                        <div class="text-sm text-muted">{{ $supplier->address }}</div>
                                    @endif
                                </td>
                                <td>{{ $supplier->contact_person ?: '—' }}</td>
                                <td>{{ $supplier->phone ?: '—' }}</td>
                                <td>{{ number_format($supplier->purchase_orders_count, 0, ',', '.') }}</td>
                                <td>
                                    <div class="action-group">
                                        <a href="{{ route('dashboard.suppliers.edit', $supplier) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        @if ((int) $supplier->purchase_orders_count === 0)
                                            <form
                                                action="{{ route('dashboard.suppliers.destroy', $supplier) }}"
                                                method="POST"
                                                data-confirm="Hapus pemasok {{ $supplier->name }}?"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-sm text-muted">Terhubung ke PO</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($suppliers->hasPages())
                <div class="card-body">{{ $suppliers->links() }}</div>
            @endif
        @endif
    </div>
@endsection
