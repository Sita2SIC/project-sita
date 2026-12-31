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
    @if ($errors->any())
        <x-alert type="danger">{{ $errors->first() }}</x-alert>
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
                    <div class="baris"><span>Stylist</span><span>{{ $reservasi->stylist->nama_stylist ?? '-' }}</span></div>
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

                    @if (in_array($pembayaran->status_pembayaran, ['dp', 'lunas']) && $reservasi->status_reservasi != 'dibatalkan')
                        <a href="{{ route('pelanggan.reservasi.struk', $reservasi) }}" class="btn btn-outline-noona w-100 mt-3">Unduh Struk PDF</a>
                    @endif
                @endif
            </div>

            @if ($reservasi->status_reservasi == 'selesai' && ! $reservasi->ulasan && Route::has('pelanggan.ulasan.create'))
                <a href="{{ route('pelanggan.ulasan.create', $reservasi) }}" class="btn btn-outline-noona w-100 mt-3">Beri Ulasan</a>
            @endif

            @if ($reservasi->bolehDiubahPelanggan())
                <a href="{{ route('pelanggan.reservasi.ubah', $reservasi) }}" class="btn btn-outline-noona w-100 mt-3">Ubah Jadwal</a>
                <button type="button" class="btn btn-outline-danger w-100 mt-2" data-bs-toggle="modal" data-bs-target="#modalBatalReservasi">
                    Batalkan Reservasi
                </button>
            @elseif (in_array($reservasi->status_reservasi, ['menunggu', 'dikonfirmasi']))
                <p class="small text-muted mt-3 mb-0">
                    Pembatalan dan perubahan jadwal tidak tersedia karena waktu kurang dari {{ config('salon.batas_ubah_jam') }} jam sebelum jadwal perawatan.
                </p>
            @elseif ($reservasi->status_reservasi == 'selesai')
                <p class="small text-muted mt-3 mb-0">Reservasi yang sudah selesai tidak dapat dibatalkan.</p>
            @elseif ($reservasi->status_reservasi == 'dibatalkan')
                <p class="small text-muted mt-3 mb-0">Reservasi ini sudah dibatalkan.</p>
            @endif
        </div>
    </div>
</div>

@if ($reservasi->bolehDiubahPelanggan())
    <div class="modal fade" id="modalBatalReservasi" tabindex="-1" aria-labelledby="modalBatalReservasiLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('pelanggan.reservasi.batal', $reservasi) }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalBatalReservasiLabel">Batalkan reservasi?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small mb-2">
                            Anda akan membatalkan reservasi <strong>{{ $reservasi->kode_reservasi }}</strong>
                            ({{ $reservasi->layanan->nama_layanan }} pada {{ $reservasi->tanggal_reservasi->translatedFormat('d M Y') }} pukul {{ substr($reservasi->jam_reservasi, 0, 5) }}).
                        </p>
                        @if ($pembayaran && in_array($pembayaran->status_pembayaran, ['dp', 'lunas', 'menunggu_konfirmasi']))
                            <div class="alert alert-warning small py-2">
                                Pembayaran Anda berstatus <strong>{{ str_replace('_', ' ', $pembayaran->status_pembayaran) }}</strong>.
                                Pengembalian dana akan diproses secara manual oleh admin.
                            </div>
                        @endif
                        <div>
                            <label for="alasanBatal" class="form-label small fw-semibold">Alasan pembatalan (opsional)</label>
                            <textarea id="alasanBatal" name="alasan" rows="3" maxlength="300" class="form-control"
                                      placeholder="Contoh: ada keperluan mendadak">{{ old('alasan') }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-noona" data-bs-dismiss="modal">Kembali</button>
                        <button type="submit" class="btn btn-danger">Ya, Batalkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@endsection
