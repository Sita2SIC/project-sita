<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $reservasi->kode_reservasi }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1F3D31; margin: 0; padding: 12px; }
        .header { border-bottom: 2px solid #1F3D31; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { font-size: 17px; margin: 0 0 2px; }
        .sub { color: #6f7d75; font-size: 10px; }
        .status-box { display: inline-block; padding: 3px 9px; font-size: 10px; font-weight: bold; border-radius: 3px; margin-top: 6px; }
        .status-lunas { background: #E3EDE2; color: #1F3D31; }
        .status-dp { background: #fdf0d5; color: #8a5a00; }
        .judul-seksi { font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #6f7d75; margin: 14px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 4px 0; vertical-align: top; }
        .label { color: #5f6d66; width: 42%; }
        .kanan { text-align: right; }
        .garis td { border-top: 1px solid #d9d2c5; padding-top: 7px; }
        .total td { background: #1F3D31; color: #fff; font-weight: bold; padding: 7px 8px; }
        .catatan { margin-top: 16px; padding: 8px 10px; background: #f6f4ef; border-left: 3px solid #1F3D31; font-size: 9.5px; color: #43524b; }
        .footer { margin-top: 18px; text-align: center; font-size: 9px; color: #6f7d75; border-top: 1px dashed #ccc; padding-top: 8px; }
    </style>
</head>
<body>
    @php
        $lunas = ($pembayaran->status_pembayaran == 'lunas');
        $sisa = $lunas ? 0 : $pembayaran->sisa_bayar;
    @endphp

    <div class="header">
        <h1>Noona Salon by Cortis</h1>
        <div class="sub">Bukti Pembayaran &middot; {{ $reservasi->kode_reservasi }}</div>
        <div class="status-box {{ $lunas ? 'status-lunas' : 'status-dp' }}">
            {{ $lunas ? 'LUNAS' : 'DP (BELUM LUNAS)' }}
        </div>
    </div>

    <div class="judul-seksi">Informasi Reservasi</div>
    <table>
        <tr><td class="label">Pelanggan</td><td class="kanan">{{ $reservasi->user->nama_lengkap }}</td></tr>
        <tr><td class="label">Layanan</td><td class="kanan">{{ $reservasi->layanan->nama_layanan }} ({{ $reservasi->layanan->durasi }} menit)</td></tr>
        <tr><td class="label">Stylist</td><td class="kanan">{{ $reservasi->stylist->nama_stylist ?? '-' }}</td></tr>
        <tr><td class="label">Tanggal</td><td class="kanan">{{ $reservasi->tanggal_reservasi->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</td></tr>
        <tr><td class="label">Jam</td><td class="kanan">{{ substr($reservasi->jam_reservasi, 0, 5) }} - {{ \Carbon\Carbon::parse($reservasi->jam_reservasi)->addMinutes($reservasi->layanan->durasi)->format('H:i') }} WIB</td></tr>
        <tr><td class="label">Status reservasi</td><td class="kanan">{{ ucfirst($reservasi->status_reservasi) }}</td></tr>
    </table>

    <div class="judul-seksi">Rincian Pembayaran</div>
    <table>
        <tr><td class="label">Metode pembayaran awal</td><td class="kanan">{{ $pembayaran->metode_pembayaran ? ucfirst($pembayaran->metode_pembayaran) : '-' }}</td></tr>
        <tr><td class="label">Total layanan</td><td class="kanan">Rp{{ number_format($pembayaran->total_bayar, 0, ',', '.') }}</td></tr>
        <tr><td class="label">Nominal DP ({{ config('salon.persen_dp') }}%)</td><td class="kanan">Rp{{ number_format($pembayaran->nominal_dp, 0, ',', '.') }}</td></tr>
        <tr class="garis"><td class="label"><strong>Sudah dibayar</strong></td><td class="kanan"><strong>Rp{{ number_format($pembayaran->diterima, 0, ',', '.') }}</strong></td></tr>
        <tr><td class="label">Tanggal pembayaran terakhir</td><td class="kanan">{{ $pembayaran->tanggal_pembayaran ? $pembayaran->tanggal_pembayaran->translatedFormat('d F Y H:i') : '-' }}</td></tr>
        <tr class="total">
            <td>Sisa pembayaran</td>
            <td class="kanan">Rp{{ number_format($sisa, 0, ',', '.') }}</td>
        </tr>
    </table>

    <div class="catatan">
        @if ($lunas)
            Terima kasih, seluruh pembayaran untuk reservasi ini telah diterima secara lunas.
        @else
            DP telah diterima. Mohon lunasi sisa pembayaran sebesar <strong>Rp{{ number_format($sisa, 0, ',', '.') }}</strong> saat berada di kasir salon.
        @endif
    </div>

    <div class="footer">
        Simpan struk ini sebagai bukti pembayaran yang sah.<br>
        Dicetak pada {{ now()->translatedFormat('d F Y H:i') }}
    </div>
</body>
</html>
