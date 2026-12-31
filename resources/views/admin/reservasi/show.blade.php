@extends('layouts.admin.app')

@section('title', 'Detail Reservasi | Noona Salon')

@section('content')
<div class="py-4">

    <a href="{{ route('admin.reservasi.index') }}" class="small">&larr; Kembali ke daftar reservasi</a>
    <h1 class="judul-halaman mt-2">{{ $reservasi->kode_reservasi }}</h1>

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
    @endif
    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif

    @php $pembayaran = $reservasi->pembayaran; @endphp

    <div class="row g-3 mt-1">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="judul-kartu mb-0">Informasi reservasi</h2>
                        <x-status-badge :status="$reservasi->status_reservasi" />
                    </div>
                    <div class="baris-info"><span>Pelanggan</span><span>{{ $reservasi->user->nama_lengkap }}</span></div>
                    <div class="baris-info"><span>Email</span><span>{{ $reservasi->user->email }}</span></div>
                    <div class="baris-info"><span>No. HP</span><span>{{ $reservasi->user->no_hp }}</span></div>
                    <div class="baris-info"><span>Layanan</span><span>{{ $reservasi->layanan->nama_layanan }} ({{ $reservasi->layanan->durasi }} menit)</span></div>
                    <div class="baris-info"><span>Stylist</span><span>{{ $reservasi->stylist->nama_stylist ?? '-' }}</span></div>
                    <div class="baris-info"><span>Jadwal</span><span>{{ $reservasi->tanggal_reservasi->locale('id')->isoFormat('dddd, D MMMM YYYY') }}, {{ substr($reservasi->jam_reservasi, 0, 5) }}</span></div>
                    <div class="baris-info"><span>Catatan pelanggan</span><span>{{ $reservasi->catatan ?? '-' }}</span></div>
                </div>
            </div>

            @if ($reservasi->ulasan)
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="judul-kartu">Ulasan pelanggan</h2>
                        <x-bintang :rating="$reservasi->ulasan->rating" />
                        <p class="small mt-2 mb-0">{{ $reservasi->ulasan->komentar }}</p>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="judul-kartu">Pembayaran</h2>

                    @if ($pembayaran)
                        <div class="baris-info"><span>Status</span><span><x-status-badge :status="$pembayaran->status_pembayaran" /></span></div>
                        <div class="baris-info"><span>Jenis dipilih</span><span>{{ strtoupper($pembayaran->jenis_pembayaran) }}</span></div>
                        <div class="baris-info"><span>Metode</span><span>{{ $pembayaran->metode_pembayaran ? ucfirst($pembayaran->metode_pembayaran) : '-' }}</span></div>
                        <div class="baris-info"><span>Total layanan</span><span>Rp{{ number_format($pembayaran->total_bayar, 0, ',', '.') }}</span></div>
                        <div class="baris-info"><span>DP ({{ config('salon.persen_dp') }}%)</span><span>Rp{{ number_format($pembayaran->nominal_dp, 0, ',', '.') }}</span></div>
                        <div class="baris-info"><span>Sisa dibayar di salon</span><span>Rp{{ number_format($pembayaran->status_pembayaran == 'lunas' ? 0 : $pembayaran->sisa_bayar, 0, ',', '.') }}</span></div>

                        {{-- Bukti pembayaran: gambar ditampilkan langsung, PDF berupa link --}}
                        @if ($pembayaran->bukti_pembayaran)
                            <div class="mt-3">
                                <div class="small text-muted mb-1">Bukti pembayaran</div>
                                @if (str_ends_with(strtolower($pembayaran->bukti_pembayaran), '.pdf'))
                                    <a href="{{ asset('storage/' . $pembayaran->bukti_pembayaran) }}" target="_blank">Buka berkas PDF</a>
                                @else
                                    <a href="{{ asset('storage/' . $pembayaran->bukti_pembayaran) }}" target="_blank">
                                        <img src="{{ asset('storage/' . $pembayaran->bukti_pembayaran) }}" alt="Bukti pembayaran" class="bukti-bayar">
                                    </a>
                                @endif
                            </div>
                        @endif
                    @endif

                    {{-- Tombol aksi menyesuaikan status --}}
                    @if ($reservasi->status_reservasi == 'dibatalkan' && $pembayaran && in_array($pembayaran->status_pembayaran, ['menunggu_konfirmasi', 'dp', 'lunas']))
                        <div class="alert alert-warning small mt-3 mb-0">
                            Reservasi ini sudah dibatalkan. Pembayaran tidak dapat dikonfirmasi; silakan proses pengembalian dana secara manual bila dana sudah diterima.
                        </div>
                    @endif

                    <div class="tombol-aksi d-flex flex-wrap gap-2 mt-4">
                        @if ($pembayaran && $pembayaran->status_pembayaran == 'menunggu_konfirmasi' && $reservasi->status_reservasi != 'dibatalkan')
                            <form action="{{ route('admin.reservasi.konfirmasi-pembayaran', $reservasi) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">Konfirmasi Pembayaran</button>
                            </form>
                            <form action="{{ route('admin.reservasi.tolak-pembayaran', $reservasi) }}" method="POST" onsubmit="return confirm('Tolak bukti pembayaran ini?')">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">Tolak Bukti</button>
                            </form>
                        @endif

                        @if ($pembayaran && $pembayaran->status_pembayaran == 'dp')
                            <form action="{{ route('admin.reservasi.pelunasan', $reservasi) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">Catat Pelunasan</button>
                            </form>
                        @endif

                        @if ($pembayaran && in_array($pembayaran->status_pembayaran, ['dp', 'lunas']) && $reservasi->status_reservasi != 'dibatalkan')
                            <a href="{{ route('admin.reservasi.struk', $reservasi) }}" class="btn btn-outline-primary btn-sm">Cetak Struk PDF</a>
                        @endif

                        @if ($reservasi->status_reservasi == 'dikonfirmasi')
                            <form action="{{ route('admin.reservasi.selesai', $reservasi) }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Tandai Selesai</button>
                            </form>
                        @endif

                        @if (in_array($reservasi->status_reservasi, ['menunggu', 'dikonfirmasi']))
                            <form action="{{ route('admin.reservasi.batal', $reservasi) }}" method="POST" onsubmit="return confirm('Batalkan reservasi ini?')">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan Reservasi</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
