@extends('layouts.dashboard')

@section('title', 'Tambah Produk / Jasa — UMKM Connect')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Tambah Produk / Jasa</h1>
            <p class="page-subtitle">Lengkapi detail item yang ditawarkan usaha Anda.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informasi Item</h2>
            <x-status-badge :status="$business->business_type === 'creative' ? 'creative_service' : 'physical'" />
        </div>
        <div class="card-body">
            <form action="{{ route('dashboard.products.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('business.products._form', ['product' => null, 'submitLabel' => 'Simpan Item'])
            </form>
        </div>
    </div>
@endsection
