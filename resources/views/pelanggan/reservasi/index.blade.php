@extends('layouts.pelanggan.app')

@section('title', 'Reservasi Saya | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Perjalanan perawatan Anda.</h1>
    <p class="bagian-sub">Lihat jadwal, pembayaran, dan pengalaman perawatan Anda.</p>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif

    {{-- Pencarian dan filter (method GET) --}}
    <form method="GET" action="{{ route('pelanggan.reservasi.index') }}" class="row g-2 my-4 align-items-end">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari layanan atau nomor reservasi...">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach (['menunggu' => 'Menunggu', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'] as $nilai => $teks)
                    <option value="{{ $nilai }}" {{ request('status') == $nilai ? 'selected' : '' }}>{{ $teks }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="dari" value="{{ request('dari') }}" class="form-control" title="Dari tanggal">
        </div>
        <div class="col-md-2">
            <input type="date" name="sampai" value="{{ request('sampai') }}" class="form-control" title="Sampai tanggal">
        </div>
        <div class="col-md-1 d-grid">
            <button type="submit" class="btn btn-noona">Cari</button>
        </div>
    </form>

    <div class="kartu-putih p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="tabel-riwayat mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Layanan</th>
                        <th>Harga</th>
                        <th>Status reservasi</th>
                        <th>Pembayaran</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $item)
                        <tr>
                            <td>
                                {{ $item->tanggal_reservasi->translatedFormat('d M Y') }}
                                <small>{{ substr($item->jam_reservasi, 0, 5) }} WIB &middot; {{ $item->kode_reservasi }}</small>
                            </td>
                            <td class="fw-semibold">{{ $item->layanan->nama_layanan }}</td>
                            <td>Rp{{ number_format($item->pembayaran->total_bayar ?? $item->layanan->harga, 0, ',', '.') }}</td>
                            <td><x-status-badge :status="$item->status_reservasi" /></td>
                            <td>
                                @if ($item->pembayaran)
                                    <x-status-badge :status="$item->pembayaran->status_pembayaran" />
                                    @if ($item->pembayaran->status_pembayaran == 'dp')
                                        <small>Sisa Rp{{ number_format($item->pembayaran->sisa_bayar, 0, ',', '.') }}</small>
                                    @endif
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('pelanggan.reservasi.show', $item) }}" class="small fw-semibold">Lihat detail</a>

                                @if ($item->pembayaran && $item->pembayaran->status_pembayaran == 'belum_bayar' && $item->status_reservasi != 'dibatalkan')
                                    <a href="{{ route('pelanggan.reservasi.pembayaran', $item) }}" class="btn btn-noona btn-sm ms-2">Bayar</a>
                                @endif

                                @if ($item->bolehDiubahPelanggan())
                                    <a href="{{ route('pelanggan.reservasi.ubah', $item) }}" class="btn btn-outline-noona btn-sm ms-2">Ubah Jadwal</a>
                                @endif

                                @if ($item->status_reservasi == 'selesai' && ! $item->ulasan && Route::has('pelanggan.ulasan.create'))
                                    <a href="{{ route('pelanggan.ulasan.create', $item) }}" class="btn btn-outline-noona btn-sm ms-2">Beri Ulasan</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">Belum ada reservasi. <a href="{{ route('pelanggan.layanan') }}">Buat reservasi pertama Anda</a>.</td>
                        </tr>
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
