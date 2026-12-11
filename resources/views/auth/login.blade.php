@extends('layouts.public')

@section('title', 'Masuk — UMKM CONNECT')

@section('content')
<div class="auth-wrapper">
    <div class="card">
        <div class="card-header">
            <div>
                <h1 class="card-title">Masuk ke UMKM CONNECT</h1>
                <p class="page-subtitle">Akses akun pelanggan, pelaku UMKM, mitra kreatif, atau admin.</p>
            </div>
        </div>

        <div class="card-body">
            <form action="{{ route('login.attempt') }}" method="POST" novalidate>
                @csrf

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
                        autofocus
                    >
                    @error('email')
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
                        placeholder="Masukkan kata sandi"
                        required
                    >
                    @error('password')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label class="form-check" for="remember">
                        <input
                            type="checkbox"
                            id="remember"
                            name="remember"
                            value="1"
                            {{ old('remember') ? 'checked' : '' }}
                        >
                        <span>Ingat sesi login saya</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <p class="text-center text-sm text-muted mt-md mb-sm">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold">Daftar sekarang</a>
            </p>
        </div>
    </div>
</div>
@endsection
