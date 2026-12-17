@extends('layouts.public')

@section('title', 'Daftar Akun — UMKM Connect')

@section('content')
<div class="auth-wrapper">
    <div class="card">
        <div class="card-header">
            <div>
                <h1 class="card-title">Daftar Akun Baru</h1>
                <p class="page-subtitle">Pilih peran Anda untuk bergabung di ekosistem bisnis lokal.</p>
            </div>
        </div>

        <div class="card-body">
            <form action="{{ route('register.store') }}" method="POST" novalidate>
                @csrf

                <div class="form-group">
                    <label for="name" class="form-label">Nama Lengkap</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        value="{{ old('name') }}"
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="Contoh: Budi Santoso"
                        required
                        autofocus
                    >
                    @error('name')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Alamat Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="nama@contoh.com"
                        required
                    >
                    @error('email')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Nomor Telepon / WhatsApp (Opsional)</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="{{ old('phone') }}"
                        class="form-control @error('phone') is-invalid @enderror"
                        placeholder="081234567890"
                    >
                    @error('phone')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="role" class="form-label">Daftar Sebagai</label>
                    <select
                        id="role"
                        name="role"
                        class="form-select @error('role') is-invalid @enderror"
                        required
                    >
                        <option value="customer" {{ old('role', 'customer') === 'customer' ? 'selected' : '' }}>
                            Pembeli / Konsumen
                        </option>
                        <option value="umkm_owner" {{ old('role') === 'umkm_owner' ? 'selected' : '' }}>
                            Pemilik UMKM (Produk Fisik / Kuliner / Kerajinan)
                        </option>
                        <option value="creative_partner" {{ old('role') === 'creative_partner' ? 'selected' : '' }}>
                            Mitra Jasa Kreatif (Desain / Fotografi / Branding)
                        </option>
                    </select>
                    @error('role')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Minimal 8 karakter"
                        required
                    >
                    @error('password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation" class="form-label">Konfirmasi Kata Sandi</label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="form-control"
                        placeholder="Ulangi kata sandi"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Buat Akun</button>
            </form>

            <p class="text-center text-sm text-muted mt-md mb-sm">
                Sudah memiliki akun?
                <a href="{{ route('login') }}" class="font-semibold">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
@endsection
