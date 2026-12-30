@extends('layouts.pelanggan.app')

@section('title', 'Ubah Jadwal | Noona Salon')

@section('content')
<div class="container py-5">

    <a href="{{ route('pelanggan.reservasi.show', $reservasi) }}" class="small">&larr; Kembali ke detail reservasi</a>
    <h1 class="bagian-judul mt-2">Ubah jadwal reservasi.</h1>
    <p class="bagian-sub mb-4">{{ $reservasi->kode_reservasi }} &middot; Layanan, harga, dan status pembayaran tidak berubah.</p>

    @if (session('error'))
        <x-alert type="danger">{{ session('error') }}</x-alert>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="kartu-putih">
                <h3>Pilih Tanggal &amp; Jam Baru</h3>

                @include('pelanggan.reservasi._kalender', [
                    'routeKalender' => 'pelanggan.reservasi.ubah',
                    'paramKalender' => [$reservasi],
                ])

                <hr>

                @if ($tanggal)
                    <p class="fw-semibold small mb-1">{{ \Carbon\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>

                    <form method="POST" action="{{ route('pelanggan.reservasi.ubah.simpan', $reservasi) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="tanggal" value="{{ $tanggal }}">

                        @include('pelanggan.reservasi._slot', ['jamTerpilih' => old('jam', $jamDefault)])

                        <div class="mb-3">
                            <label for="catatan" class="form-label small fw-semibold">Catatan untuk terapis (opsional)</label>
                            <textarea id="catatan" name="catatan" rows="3" maxlength="500" class="form-control"
                                      placeholder="Contoh: kulit saya sensitif, mohon gunakan produk lembut">{{ old('catatan', $reservasi->catatan) }}</textarea>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('pelanggan.reservasi.show', $reservasi) }}" class="btn btn-outline-noona">Kembali</a>
                            <button type="submit" class="btn btn-noona">Simpan Jadwal Baru</button>
                        </div>
                    </form>
                @else
                    <p class="text-muted small mb-0">Pilih tanggal pada kalender untuk melihat jam yang tersedia.</p>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            <div class="kartu-putih ringkasan">
                <h3>Reservasi saat ini</h3>
                <img src="{{ $reservasi->layanan->foto_url }}" alt="{{ $reservasi->layanan->nama_layanan }}">
                <h4 class="h5">{{ $reservasi->layanan->nama_layanan }}</h4>
                <div class="baris"><span>Kode</span><span>{{ $reservasi->kode_reservasi }}</span></div>
                <div class="baris"><span>Tanggal</span><span>{{ $reservasi->tanggal_reservasi->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span></div>
                <div class="baris"><span>Jam</span><span>{{ substr($reservasi->jam_reservasi, 0, 5) }} - {{ \Carbon\Carbon::parse($reservasi->jam_reservasi)->addMinutes($reservasi->layanan->durasi)->format('H:i') }}</span></div>
                <div class="baris"><span>Status</span><span><x-status-badge :status="$reservasi->status_reservasi" /></span></div>
                @if ($reservasi->pembayaran)
                    <div class="baris"><span>Pembayaran</span><span><x-status-badge :status="$reservasi->pembayaran->status_pembayaran" /></span></div>
                    <div class="baris total"><span>Total layanan</span><span>Rp{{ number_format($reservasi->pembayaran->total_bayar, 0, ',', '.') }}</span></div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
