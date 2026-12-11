@extends('layouts.dashboard')

@section('title', 'Profil & Status Usaha — UMKM CONNECT')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Profil &amp; Status Verifikasi Usaha</h1>
        <p class="page-subtitle">
            Lengkapi identitas usaha, wilayah, dan rekening pembayaran agar Admin dapat memverifikasi toko Anda.
        </p>
    </div>

    <div>
        @if ($business)
            <x-status-badge :status="$business->verification_status" />
        @else
            <span class="badge badge-neutral">Belum Mengajukan Usaha</span>
        @endif
    </div>
</div>

@if ($business && $business->verification_status === 'revision_required')
    <div class="alert alert-warning" role="alert">
        <div class="alert-content">
            <strong>Profil Usaha Memerlukan Revisi</strong>
            <p class="mt-sm mb-sm">{{ $business->verification_note }}</p>
            <span class="text-sm">Perbarui data usaha di bawah ini, lalu simpan untuk mengajukan peninjauan ulang ke Admin.</span>
        </div>
    </div>
@elseif ($business && $business->verification_status === 'rejected')
    <div class="alert alert-error" role="alert">
        <div class="alert-content">
            <strong>Pengajuan Usaha Ditolak</strong>
            <p class="mt-sm mb-sm">{{ $business->verification_note }}</p>
        </div>
    </div>
@elseif ($business && $business->verification_status === 'pending')
    <div class="alert alert-info" role="alert">
        <div class="alert-content">
            <strong>Menunggu Verifikasi Admin:</strong> Profil usaha Anda sedang dalam antrean peninjauan. Fitur operasional akan terbuka setelah status menjadi <em>Terverifikasi</em>.
        </div>
    </div>
@elseif (! $business)
    <div class="alert alert-info" role="alert">
        <div class="alert-content">
            <strong>Langkah Awal Onboarding:</strong> Silakan isi formulir profil usaha Anda di bawah ini untuk mengajukan verifikasi ke Admin.
        </div>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <h2 class="card-title">
            {{ $business ? 'Perbarui Profil Usaha' : 'Pengajuan Profil Usaha Baru' }}
        </h2>
        <span class="badge badge-primary">
            {{ $expectedType === 'creative' ? 'Mitra Jasa Kreatif' : 'UMKM Produk Fisik' }}
        </span>
    </div>

    <div class="card-body">
        <form action="{{ route('dashboard.business.update') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="name" class="form-label">Nama Usaha / Toko</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name', $business?->name) }}"
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="Contoh: Keripik Tempe Lestari"
                        required
                    >
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="category_id" class="form-label">Kategori Usaha</label>
                    <select
                        id="category_id"
                        name="category_id"
                        class="form-select @error('category_id') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($categories as $category)
                            <option
                                value="{{ $category->id }}"
                                {{ (string) old('category_id', $business?->category_id) === (string) $category->id ? 'selected' : '' }}
                            >
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Deskripsi Usaha</label>
                <textarea
                    id="description"
                    name="description"
                    class="form-textarea @error('description') is-invalid @enderror"
                    placeholder="Ceritakan produk unggulan atau layanan kreatif yang Anda tawarkan..."
                >{{ old('description', $business?->description) }}</textarea>
                @error('description')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid grid-2">
                <div class="form-group">
                    <label for="district" class="form-label">Kecamatan</label>
                    <input
                        type="text"
                        id="district"
                        name="district"
                        value="{{ old('district', $business?->district) }}"
                        class="form-control @error('district') is-invalid @enderror"
                        placeholder="Contoh: Coblong"
                        required
                    >
                    @error('district')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="city" class="form-label">Kota / Kabupaten</label>
                    <input
                        type="text"
                        id="city"
                        name="city"
                        value="{{ old('city', $business?->city) }}"
                        class="form-control @error('city') is-invalid @enderror"
                        placeholder="Contoh: Kota Bandung"
                        required
                    >
                    @error('city')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="address" class="form-label">Alamat Lengkap Usaha</label>
                <textarea
                    id="address"
                    name="address"
                    class="form-textarea @error('address') is-invalid @enderror"
                    placeholder="Jalan, nomor bangunan, RT/RW, patokan lokasi"
                    required
                >{{ old('address', $business?->address) }}</textarea>
                @error('address')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="grid grid-3">
                <div class="form-group">
                    <label for="bank_name" class="form-label">Nama Bank (Transfer Pembayaran)</label>
                    <input
                        type="text"
                        id="bank_name"
                        name="bank_name"
                        value="{{ old('bank_name', $business?->bank_name) }}"
                        class="form-control @error('bank_name') is-invalid @enderror"
                        placeholder="Contoh: BCA / BRI / Mandiri"
                    >
                    @error('bank_name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="bank_account_number" class="form-label">Nomor Rekening</label>
                    <input
                        type="text"
                        id="bank_account_number"
                        name="bank_account_number"
                        value="{{ old('bank_account_number', $business?->bank_account_number) }}"
                        class="form-control @error('bank_account_number') is-invalid @enderror"
                        placeholder="Contoh: 1234567890"
                    >
                    @error('bank_account_number')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="bank_account_holder" class="form-label">Nama Pemilik Rekening</label>
                    <input
                        type="text"
                        id="bank_account_holder"
                        name="bank_account_holder"
                        value="{{ old('bank_account_holder', $business?->bank_account_holder) }}"
                        class="form-control @error('bank_account_holder') is-invalid @enderror"
                        placeholder="Sesuai buku tabungan"
                    >
                    @error('bank_account_holder')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="logo" class="form-label">Logo Usaha (Opsional, JPG/PNG/WEBP maks. 2MB)</label>
                @if ($business?->logo_path)
                    <div class="flex-center mb-sm">
                        <img src="{{ asset('storage/' . $business->logo_path) }}" alt="Logo {{ $business->name }}" class="logo-preview">
                        <span class="text-sm text-muted">Logo saat ini. Unggah file baru jika ingin mengganti.</span>
                    </div>
                @endif
                <input
                    type="file"
                    id="logo"
                    name="logo"
                    accept="image/jpeg,image/png,image/webp"
                    class="form-control @error('logo') is-invalid @enderror"
                >
                @error('logo')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="flex-between flex-wrap mt-lg">
                <span class="text-sm text-muted">
                    Tipe usaha ditetapkan otomatis sesuai peran akun Anda.
                </span>
                <button type="submit" class="btn btn-primary">
                    {{ $business ? 'Simpan Perubahan Profil' : 'Ajukan Verifikasi Usaha' }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
