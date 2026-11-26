@extends('layouts.pelanggan.app')

@section('title', 'Detail Reservasi | Noona Salon')

@section('content')
<div class="container py-5">

    <a href="{{ route('pelanggan.reservasi.index') }}" class="small">&larr; Kembali ke riwayat</a>
    <h1 class="bagian-judul mt-2">Detail reservasi</h1>
    <p class="bagian-sub">{{ $reservasi->kode_reservasi }}</p>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif

    @php $pembayaran = $reservasi->pembayaran; @endphp

    <div class="row g-3 mt-1">
        <div class="col-lg-7">
            <div class="kartu-putih mb-3">
                <h3>Perawatan</h3>
                <div class="d-flex gap-3 align-items-center">
                    <img src="{{ $reservasi->layanan->foto_url }}" alt="{{ $reservasi->layanan->nama_layanan }}" style="width: 120px; height: 90px; object-fit: cover; border-radius: 10px;">
                    <div>
                        <h4 class="h5 mb-1">{{ $reservasi->layanan->nama_layanan }}</h4>
                        <span class="small text-muted">{{ $reservasi->layanan->durasi }} menit</span>
                    </div>
                    <div class="ms-auto"><x-status-badge :status="$reservasi->status_reservasi" /></div>
                </div>
                <hr>
                <div class="ringkasan">
                    <div class="baris"><span>Tanggal</span><span>{{ $reservasi->tanggal_reservasi->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span></div>
                    <div class="baris"><span>Jam</span><span>{{ substr($reservasi->jam_reservasi, 0, 5) }} - {{ \Carbon\Carbon::parse($reservasi->jam_reservasi)->addMinutes($reservasi->layanan->durasi)->format('H:i') }}</span></div>
                    @if ($reservasi->catatan)
                        <div class="baris"><span>Catatan</span><span>{{ $reservasi->catatan }}</span></div>
                    @endif
                </div>
            </div>

            @if ($reservasi->ulasan)
                <div class="kartu-putih">
                    <h3>Ulasan Anda</h3>
                    <x-bintang :rating="$reservasi->ulasan->rating" />
                    <p class="small mt-2 mb-0">{{ $reservasi->ulasan->komentar }}</p>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="kartu-putih ringkasan">
                <h3>Pembayaran</h3>
                @if ($pembayaran)
                    <div class="baris"><span>Status</span><span><x-status-badge :status="$pembayaran->status_pembayaran" /></span></div>
                    <div class="baris"><span>Total layanan</span><span>Rp{{ number_format($pembayaran->total_bayar, 0, ',', '.') }}</span></div>
                    <div class="baris"><span>DP ({{ config('salon.persen_dp') }}%)</span><span>Rp{{ number_format($pembayaran->nominal_dp, 0, ',', '.') }}</span></div>
                    <div class="baris total"><span>Sisa dibayar di salon</span><span>Rp{{ number_format($pembayaran->status_pembayaran == 'lunas' ? 0 : $pembayaran->sisa_bayar, 0, ',', '.') }}</span></div>

                    @if ($pembayaran->metode_pembayaran)
                        <div class="baris"><span>Metode</span><span>{{ ucfirst($pembayaran->metode_pembayaran) }}</span></div>
                    @endif
                    @if ($pembayaran->bukti_pembayaran)
                        <p class="small mt-2 mb-0"><a href="{{ asset('storage/' . $pembayaran->bukti_pembayaran) }}" target="_blank">Lihat bukti pembayaran</a></p>
                    @endif

                    @if ($pembayaran->status_pembayaran == 'belum_bayar' && $reservasi->status_reservasi != 'dibatalkan')
                        <a href="{{ route('pelanggan.reservasi.pembayaran', $reservasi) }}" class="btn btn-noona w-100 mt-3">Bayar sekarang</a>
                    @endif
                @endif
            </div>

            @if ($reservasi->status_reservasi == 'selesai' && ! $reservasi->ulasan && Route::has('pelanggan.ulasan.create'))
                <a href="{{ route('pelanggan.ulasan.create', $reservasi) }}" class="btn btn-outline-noona w-100 mt-3">Beri Ulasan</a>
            @endif
        </div>
    </div>
</div>
@endsection
