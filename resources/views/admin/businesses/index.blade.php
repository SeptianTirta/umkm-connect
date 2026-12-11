@extends('layouts.admin')

@section('title', 'Verifikasi UMKM & Mitra Kreatif — Panel Admin')
@section('page_title', 'Verifikasi Pengajuan Usaha')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Daftar &amp; Verifikasi Usaha</h1>
        <p class="page-subtitle">Tinjau profil UMKM dan Mitra Kreatif sebelum tampil di Marketplace publik.</p>
    </div>
</div>

<div class="card mb-lg">
    <div class="card-body">
        <div class="flex-between flex-wrap gap-md">
            <div class="filter-tabs" role="navigation" aria-label="Filter status verifikasi">
                <a href="{{ route('admin.businesses.index') }}" class="filter-tab {{ $statusFilter === null ? 'is-active' : '' }}">
                    Semua ({{ $statusCounts['all'] }})
                </a>
                <a href="{{ route('admin.businesses.index', ['status' => 'pending']) }}" class="filter-tab {{ $statusFilter === 'pending' ? 'is-active' : '' }}">
                    Menunggu ({{ $statusCounts['pending'] }})
                </a>
                <a href="{{ route('admin.businesses.index', ['status' => 'approved']) }}" class="filter-tab {{ $statusFilter === 'approved' ? 'is-active' : '' }}">
                    Terverifikasi ({{ $statusCounts['approved'] }})
                </a>
                <a href="{{ route('admin.businesses.index', ['status' => 'revision_required']) }}" class="filter-tab {{ $statusFilter === 'revision_required' ? 'is-active' : '' }}">
                    Perlu Revisi ({{ $statusCounts['revision_required'] }})
                </a>
                <a href="{{ route('admin.businesses.index', ['status' => 'rejected']) }}" class="filter-tab {{ $statusFilter === 'rejected' ? 'is-active' : '' }}">
                    Ditolak ({{ $statusCounts['rejected'] }})
                </a>
            </div>

            <form action="{{ route('admin.businesses.index') }}" method="GET" class="flex-center">
                @if ($statusFilter)
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <label for="search_q" class="form-label mb-sm">Cari</label>
                <input
                    type="search"
                    id="search_q"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Nama usaha, kota, atau pemilik..."
                >
                <button type="submit" class="btn btn-primary">Filter</button>
            </form>
        </div>
    </div>
</div>

@if ($businesses->isEmpty())
    <x-empty-state
        title="Belum ada pengajuan usaha ditemukan"
        description="Tidak ada data usaha yang cocok dengan filter status atau kata kunci saat ini."
        :actionUrl="route('admin.businesses.index')"
        actionLabel="Reset Filter"
    />
@else
    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Usaha &amp; Pemilik</th>
                        <th>Kategori &amp; Wilayah</th>
                        <th>Info Rekening</th>
                        <th>Status Saat Ini</th>
                        <th>Tindakan Verifikasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($businesses as $business)
                        <tr>
                            <td>
                                <div class="font-bold">{{ $business->name }}</div>
                                <div class="text-sm text-muted">
                                    Pemilik: {{ $business->user?->name ?? '-' }} ({{ $business->user?->email ?? '-' }})
                                </div>
                                <div class="text-xs text-muted mt-sm">{{ $business->address }}</div>
                            </td>
                            <td>
                                <div>{{ $business->category?->name ?? '-' }}</div>
                                <div class="text-xs text-muted">
                                    Tipe: {{ $business->business_type === 'creative' ? 'Jasa Kreatif' : 'Produk Fisik' }}
                                </div>
                                <div class="text-sm mt-sm">{{ $business->district }}, {{ $business->city }}</div>
                            </td>
                            <td>
                                @if ($business->bank_name || $business->bank_account_number)
                                    <div class="font-semibold">{{ $business->bank_name ?? '-' }}</div>
                                    <div class="text-sm">{{ $business->bank_account_number ?? '-' }}</div>
                                    <div class="text-xs text-muted">a.n. {{ $business->bank_account_holder ?? '-' }}</div>
                                @else
                                    <span class="text-sm text-muted">Belum diisi</span>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$business->verification_status" />
                                @if ($business->verification_note)
                                    <div class="text-xs text-muted mt-sm">
                                        Catatan: {{ $business->verification_note }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                <form
                                    action="{{ route('admin.businesses.verify', ['business' => $business->id, 'status' => $statusFilter]) }}"
                                    method="POST"
                                    class="verification-form"
                                >
                                    @csrf
                                    @method('PATCH')

                                    <label for="status_{{ $business->id }}" class="form-label text-xs">Keputusan Status</label>
                                    <select
                                        id="status_{{ $business->id }}"
                                        name="verification_status"
                                        class="form-select"
                                        required
                                    >
                                        <option value="approved" {{ $business->verification_status === 'approved' ? 'selected' : '' }}>
                                            Setujui (Approved)
                                        </option>
                                        <option value="revision_required" {{ $business->verification_status === 'revision_required' ? 'selected' : '' }}>
                                            Minta Revisi
                                        </option>
                                        <option value="rejected" {{ $business->verification_status === 'rejected' ? 'selected' : '' }}>
                                            Tolak Pengajuan
                                        </option>
                                    </select>

                                    <label for="note_{{ $business->id }}" class="form-label text-xs">Catatan Verifikasi</label>
                                    <input
                                        type="text"
                                        id="note_{{ $business->id }}"
                                        name="verification_note"
                                        value="{{ old('verification_note', $business->verification_note) }}"
                                        class="form-control"
                                        placeholder="Wajib jika revisi / ditolak"
                                    >

                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Status</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($businesses->hasPages())
            <div class="card-body">
                {{ $businesses->links() }}
            </div>
        @endif
    </div>
@endif
@endsection
