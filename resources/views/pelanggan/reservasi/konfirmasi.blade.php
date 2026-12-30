@extends('layouts.pelanggan.app')

@section('title', 'Konfirmasi Reservasi | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Pastikan semuanya sesuai.</h1>
    <p class="bagian-sub mb-0">Periksa kembali detail pesanan Anda sebelum melanjutkan pembayaran.</p>

    <x-stepper :aktif="3" />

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
            <form action="{{ route('pelanggan.reservasi.store') }}" method="POST">
                @csrf
                <input type="hidden" name="id_layanan" value="{{ $layanan->id_layanan }}">
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <input type="hidden" name="jam" value="{{ $jam }}">

                <div class="kartu-putih mb-3">
                    <h3>Data pelanggan</h3>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama lengkap</label>
                        <input type="text" class="form-control" value="{{ Auth::user()->nama_lengkap }}" readonly>
                    </div>
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label small fw-semibold">Email</label>
                            <input type="text" class="form-control" value="{{ Auth::user()->email }}" readonly>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label small fw-semibold">No. HP</label>
                            <input type="text" class="form-control" value="{{ Auth::user()->no_hp }}" readonly>
                        </div>
                    </div>
                    <div>
                        <label for="catatan" class="form-label small fw-semibold">Catatan untuk terapis (opsional)</label>
                        <textarea id="catatan" name="catatan" rows="3" class="form-control" maxlength="500"
                                  placeholder="Contoh: kulit saya sensitif, mohon gunakan produk lembut">{{ old('catatan') }}</textarea>
                    </div>
                </div>

                <div class="kotak-catatan mb-3">
                    <strong>Kebijakan reservasi</strong>
                    <ul class="mb-2 mt-2">
                        <li>Hadir 10 menit sebelum jadwal perawatan.</li>
                        <li>Perubahan jadwal dan pembatalan dapat dilakukan paling lambat {{ config('salon.batas_ubah_jam') }} jam sebelumnya.</li>
                        <li>DP sebesar {{ config('salon.persen_dp') }}% diperlukan untuk mengamankan jadwal.</li>
                    </ul>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="setuju" id="setuju" required>
                        <label class="form-check-label" for="setuju">Saya telah membaca dan menyetujui kebijakan reservasi.</label>
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('pelanggan.reservasi.jadwal', [$layanan, 'tanggal' => $tanggal]) }}" class="btn btn-outline-noona">Kembali</a>
                    <button type="submit" class="btn btn-noona">Lanjut ke Pembayaran</button>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            @include('pelanggan.reservasi._ringkasan')
        </div>
    </div>
</div>
@endsection
