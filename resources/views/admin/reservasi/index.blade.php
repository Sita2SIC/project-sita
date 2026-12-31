@extends('layouts.admin.app')

@section('title', 'Kelola Reservasi | Noona Salon')

@section('content')
<div class="py-4">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
            <h1 class="judul-halaman">Kelola Reservasi</h1>
            <p class="mb-0 text-muted">Atur jadwal, pembayaran, dan kehadiran setiap pelanggan.</p>
        </div>
        <a href="{{ route('admin.reservasi.create') }}" class="btn btn-primary">+ Tambah Reservasi</a>
    </div>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif

    {{-- Filter status (dengan jumlah per status) --}}
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('admin.reservasi.index') }}" class="chip {{ request('status') ? '' : 'aktif' }}">Semua ({{ $jumlah->sum() }})</a>
        @foreach (['menunggu' => 'Menunggu', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $nilai => $teks)
            <a href="{{ route('admin.reservasi.index', ['status' => $nilai]) }}" class="chip {{ request('status') == $nilai ? 'aktif' : '' }}">{{ $teks }} ({{ $jumlah[$nilai] ?? 0 }})</a>
        @endforeach
    </div>

    {{-- Pencarian dan filter lain (method GET) --}}
    <form method="GET" action="{{ route('admin.reservasi.index') }}" class="row g-2 mb-3">
        @if (request('status'))
            <input type="hidden" name="status" value="{{ request('status') }}">
        @endif
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama atau nomor reservasi...">
        </div>
        <div class="col-md-3">
            <input type="date" name="tanggal" value="{{ request('tanggal') }}" class="form-control">
        </div>
        <div class="col-md-3">
            <select name="pembayaran" class="form-select">
                <option value="">Semua pembayaran</option>
                @foreach (['belum_bayar' => 'Belum Bayar', 'menunggu_konfirmasi' => 'Menunggu Konfirmasi', 'dp' => 'DP', 'lunas' => 'Lunas'] as $nilai => $teks)
                    <option value="{{ $nilai }}" {{ request('pembayaran') == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Cari</button>
            <a href="{{ route('admin.reservasi.index') }}" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table tabel-noona mb-0">
                <thead>
                    <tr>
                        <th class="ps-3">Reservasi</th>
                        <th>Pelanggan</th>
                        <th>Layanan</th>
                        <th>Stylist</th>
                        <th>Jadwal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td class="ps-3">{{ $item->kode_reservasi }}</td>
                            <td>{{ $item->user->nama_lengkap }}</td>
                            <td>{{ $item->layanan->nama_layanan }}</td>
                            <td>{{ $item->stylist->nama_stylist ?? '-' }}</td>
                            <td>{{ $item->tanggal_reservasi->translatedFormat('d M') }} &middot; {{ substr($item->jam_reservasi, 0, 5) }}</td>
                            <td>Rp{{ number_format($item->pembayaran->total_bayar ?? $item->layanan->harga, 0, ',', '.') }}</td>
                            <td><x-status-badge :status="$item->status_reservasi" /></td>
                            <td>@if ($item->pembayaran)<x-status-badge :status="$item->pembayaran->status_pembayaran" />@endif</td>
                            <td>
                                <a href="{{ route('admin.reservasi.show', $item) }}" class="aksi-link">Lihat</a> &middot;
                                <a href="{{ route('admin.reservasi.edit', $item) }}" class="aksi-link">Edit</a> &middot;
                                <form action="{{ route('admin.reservasi.destroy', $item) }}" method="POST" class="d-inline"
                                      onsubmit="return confirm('Hapus reservasi {{ $item->kode_reservasi }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-link p-0 aksi-link text-danger">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">Belum ada reservasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $data->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
