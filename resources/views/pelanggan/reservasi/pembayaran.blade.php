@extends('layouts.pelanggan.app')

@section('title', 'Pembayaran | Noona Salon')

@section('content')
<div class="container py-5">

    <h1 class="bagian-judul">Selesaikan pembayaran.</h1>
    <p class="bagian-sub mb-0">Pilih jumlah pembayaran dan metode yang Anda inginkan.</p>

    <x-stepper :aktif="4" />

    @if (session('success'))
        <x-alert type="success">{{ session('success') }}</x-alert>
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

    {{-- enctype multipart wajib karena ada unggah bukti pembayaran --}}
    <form action="{{ route('pelanggan.reservasi.bayar', $reservasi) }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row g-3">
            <div class="col-lg-7">

                <div class="kartu-putih mb-3">
                    <h3>Jumlah pembayaran</h3>

                    <label class="opsi-bayar">
                        <input type="radio" name="jenis_pembayaran" value="dp" onchange="perbarui()" {{ old('jenis_pembayaran', 'dp') == 'dp' ? 'checked' : '' }}>
                        <strong>DP ({{ config('salon.persen_dp') }}%)</strong>
                        <span class="float-end fw-semibold">Rp{{ number_format($pembayaran->nominal_dp, 0, ',', '.') }}</span>
                        <small>Bayar sekarang untuk mengunci jadwal, sisanya dibayar saat perawatan.</small>
                    </label>

                    <label class="opsi-bayar">
                        <input type="radio" name="jenis_pembayaran" value="lunas" onchange="perbarui()" {{ old('jenis_pembayaran') == 'lunas' ? 'checked' : '' }}>
                        <strong>Lunas</strong>
                        <span class="float-end fw-semibold">Rp{{ number_format($pembayaran->total_bayar, 0, ',', '.') }}</span>
                        <small>Bayar penuh sekarang, tidak ada tagihan saat perawatan.</small>
                    </label>
                </div>

                <div class="kartu-putih">
                    <h3>Metode pembayaran</h3>

                    <label class="opsi-bayar">
                        <input type="radio" name="metode_pembayaran" value="transfer" {{ old('metode_pembayaran', 'transfer') == 'transfer' ? 'checked' : '' }}>
                        <strong>Transfer bank</strong>
                        <small>BCA, BRI, Mandiri</small>
                        <div class="kotak-rekening">
                            {{ config('salon.rekening.bank') }} &middot; a.n. {{ config('salon.rekening.atas_nama') }}<br>
                            <strong>{{ config('salon.rekening.nomor') }}</strong>
                        </div>
                    </label>

                    <label class="opsi-bayar">
                        <input type="radio" name="metode_pembayaran" value="ewallet" {{ old('metode_pembayaran') == 'ewallet' ? 'checked' : '' }}>
                        <strong>E-wallet</strong>
                        <small>{{ config('salon.ewallet.aplikasi') }}</small>
                        <div class="kotak-rekening">
                            Kirim ke nomor <strong>{{ config('salon.ewallet.nomor') }}</strong><br>
                            a.n. {{ config('salon.ewallet.atas_nama') }}
                        </div>
                    </label>

                    <label class="opsi-bayar mb-0">
                        <input type="radio" name="metode_pembayaran" value="qris" {{ old('metode_pembayaran') == 'qris' ? 'checked' : '' }}>
                        <strong>QRIS</strong>
                        <small>Scan dengan aplikasi pembayaran apa pun</small>
                        <div class="kotak-rekening text-center">
                            @if (file_exists(public_path(config('salon.qris_gambar'))))
                                <img src="{{ asset(config('salon.qris_gambar')) }}" alt="QRIS Noona Salon" style="max-height: 420px; max-width: 100%;">
                            @else
                                <span class="text-muted">Gambar QRIS belum tersedia.</span>
                            @endif
                        </div>
                    </label>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="kartu-putih mb-3">
                    <h3>Unggah bukti bayar</h3>
                    <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" class="form-control" required>
                    <div class="form-text">JPG, PNG, atau PDF, maksimal 2 MB.</div>
                </div>

                <div class="kartu-putih ringkasan">
                    <h3>Ringkasan reservasi</h3>
                    <img src="{{ $reservasi->layanan->foto_url }}" alt="{{ $reservasi->layanan->nama_layanan }}">
                    <h4 class="h5">{{ $reservasi->layanan->nama_layanan }}</h4>
                    <div class="baris"><span>Kode</span><span>{{ $reservasi->kode_reservasi }}</span></div>
                    <div class="baris"><span>Tanggal</span><span>{{ $reservasi->tanggal_reservasi->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span></div>
                    <div class="baris"><span>Jam</span><span>{{ substr($reservasi->jam_reservasi, 0, 5) }} - {{ \Carbon\Carbon::parse($reservasi->jam_reservasi)->addMinutes($reservasi->layanan->durasi)->format('H:i') }}</span></div>
                    <div class="baris total"><span>Total layanan</span><span>Rp{{ number_format($pembayaran->total_bayar, 0, ',', '.') }}</span></div>

                    <button type="submit" class="btn btn-noona w-100 mt-3">Bayar <span id="jumlahBayar">Rp{{ number_format($pembayaran->nominal_dp, 0, ',', '.') }}</span></button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    // Mengubah angka pada tombol sesuai pilihan DP atau lunas
    var dp = {{ $pembayaran->nominal_dp }};
    var total = {{ $pembayaran->total_bayar }};

    function perbarui() {
        var jenis = document.querySelector('input[name=jenis_pembayaran]:checked').value;
        var jumlah = (jenis == 'lunas') ? total : dp;
        document.getElementById('jumlahBayar').textContent = 'Rp' + jumlah.toLocaleString('id-ID');
    }

    perbarui();
</script>
@endsection
