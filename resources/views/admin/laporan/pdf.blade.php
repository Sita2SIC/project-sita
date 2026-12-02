<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Noona Salon {{ $namaBulan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1F3D31; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .sub { color: #6f7d75; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #E3EDE2; text-align: left; padding: 6px; font-size: 10px; }
        td { padding: 6px; border-bottom: 1px solid #e6e0d4; }
        .kanan { text-align: right; }
        .total td { background: #1F3D31; color: #fff; font-weight: bold; }
        .ringkasan td { border: 0; padding: 3px 0; }
        .catatan { margin-top: 18px; color: #6f7d75; font-size: 9px; }
    </style>
</head>
<body>
    <h1>Laporan Noona Salon by Cortis</h1>
    <div class="sub">Periode {{ $namaBulan }}</div>

    <table class="ringkasan">
        <tr><td width="35%">Total reservasi</td><td>{{ $totalReservasi }} ({{ $totalSelesai }} selesai, {{ $totalBatal }} dibatalkan)</td></tr>
        <tr><td>Pendapatan dari DP</td><td>Rp{{ number_format($totalDp, 0, ',', '.') }} ({{ $persenDp }}%)</td></tr>
        <tr><td>Pendapatan dari pelunasan</td><td>Rp{{ number_format($totalLunas, 0, ',', '.') }} ({{ $persenLunas }}%)</td></tr>
        <tr><td><strong>Total pendapatan</strong></td><td><strong>Rp{{ number_format($totalPendapatan, 0, ',', '.') }}</strong></td></tr>
    </table>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="kanan">Reservasi</th>
                <th class="kanan">Selesai</th>
                <th class="kanan">DP diterima</th>
                <th class="kanan">Lunas diterima</th>
                <th class="kanan">Pendapatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rincian as $baris)
                <tr>
                    <td>{{ $baris['tanggal']->translatedFormat('d M Y') }}</td>
                    <td class="kanan">{{ $baris['reservasi'] }}</td>
                    <td class="kanan">{{ $baris['selesai'] }}</td>
                    <td class="kanan">Rp{{ number_format($baris['dp'], 0, ',', '.') }}</td>
                    <td class="kanan">Rp{{ number_format($baris['lunas'], 0, ',', '.') }}</td>
                    <td class="kanan">Rp{{ number_format($baris['total'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Belum ada data pada bulan ini.</td></tr>
            @endforelse

            @if (count($rincian) > 0)
                <tr class="total">
                    <td colspan="3">Total pendapatan</td>
                    <td class="kanan">Rp{{ number_format($totalDp, 0, ',', '.') }}</td>
                    <td class="kanan">Rp{{ number_format($totalLunas, 0, ',', '.') }}</td>
                    <td class="kanan">Rp{{ number_format($totalPendapatan, 0, ',', '.') }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="catatan">Dicetak pada {{ now()->translatedFormat('d F Y H:i') }}</div>
</body>
</html>
