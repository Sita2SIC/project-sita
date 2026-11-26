@extends('layouts.pelanggan.app')

@section('title', 'Dashboard Pelanggan | Noona Salon')

@section('content')
<div class="container py-5">

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif

    {{-- Banner sambutan --}}
    <div class="banner-selamat">
        <div class="row align-items-center g-3">
            <div class="col-md-8">
                <h1>Selamat datang, {{ strtok(Auth::user()->nama_lengkap, ' ') }}.</h1>
                <p>Hari yang baik dimulai dengan merawat diri.<br>Siap untuk perawatan berikutnya?</p>
                <a href="{{ route('pelanggan.layanan') }}" class="btn btn-noona">+ Buat Reservasi</a>
            </div>
            <div class="col-md-4">
                <img src="{{ asset('images/salon-interior.jpg') }}" alt="Salon Noona" class="banner-foto">
            </div>
        </div>
    </div>

    <div class="row g-4 mt-1">
        <div class="col-lg-8">

            {{-- Reservasi mendatang --}}
            <h2 class="bagian-judul mb-3" style="font-size: 1.7rem;">Reservasi mendatang</h2>

            @if ($mendatang)
                <div class="kartu-putih mb-4">
                    <div class="d-flex justify-content-between mb-3">
                        <span class="small text-muted">{{ $mendatang->kode_reservasi }}</span>
                        <x-status-badge :status="$mendatang->status_reservasi" />
                    </div>
                    <div class="d-flex gap-3 align-items-center">
                        <img src="{{ $mendatang->layanan->foto_url }}" alt="{{ $mendatang->layanan->nama_layanan }}" style="width: 150px; height: 110px; object-fit: cover; border-radius: 10px;">
                        <div>
                            <h3 class="mb-1">{{ $mendatang->layanan->nama_layanan }}</h3>
                            <div class="small">{{ $mendatang->tanggal_reservasi->locale('id')->isoFormat('dddd, D MMMM YYYY') }} | {{ substr($mendatang->jam_reservasi, 0, 5) }} - {{ \Carbon\Carbon::parse($mendatang->jam_reservasi)->addMinutes($mendatang->layanan->durasi)->format('H:i') }}</div>
                            @if ($mendatang->pembayaran)
                                <div class="small mt-1">Total layanan <strong>Rp{{ number_format($mendatang->pembayaran->total_bayar, 0, ',', '.') }}</strong></div>
                                <div class="mt-2">
                                    <x-status-badge :status="$mendatang->pembayaran->status_pembayaran" />
                                    <span class="small ms-1">Rp{{ number_format($mendatang->pembayaran->diterima, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="{{ route('pelanggan.reservasi.show', $mendatang) }}" class="btn btn-outline-noona btn-sm">Lihat detail</a>
                    </div>
                </div>
            @else
                <div class="kartu-putih mb-4 text-muted">Belum ada reservasi mendatang. <a href="{{ route('pelanggan.layanan') }}">Buat reservasi sekarang</a>.</div>
            @endif

            {{-- Riwayat terbaru --}}
            <h2 class="bagian-judul mb-3" style="font-size: 1.7rem;">Riwayat terbaru</h2>
            <div class="kartu-putih p-0 overflow-hidden">
                <table class="tabel-riwayat mb-0">
                    <thead>
                        <tr><th>Layanan</th><th>Tanggal</th><th>Status</th><th>Pembayaran</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayat as $item)
                            <tr>
                                <td>{{ $item->layanan->nama_layanan }}</td>
                                <td>{{ $item->tanggal_reservasi->translatedFormat('d M Y') }}</td>
                                <td><x-status-badge :status="$item->status_reservasi" /></td>
                                <td>@if ($item->pembayaran)<x-status-badge :status="$item->pembayaran->status_pembayaran" />@endif</td>
                                <td>
                                    @if ($item->status_reservasi == 'selesai' && ! $item->ulasan && Route::has('pelanggan.ulasan.create'))
                                        <a href="{{ route('pelanggan.ulasan.create', $item) }}" class="small fw-semibold">Beri Ulasan</a>
                                    @else
                                        <a href="{{ route('pelanggan.reservasi.show', $item) }}" class="small fw-semibold">Lihat Detail</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat reservasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-lg-4">

            {{-- Notifikasi terbaru --}}
            <div class="kartu-putih mb-3">
                <h3>Notifikasi</h3>
                @forelse ($notifikasi as $n)
                    <div class="mb-2 p-2 rounded {{ $n->status == 'belum_dibaca' ? 'bg-light border-start border-3' : '' }}" style="font-size: 0.78rem;">
                        <strong class="d-block">{{ $n->judul }}</strong>
                        {{ $n->pesan }}
                    </div>
                @empty
                    <p class="small text-muted mb-0">Belum ada notifikasi.</p>
                @endforelse
                @if (Route::has('notifikasi.index'))
                    <a href="{{ route('notifikasi.index') }}" class="small">Lihat semua notifikasi &rarr;</a>
                @endif
            </div>

            <div class="kotak-catatan">
                <strong>Catatan</strong>
                <p class="mb-0 mt-2">Jangan lupa datang 10 menit sebelum jadwal. Kami akan menyiapkan pengalaman terbaik untuk Anda.</p>
            </div>
        </div>
    </div>
</div>
@endsection
