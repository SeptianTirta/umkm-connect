@extends('layouts.public')

@section('title', 'UMKM Connect — Ekosistem Bisnis Lokal')

@section('content')
    <x-empty-state
        title="Selamat datang di UMKM Connect"
        description="Jelajahi produk lokal dan layanan mitra kreatif dari pelaku usaha terverifikasi."
        :actionUrl="route('marketplace.catalog')"
        actionLabel="Jelajahi Marketplace"
    />
@endsection
