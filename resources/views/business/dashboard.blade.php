@extends('layouts.dashboard')

@section('title', 'Dashboard Usaha — UMKM CONNECT')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Ringkasan Dashboard</h1>
            <p class="page-subtitle">Pantau kegiatan dan kondisi usaha {{ $business->name }}.</p>
        </div>
    </header>

    <div class="grid grid-4 mb-lg">
        <x-metric-card
            title="Pemasukan Bulan Ini"
            :value="'Rp '.number_format($metrics['monthly_income'], 0, ',', '.')"
            subtitle="Transaksi income bulan berjalan"
            variant="success"
        />
        <x-metric-card
            title="Pesanan Aktif"
            :value="number_format($metrics['active_orders_count'], 0, ',', '.')"
            subtitle="Dibayar, diproses, atau siap"
            variant="primary"
        />
        <x-metric-card
            title="Stok Menipis"
            :value="number_format($metrics['low_stock_count'], 0, ',', '.')"
            subtitle="Produk fisik di bawah batas minimum"
            variant="warning"
        />
        <x-metric-card
            title="Arus Kas Bersih"
            :value="'Rp '.number_format($metrics['net_cash_flow'], 0, ',', '.')"
            subtitle="Pemasukan + modal − pengeluaran"
        />
    </div>

    <div class="dashboard-shortcuts mb-lg">
        <a class="btn btn-primary" href="{{ route('dashboard.pos.create') }}">Buka Kasir POS</a>
        <a class="btn btn-outline" href="{{ route('dashboard.products.create') }}">Tambah Produk</a>
        <a class="btn btn-outline" href="{{ route('dashboard.inventories.index') }}">Cek Stok</a>
        <a class="btn btn-outline" href="{{ route('dashboard.finance.index') }}">Lihat Keuangan</a>
    </div>

    <div class="grid grid-4 mb-lg">
        <x-metric-card
            title="Total Pemasukan"
            :value="'Rp '.number_format($metrics['total_income'], 0, ',', '.')"
            subtitle="Sepanjang pencatatan"
        />
        <x-metric-card
            title="Total Pengeluaran"
            :value="'Rp '.number_format($metrics['total_expense'], 0, ',', '.')"
            subtitle="Termasuk pembelian stok"
        />
        <x-metric-card
            title="Pesanan Menunggu Verifikasi"
            :value="number_format($metrics['pending_verification_count'], 0, ',', '.')"
            subtitle="Bukti bayar perlu diperiksa"
            variant="warning"
        />
        <x-metric-card
            title="Pesanan Selesai"
            :value="number_format($metrics['completed_orders_count'], 0, ',', '.')"
            subtitle="Total pesanan completed"
        />
    </div>

    <div class="dashboard-panels">
        <section class="card dashboard-panel">
            <div class="card-header">
                <h2 class="card-title">Pesanan Perlu Tindak Lanjut</h2>
                <a class="btn btn-outline btn-sm" href="{{ route('dashboard.orders.index') }}">Semua Pesanan</a>
            </div>
            @if ($metrics['recent_orders']->isEmpty())
                <div class="card-body">
                    <x-empty-state
                        title="Tidak ada pesanan yang perlu ditindaklanjuti"
                        description="Pesanan dengan bukti pembayaran atau fulfillment aktif akan muncul di sini."
                    />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Nomor Pesanan</th>
                                <th scope="col">Konsumen</th>
                                <th scope="col">Status Pesanan</th>
                                <th scope="col">Pembayaran</th>
                                <th scope="col">Total</th>
                                <th scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($metrics['recent_orders'] as $order)
                                <tr>
                                    <td>{{ $order->order_number }}</td>
                                    <td>{{ $order->customer?->name ?? 'Pelanggan umum' }}</td>
                                    <td><x-status-badge :status="$order->status" /></td>
                                    <td><x-status-badge :status="$order->payment?->status ?? 'unpaid'" /></td>
                                    <td>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                                    <td><a class="btn btn-outline btn-sm" href="{{ route('dashboard.orders.show', $order) }}">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card dashboard-panel">
            <div class="card-header">
                <h2 class="card-title">Peringatan Stok Menipis</h2>
                <a class="btn btn-outline btn-sm" href="{{ route('dashboard.inventories.index', ['low_stock' => 1]) }}">Kelola Stok</a>
            </div>
            @if ($metrics['low_stock_products']->isEmpty())
                <div class="card-body">
                    <x-empty-state
                        title="Semua stok dalam batas aman"
                        description="Produk fisik yang mencapai batas minimum akan muncul di sini."
                    />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Produk</th>
                                <th scope="col">Stok Saat Ini</th>
                                <th scope="col">Batas Minimum</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($metrics['low_stock_products'] as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td><span class="badge badge-warning">Stok Menipis</span> {{ $product->inventory?->current_stock ?? 0 }} {{ $product->unit }}</td>
                                    <td>{{ $product->inventory?->min_stock ?? 0 }} {{ $product->unit }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card dashboard-panel">
            <div class="card-header">
                <h2 class="card-title">Produk &amp; Jasa Terlaris</h2>
            </div>
            @if ($metrics['best_selling_items']->isEmpty())
                <div class="card-body">
                    <x-empty-state
                        title="Belum ada penjualan selesai"
                        description="Peringkat item akan dihitung dari kuantitas pada pesanan completed."
                    />
                </div>
            @else
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th scope="col">Item</th>
                                <th scope="col">Jenis</th>
                                <th scope="col">Terjual</th>
                                <th scope="col">Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($metrics['best_selling_items'] as $item)
                                <tr>
                                    <td>{{ $item->product_name }}</td>
                                    <td><x-status-badge :status="$item->item_type" /></td>
                                    <td>{{ number_format((int) $item->total_qty, 0, ',', '.') }} {{ $item->unit }}</td>
                                    <td>Rp {{ number_format((float) $item->total_revenue, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card dashboard-panel">
            <div class="card-header">
                <h2 class="card-title">Tren Penjualan 7 Hari Terakhir</h2>
            </div>
            @php($maxDailyRevenue = max(1, (float) collect($metrics['sales_trend'])->max('revenue')))
            <div class="card-body">
                <div class="sales-trend" role="list" aria-label="Tren omzet harian 7 hari terakhir">
                    @foreach ($metrics['sales_trend'] as $day)
                        @php($barLevel = $day['revenue'] > 0 ? max(1, min(5, (int) ceil($day['revenue'] / $maxDailyRevenue * 5))) : 0)
                        <div class="sales-trend-column" role="listitem" aria-label="{{ $day['label'] }}: {{ $day['completed_orders_count'] }} pesanan, Rp {{ number_format($day['revenue'], 0, ',', '.') }}">
                            <span class="sales-trend-value">{{ number_format($day['revenue'] / 1000, 0, ',', '.') }} rb</span>
                            <div class="sales-trend-track">
                                <span class="sales-trend-fill" data-level="{{ $barLevel }}"></span>
                            </div>
                            <strong>{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d M') }}</strong>
                            <small>{{ $day['completed_orders_count'] }} pesanan</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
@endsection
