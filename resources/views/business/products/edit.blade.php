@extends('layouts.dashboard')

@section('title', 'Edit Produk / Jasa — UMKM Connect')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Produk / Jasa</h1>
            <p class="page-subtitle">Perbarui informasi {{ $product->name }}.</p>
        </div>
        <x-status-badge :status="$product->item_type" />
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Informasi Item</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('dashboard.products.update', $product) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('business.products._form', ['submitLabel' => 'Simpan Perubahan'])
            </form>
        </div>
    </div>
@endsection
