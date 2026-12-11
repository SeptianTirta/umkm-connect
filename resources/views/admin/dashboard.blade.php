@extends('layouts.admin')

@section('title', 'Overview Ekosistem — Panel Admin')
@section('page_title', 'Overview Ekosistem Regional')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Overview Ekosistem UMKM CONNECT</h1>
        <p class="page-subtitle">Pantau pengajuan usaha baru dan distribusi akun di seluruh platform.</p>
    </div>
    <a href="{{ route('admin.businesses.index', ['status' => 'pending']) }}" class="btn btn-primary">
        Tinjau Pengajuan Pending ({{ $pendingBusinesses }})
    </a>
</div>

<div class="grid grid-4 mb-lg">
    <x-metric-card
        title="Total Usaha Terdaftar"
        :value="$totalBusinesses"
        subtitle="UMKM &amp; Mitra Kreatif"
    />
    <x-metric-card
        title="Menunggu Verifikasi"
        :value="$pendingBusinesses"
        subtitle="Perlu ditinjau Admin"
        variant="warning"
    />
    <x-metric-card
        title="Usaha Terverifikasi"
        :value="$approvedBusinesses"
        subtitle="Aktif di Marketplace"
        variant="success"
    />
    <x-metric-card
        title="Total Pengguna"
        :value="$totalUsers"
        subtitle="Seluruh peran akun"
        variant="primary"
    />
</div>

<div class="grid grid-2 mb-lg">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Komposisi Pengguna Platform</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Peran Akun</th>
                            <th class="text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Pemilik UMKM (<code>umkm_owner</code>)</td>
                            <td class="text-right font-bold">{{ $userCountsByRole['umkm_owner'] }}</td>
                        </tr>
                        <tr>
                            <td>Mitra Jasa Kreatif (<code>creative_partner</code>)</td>
                            <td class="text-right font-bold">{{ $userCountsByRole['creative_partner'] }}</td>
                        </tr>
                        <tr>
                            <td>Konsumen / Pembeli (<code>customer</code>)</td>
                            <td class="text-right font-bold">{{ $userCountsByRole['customer'] }}</td>
                        </tr>
                        <tr>
                            <td>Administrator (<code>admin</code>)</td>
                            <td class="text-right font-bold">{{ $userCountsByRole['admin'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Ringkasan Status Usaha</h2>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Status Verifikasi</th>
                            <th class="text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><x-status-badge status="approved" /></td>
                            <td class="text-right font-bold">{{ $approvedBusinesses }}</td>
                        </tr>
                        <tr>
                            <td><x-status-badge status="pending" /></td>
                            <td class="text-right font-bold">{{ $pendingBusinesses }}</td>
                        </tr>
                        <tr>
                            <td>Perlu Revisi / Ditolak</td>
                            <td class="text-right font-bold">{{ $revisionOrRejectedBusinesses }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Antrean Verifikasi Terbaru</h2>
        <a href="{{ route('admin.businesses.index') }}" class="btn btn-outline btn-sm">Lihat Semua Usaha</a>
    </div>
    <div class="card-body">
        @if ($recentPending->isEmpty())
            <x-empty-state
                title="Tidak ada antrean verifikasi baru"
                description="Seluruh pengajuan UMKM dan Mitra Kreatif saat ini sudah selesai ditinjau."
                :actionUrl="route('admin.businesses.index')"
                actionLabel="Lihat Daftar Usaha"
            />
        @else
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Usaha</th>
                            <th>Pemilik</th>
                            <th>Kategori</th>
                            <th>Wilayah</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentPending as $item)
                            <tr>
                                <td class="font-semibold">{{ $item->name }}</td>
                                <td>{{ $item->user?->name ?? '-' }}</td>
                                <td>{{ $item->category?->name ?? '-' }}</td>
                                <td>{{ $item->district }}, {{ $item->city }}</td>
                                <td><x-status-badge :status="$item->verification_status" /></td>
                                <td>
                                    <a href="{{ route('admin.businesses.index', ['status' => 'pending']) }}" class="btn btn-primary btn-sm">
                                        Periksa
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
