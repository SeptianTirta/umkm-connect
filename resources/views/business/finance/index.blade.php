@extends('layouts.dashboard')

@section('title', 'Keuangan & Arus Kas — UMKM CONNECT')

@section('alerts')
    <x-alert />
@endsection

@section('content')
    <header class="page-header">
        <div>
            <h1 class="page-title">Keuangan &amp; Arus Kas</h1>
            <p class="page-subtitle">Pantau pemasukan, pengeluaran, modal, dan estimasi laba {{ $business->name }}.</p>
        </div>
    </header>

    <div class="grid grid-3 mb-lg finance-kpi-grid">
        <x-metric-card
            title="Total Pemasukan"
            :value="'Rp '.number_format($summary['total_income'], 0, ',', '.')"
            subtitle="Transaksi income dalam periode terpilih"
            variant="success"
        />
        <x-metric-card
            title="Total Pengeluaran"
            :value="'Rp '.number_format($summary['total_expense'], 0, ',', '.')"
            subtitle="Termasuk pembelian stok dan pengeluaran manual"
            variant="warning"
        />
        <x-metric-card
            title="Modal Masuk"
            :value="'Rp '.number_format($summary['total_capital'], 0, ',', '.')"
            subtitle="Transaksi capital dalam periode terpilih"
        />
        <x-metric-card
            title="Arus Kas Bersih"
            :value="'Rp '.number_format($summary['net_cash_flow'], 0, ',', '.')"
            subtitle="Pemasukan + modal − pengeluaran"
            variant="primary"
        />
        <x-metric-card
            title="Estimasi Laba Kotor"
            :value="'Rp '.number_format($summary['gross_profit'], 0, ',', '.')"
            :subtitle="'Pemasukan dikurangi estimasi HPP Rp '.number_format($summary['estimated_cogs'], 0, ',', '.')"
        />
    </div>

    <section class="card finance-panel mb-lg">
        <div class="card-header">
            <h2 class="card-title">Catat Transaksi Manual</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('dashboard.finance.store') }}" method="POST" class="finance-form">
                @csrf
                <div class="grid grid-2">
                    <div class="form-group">
                        <label class="form-label" for="transaction-type">Jenis transaksi</label>
                        <select class="form-control @error('type') is-invalid @enderror" id="transaction-type" name="type" required>
                            <option value="">Pilih jenis transaksi</option>
                            <option value="income" @selected(old('type') === 'income')>Pemasukan</option>
                            <option value="expense" @selected(old('type') === 'expense')>Pengeluaran</option>
                            <option value="capital" @selected(old('type') === 'capital')>Modal</option>
                        </select>
                        @error('type')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="transaction-category">Kategori</label>
                        <input
                            class="form-control @error('category') is-invalid @enderror"
                            id="transaction-category"
                            name="category"
                            type="text"
                            maxlength="80"
                            value="{{ old('category') }}"
                            required
                        >
                        @error('category')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="transaction-amount">Jumlah (Rp)</label>
                        <input
                            class="form-control @error('amount') is-invalid @enderror"
                            id="transaction-amount"
                            name="amount"
                            type="number"
                            min="1"
                            step="0.01"
                            value="{{ old('amount') }}"
                            required
                        >
                        @error('amount')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="transaction-date">Tanggal transaksi</label>
                        <input
                            class="form-control @error('transaction_date') is-invalid @enderror"
                            id="transaction-date"
                            name="transaction_date"
                            type="date"
                            value="{{ old('transaction_date', now()->toDateString()) }}"
                            required
                        >
                        @error('transaction_date')
                            <span class="form-error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="transaction-description">Keterangan (opsional)</label>
                    <textarea
                        class="form-control @error('description') is-invalid @enderror"
                        id="transaction-description"
                        name="description"
                        rows="3"
                        maxlength="1000"
                    >{{ old('description') }}</textarea>
                    @error('description')
                        <span class="form-error">{{ $message }}</span>
                    @enderror
                </div>
                <button class="btn btn-primary" type="submit">Simpan Transaksi</button>
            </form>
        </div>
    </section>

    <section class="card finance-panel">
        <div class="card-header">
            <h2 class="card-title">Buku Kas</h2>
        </div>
        <div class="card-body">
            <form action="{{ route('dashboard.finance.index') }}" method="GET" class="finance-filter-form">
                <div class="form-group">
                    <label class="form-label" for="filter-type">Jenis transaksi</label>
                    <select class="form-control" id="filter-type" name="type">
                        <option value="">Semua jenis</option>
                        <option value="income" @selected(($filters['type'] ?? '') === 'income')>Pemasukan</option>
                        <option value="expense" @selected(($filters['type'] ?? '') === 'expense')>Pengeluaran</option>
                        <option value="capital" @selected(($filters['type'] ?? '') === 'capital')>Modal</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="filter-start-date">Dari tanggal</label>
                    <input class="form-control" id="filter-start-date" name="start_date" type="date" value="{{ $filters['start_date'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="filter-end-date">Sampai tanggal</label>
                    <input class="form-control" id="filter-end-date" name="end_date" type="date" value="{{ $filters['end_date'] ?? '' }}">
                </div>
                <div class="form-group">
                    <label class="form-label" for="filter-search">Cari kategori atau keterangan</label>
                    <input class="form-control" id="filter-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}">
                </div>
                <div class="action-group">
                    <button class="btn btn-secondary" type="submit">Terapkan Filter</button>
                    <a class="btn btn-outline" href="{{ route('dashboard.finance.index') }}">Atur Ulang</a>
                </div>
            </form>
        </div>

        @if ($transactions->isEmpty())
            <div class="card-body">
                <x-empty-state
                    title="Belum ada transaksi keuangan"
                    description="Transaksi manual, pemasukan dari pesanan selesai, dan pengeluaran PO akan tercatat di buku kas."
                />
            </div>
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Jenis</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Sumber Referensi</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col">Jumlah</th>
                            <th scope="col">Dicatat oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->transaction_date->format('d M Y') }}</td>
                                <td><x-status-badge :status="$transaction->type" /></td>
                                <td>{{ $transaction->category }}</td>
                                <td>
                                    @switch($transaction->reference_type)
                                        @case('order')
                                            Pesanan #{{ $transaction->reference_id }}
                                            @break
                                        @case('purchase_order')
                                            PO #{{ $transaction->reference_id }}
                                            @break
                                        @default
                                            Manual
                                    @endswitch
                                </td>
                                <td>{{ $transaction->description ?: '—' }}</td>
                                <td class="finance-amount">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
                                <td>{{ $transaction->creator?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($transactions->hasPages())
                <div class="card-body">{{ $transactions->links() }}</div>
            @endif
        @endif
    </section>
@endsection
