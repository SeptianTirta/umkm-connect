@extends('layouts.public')

@section('title', 'Data Regional — UMKM CONNECT')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <p class="eyebrow">Ekosistem Bisnis Lokal</p>
            <h1 class="page-title">Dashboard Regional</h1>
            <p class="page-subtitle">Ringkasan UMKM terverifikasi, produk aktif, dan transaksi selesai secara agregat.</p>
        </div>
    </header>

    <div class="grid grid-4 mb-lg">
        <x-metric-card
            title="UMKM Terverifikasi"
            :value="number_format($analytics['verified_businesses_count'], 0, ',', '.')"
            subtitle="Usaha approved pada wilayah terpilih"
            variant="primary"
        />
        <x-metric-card
            title="Produk &amp; Jasa Aktif"
            :value="number_format($analytics['active_items_count'], 0, ',', '.')"
            subtitle="Item aktif dari usaha terverifikasi"
        />
        <x-metric-card
            title="Transaksi Selesai"
            :value="number_format($analytics['completed_transactions_count'], 0, ',', '.')"
            subtitle="Pesanan berstatus completed"
        />
        <x-metric-card
            title="Nilai Transaksi Regional"
            :value="'Rp '.number_format($analytics['regional_gmv'], 0, ',', '.')"
            subtitle="GMV pesanan selesai"
            variant="success"
        />
    </div>

    <form action="{{ route('marketplace.regional') }}" method="GET" class="card regional-filter-form mb-lg">
        <div class="form-group">
            <label class="form-label" for="regional-city">Kota / Kabupaten</label>
            <select class="form-control" id="regional-city" name="city">
                <option value="">Semua wilayah</option>
                @foreach ($analytics['cities'] as $city)
                    <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ $city }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label class="form-label" for="regional-category">Kategori usaha</label>
            <select class="form-control" id="regional-category" name="category">
                <option value="">Semua kategori</option>
                @foreach ($analytics['categories'] as $category)
                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="action-group">
            <button class="btn btn-primary" type="submit">Terapkan Filter</button>
            <a class="btn btn-outline" href="{{ route('marketplace.regional') }}">Atur Ulang</a>
        </div>
    </form>

    <div class="regional-tables">
        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Sebaran Ekosistem per Wilayah</h2>
            </div>
            @if (empty($analytics['city_distribution']))
                <div class="card-body">
                    <x-empty-state
                        title="Belum ada data wilayah"
                        description="Tidak ditemukan usaha terverifikasi untuk filter yang dipilih."
                    />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Kota / Kabupaten</th>
                                <th scope="col">UMKM Terverifikasi</th>
                                <th scope="col">Produk &amp; Jasa Aktif</th>
                                <th scope="col">Transaksi Selesai</th>
                                <th scope="col">Nilai Transaksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($analytics['city_distribution'] as $region)
                                <tr>
                                    <td>{{ $region['city'] }}</td>
                                    <td>
                                        <span class="regional-count">{{ number_format($region['verified_businesses_count'], 0, ',', '.') }}</span>
                                        <span class="regional-progress" aria-hidden="true">
                                            <span class="regional-progress-fill" data-level="{{ $region['distribution_level'] }}"></span>
                                        </span>
                                    </td>
                                    <td>{{ number_format($region['active_items_count'], 0, ',', '.') }}</td>
                                    <td>{{ number_format($region['completed_transactions_count'], 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($region['completed_gmv'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Distribusi per Kategori Usaha</h2>
            </div>
            @if (empty($analytics['category_distribution']))
                <div class="card-body">
                    <x-empty-state
                        title="Belum ada data kategori"
                        description="Kategori akan tampil setelah usaha terverifikasi tersedia."
                    />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Kategori</th>
                                <th scope="col">UMKM Terverifikasi</th>
                                <th scope="col">Item Aktif</th>
                                <th scope="col">Transaksi Selesai</th>
                                <th scope="col">Nilai Transaksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($analytics['category_distribution'] as $category)
                                <tr>
                                    <td>{{ $category['category_name'] }}</td>
                                    <td>
                                        <span class="regional-count">{{ number_format($category['verified_businesses_count'], 0, ',', '.') }}</span>
                                        <span class="regional-progress" aria-hidden="true">
                                            <span class="regional-progress-fill" data-level="{{ $category['distribution_level'] }}"></span>
                                        </span>
                                    </td>
                                    <td>{{ number_format($category['active_items_count'], 0, ',', '.') }}</td>
                                    <td>{{ number_format($category['completed_transactions_count'], 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format($category['completed_gmv'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
