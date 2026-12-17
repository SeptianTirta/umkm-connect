@extends('layouts.dashboard')

@section('title', 'Edit Pemasok — UMKM Connect')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Pemasok</h1>
            <p class="page-subtitle">Perbarui informasi kontak {{ $supplier->name }}.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('dashboard.suppliers.update', $supplier) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="name" class="form-label">Nama Pemasok</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            value="{{ old('name', $supplier->name) }}"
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
                            value="{{ old('contact_person', $supplier->contact_person) }}"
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
                            value="{{ old('phone', $supplier->phone) }}"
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
                        >{{ old('address', $supplier->address) }}</textarea>
                        @error('address')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="flex-between flex-wrap">
                    <a href="{{ route('dashboard.suppliers.index') }}" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
