{{--
    PARTIAL VIEW: ringkasan reservasi di sisi kanan (langkah 2 dan 3)
    Variabel: $layanan, $tanggal (boleh kosong), $jam (boleh kosong)
--}}
<div class="kartu-putih ringkasan">
    <h3>Ringkasan reservasi</h3>
    <img src="{{ $layanan->foto_url }}" alt="{{ $layanan->nama_layanan }}">
    <h4 class="h5">{{ $layanan->nama_layanan }}</h4>

    @if (! empty($tanggal))
        <div class="baris"><span>Tanggal</span><span>{{ \Carbon\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</span></div>
    @endif
    @if (! empty($jam))
        <div class="baris"><span>Jam</span><span>{{ $jam }} - {{ \Carbon\Carbon::parse($jam)->addMinutes($layanan->durasi)->format('H:i') }}</span></div>
    @endif
    <div class="baris"><span>Durasi</span><span>{{ $layanan->durasi }} menit</span></div>
    <div class="baris"><span>Harga layanan</span><span>Rp{{ number_format($layanan->harga, 0, ',', '.') }}</span></div>
    <div class="baris"><span>Biaya admin</span><span>Rp0</span></div>
    <div class="baris total"><span>Total pembayaran</span><span>Rp{{ number_format($layanan->harga, 0, ',', '.') }}</span></div>
    <p class="small text-muted mt-2 mb-0">DP {{ config('salon.persen_dp') }}% = Rp{{ number_format($layanan->harga * config('salon.persen_dp') / 100, 0, ',', '.') }} untuk mengunci jadwal.</p>
</div>
