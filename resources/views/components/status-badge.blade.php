@props(['status' => 'pending'])

@php
    $normalized = strtolower((string) $status);

    $statusMap = [
        // Business verification statuses
        'pending' => ['label' => 'Menunggu Verifikasi', 'class' => 'badge-warning'],
        'approved' => ['label' => 'Terverifikasi', 'class' => 'badge-success'],
        'revision_required' => ['label' => 'Perlu Revisi', 'class' => 'badge-info'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'badge-danger'],

        // Order statuses
        'pending_payment' => ['label' => 'Menunggu Pembayaran', 'class' => 'badge-warning'],
        'paid' => ['label' => 'Dibayar', 'class' => 'badge-info'],
        'processing' => ['label' => 'Diproses', 'class' => 'badge-primary'],
        'ready' => ['label' => 'Siap Diambil / Dikirim', 'class' => 'badge-primary'],
        'completed' => ['label' => 'Selesai', 'class' => 'badge-success'],
        'cancelled' => ['label' => 'Dibatalkan', 'class' => 'badge-danger'],
        'marketplace' => ['label' => 'Marketplace', 'class' => 'badge-info'],
        'pos' => ['label' => 'Kasir (POS)', 'class' => 'badge-primary'],

        // Payment statuses
        'unpaid' => ['label' => 'Belum Dibayar', 'class' => 'badge-neutral'],
        'proof_submitted' => ['label' => 'Menunggu Cek Bukti', 'class' => 'badge-info'],
        'verified' => ['label' => 'Pembayaran Terverifikasi', 'class' => 'badge-success'],

        // Purchase Order statuses
        'draft' => ['label' => 'Draf', 'class' => 'badge-neutral'],
        'received' => ['label' => 'Diterima', 'class' => 'badge-success'],

        // Item & Transaction types
        'physical' => ['label' => 'Produk Fisik', 'class' => 'badge-primary'],
        'creative_service' => ['label' => 'Jasa Kreatif', 'class' => 'badge-accent'],
        'initial' => ['label' => 'Saldo Awal', 'class' => 'badge-primary'],
        'purchase_in' => ['label' => 'Pembelian Masuk', 'class' => 'badge-success'],
        'sale_out' => ['label' => 'Penjualan Keluar', 'class' => 'badge-danger'],
        'return_in' => ['label' => 'Retur Masuk', 'class' => 'badge-info'],
        'adjustment' => ['label' => 'Penyesuaian', 'class' => 'badge-warning'],
        'income' => ['label' => 'Pemasukan', 'class' => 'badge-success'],
        'expense' => ['label' => 'Pengeluaran', 'class' => 'badge-danger'],
        'capital' => ['label' => 'Modal', 'class' => 'badge-info'],

        // AI recommendation types
        'restock' => ['label' => 'Saran Restok', 'class' => 'badge-warning'],
        'pricing_alert' => ['label' => 'Peringatan Harga', 'class' => 'badge-danger'],
        'promotion_creative' => ['label' => 'Saran Promosi', 'class' => 'badge-accent'],
        'sales_forecast' => ['label' => 'Proyeksi Penjualan', 'class' => 'badge-info'],
        'stock_shortage' => ['label' => 'Stok kurang dari minat', 'class' => 'badge-danger'],
    ];

    $resolved = $statusMap[$normalized] ?? [
        'label' => ucfirst(str_replace('_', ' ', $normalized)),
        'class' => 'badge-neutral',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'badge ' . $resolved['class']]) }}>
    {{ $resolved['label'] }}
</span>
