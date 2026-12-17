@extends('layouts.dashboard')

@section('title', 'AI Business Assistant — UMKM Connect')

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">AI Business Assistant</h1>
            <p class="page-subtitle">Saran praktis dari data stok, harga, dan pesanan usaha {{ $business->name }}.</p>
        </div>
    </header>

    <x-alert />

    <section class="ai-panel mb-lg">
        <div class="card-header">
            <div>
                <h2 class="card-title">Analisis Usaha Berbasis Data</h2>
                <p class="page-subtitle">Analisis berjalan secara lokal dan deterministik. Data usaha Anda tidak dikirim ke layanan AI eksternal.</p>
            </div>
            <form action="{{ route('dashboard.ai.generate') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-primary">Jalankan Analisis AI Sekarang</button>
            </form>
        </div>
    </section>

    <div class="grid grid-4 mb-lg">
        <x-metric-card
            title="Saran Restok"
            :value="number_format((int) ($recommendationCounts['restock'] ?? 0), 0, ',', '.')"
            subtitle="Produk fisik perlu diperiksa"
            variant="warning"
        />
        <x-metric-card
            title="Peringatan Harga"
            :value="number_format((int) ($recommendationCounts['pricing_alert'] ?? 0), 0, ',', '.')"
            subtitle="Margin tipis atau negatif"
            variant="primary"
        />
        <x-metric-card
            title="Saran Promosi"
            :value="number_format((int) ($recommendationCounts['promotion_creative'] ?? 0), 0, ',', '.')"
            subtitle="Item dengan penjualan rendah"
        />
        <x-metric-card
            title="Proyeksi Penjualan"
            :value="number_format((int) ($recommendationCounts['sales_forecast'] ?? 0), 0, ',', '.')"
            subtitle="Perkiraan omzet tujuh hari"
            variant="success"
        />
    </div>

    <section class="card mb-lg">
        <div class="card-header">
            <div>
                <h2 class="card-title">Rekomendasi Usaha</h2>
                <p class="page-subtitle">Angka dan saran di bawah menjelaskan dasar setiap rekomendasi.</p>
            </div>
        </div>

        <div class="card-body">
            <form action="{{ route('dashboard.ai.index') }}" method="GET" class="ai-filter-form mb-lg">
                <div class="form-group">
                    <label for="type">Jenis Rekomendasi</label>
                    <select id="type" name="type" class="form-control">
                        <option value="">Semua jenis</option>
                        <option value="restock" @selected(($filters['type'] ?? '') === 'restock')>Saran restok</option>
                        <option value="pricing_alert" @selected(($filters['type'] ?? '') === 'pricing_alert')>Peringatan harga</option>
                        <option value="promotion_creative" @selected(($filters['type'] ?? '') === 'promotion_creative')>Saran promosi</option>
                        <option value="sales_forecast" @selected(($filters['type'] ?? '') === 'sales_forecast')>Proyeksi penjualan</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-outline">Terapkan Filter</button>
                @if (! empty($filters['type']))
                    <a class="btn btn-secondary" href="{{ route('dashboard.ai.index') }}">Hapus Filter</a>
                @endif
            </form>

            @if ($recommendations->isEmpty())
                <x-empty-state
                    title="Belum ada rekomendasi aktif"
                    description="Jalankan analisis untuk mendapatkan saran terbaru berdasarkan data usaha Anda."
                />
            @else
                <div class="ai-recommendation-grid">
                    @foreach ($recommendations as $recommendation)
                        @php($metrics = $recommendation->metrics_json ?? [])
                        <article class="card ai-recommendation-card">
                            <div class="ai-recommendation-heading">
                                <x-status-badge :status="$recommendation->recommendation_type" />
                                <small class="text-muted">Diperbarui {{ $recommendation->generated_at?->format('d/m/Y H:i') }}</small>
                            </div>

                            <div>
                                <h3 class="ai-recommendation-title">{{ $recommendation->title }}</h3>
                                @if ($recommendation->product)
                                    <p class="text-muted">{{ $recommendation->product->name }}</p>
                                @endif
                                <p class="ai-recommendation-advice">{{ $recommendation->summary }}</p>
                            </div>

                            <dl class="ai-recommendation-metrics">
                                @if ($recommendation->recommendation_type === 'restock')
                                    <div class="ai-recommendation-metric">
                                        <dt>Stok saat ini</dt>
                                        <dd>{{ number_format((int) ($metrics['current_stock'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Batas minimum</dt>
                                        <dd>{{ number_format((int) ($metrics['min_stock'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Waktu tunggu</dt>
                                        <dd>{{ number_format((int) ($metrics['lead_time_days'] ?? 0), 0, ',', '.') }} hari</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Saran jumlah restok</dt>
                                        <dd>{{ number_format((int) ($metrics['recommended_order_qty'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                @elseif ($recommendation->recommendation_type === 'pricing_alert')
                                    <div class="ai-recommendation-metric">
                                        <dt>Harga jual</dt>
                                        <dd>Rp {{ number_format((float) ($metrics['price'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Biaya / HPP</dt>
                                        <dd>Rp {{ number_format((float) ($metrics['cost_price'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Margin kotor</dt>
                                        <dd>{{ number_format((float) ($metrics['margin_percent'] ?? 0), 1, ',', '.') }}%</dd>
                                    </div>
                                @elseif ($recommendation->recommendation_type === 'promotion_creative')
                                    <div class="ai-recommendation-metric">
                                        <dt>Terjual 30 hari</dt>
                                        <dd>{{ number_format((int) ($metrics['units_sold_30_days'] ?? 0), 0, ',', '.') }} unit</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Pesanan selesai</dt>
                                        <dd>{{ number_format((int) ($metrics['completed_orders_30_days'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Saran aksi</dt>
                                        <dd>{{ $metrics['suggested_action'] ?? 'Buat kampanye promosi.' }}</dd>
                                    </div>
                                    @if (! empty($metrics['verified_creative_partners']))
                                        <div class="ai-recommendation-metric">
                                            <dt>Mitra kreatif terverifikasi</dt>
                                            <dd>{{ implode(', ', $metrics['verified_creative_partners']) }}</dd>
                                        </div>
                                    @endif
                                @elseif ($recommendation->recommendation_type === 'sales_forecast')
                                    <div class="ai-recommendation-metric">
                                        <dt>Omzet historis</dt>
                                        <dd>Rp {{ number_format((float) ($metrics['historical_revenue'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Proyeksi 7 hari</dt>
                                        <dd>Rp {{ number_format((float) ($metrics['projected_7d_revenue'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                    <div class="ai-recommendation-metric">
                                        <dt>Pesanan historis selesai</dt>
                                        <dd>{{ number_format((int) ($metrics['completed_orders'] ?? 0), 0, ',', '.') }}</dd>
                                    </div>
                                @endif
                            </dl>

                            <div class="ai-recommendation-actions">
                                <form
                                    action="{{ route('dashboard.ai.dismiss', $recommendation) }}"
                                    method="POST"
                                    data-confirm="Tandai rekomendasi ini selesai dan sembunyikan dari daftar aktif?"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline">Tandai Selesai / Abaikan</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-lg">
                    {{ $recommendations->links() }}
                </div>
            @endif
        </div>
    </section>
@endsection
