<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    // Halaman laporan bulanan
    public function index(Request $request)
    {
        return view('admin.laporan.index', $this->hitung($request));
    }

    // Unduh laporan bulan yang sama dalam bentuk PDF
    public function pdf(Request $request)
    {
        $data = $this->hitung($request);

        $nama = 'laporan-noona-' . $data['tahun'] . '-' . str_pad($data['bulan'], 2, '0', STR_PAD_LEFT) . '.pdf';

        return Pdf::loadView('admin.laporan.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->download($nama);
    }

    // Menghitung seluruh angka laporan untuk bulan dan tahun yang dipilih
    private function hitung(Request $request): array
    {
        $bulan = (int) $request->input('bulan', now()->month);
        $tahun = (int) $request->input('tahun', now()->year);

        if ($bulan < 1 || $bulan > 12) {
            $bulan = now()->month;
        }

        if ($tahun < 2020 || $tahun > now()->year + 1) {
            $tahun = now()->year;
        }

        $awal  = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        // Jumlah reservasi dan reservasi selesai per tanggal
        $perHari = Reservasi::whereBetween('tanggal_reservasi', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw("tanggal_reservasi, count(*) as total, sum(case when status_reservasi = 'selesai' then 1 else 0 end) as selesai")
            ->groupBy('tanggal_reservasi')
            ->get()
            ->keyBy(fn ($r) => $r->tanggal_reservasi->toDateString());

        // Pembayaran yang sudah diterima (DP atau lunas), dikelompokkan per tanggal pembayaran
        $pembayaran = Pembayaran::whereIn('status_pembayaran', ['dp', 'lunas'])
            ->whereBetween('tanggal_pembayaran', [$awal->copy()->startOfDay(), $akhir->copy()->endOfDay()])
            ->get()
            ->groupBy(fn ($p) => $p->tanggal_pembayaran->toDateString());

        $rincian = [];
        $mingguan = array_fill(0, 7, 0);   // total pendapatan per hari dalam minggu (Senin sampai Minggu)
        $totalDp = 0;
        $totalLunas = 0;

        $tanggalAda = $perHari->keys()->merge($pembayaran->keys())->unique()->sort()->values();

        foreach ($tanggalAda as $tanggal) {
            $baris = $perHari->get($tanggal);
            $bayar = $pembayaran->get($tanggal, collect());

            $dp    = (int) $bayar->where('status_pembayaran', 'dp')->sum('nominal_dp');
            $lunas = (int) $bayar->where('status_pembayaran', 'lunas')->sum('total_bayar');
            $hari  = Carbon::parse($tanggal);

            $rincian[] = [
                'tanggal'   => $hari,
                'reservasi' => (int) ($baris->total ?? 0),
                'selesai'   => (int) ($baris->selesai ?? 0),
                'dp'        => $dp,
                'lunas'     => $lunas,
                'total'     => $dp + $lunas,
            ];

            $mingguan[$hari->dayOfWeekIso - 1] += $dp + $lunas;
            $totalDp += $dp;
            $totalLunas += $lunas;
        }

        $totalReservasi = Reservasi::whereBetween('tanggal_reservasi', [$awal->toDateString(), $akhir->toDateString()])->count();
        $totalSelesai   = Reservasi::whereBetween('tanggal_reservasi', [$awal->toDateString(), $akhir->toDateString()])->where('status_reservasi', 'selesai')->count();
        $totalBatal     = Reservasi::whereBetween('tanggal_reservasi', [$awal->toDateString(), $akhir->toDateString()])->where('status_reservasi', 'dibatalkan')->count();

        // Grafik per hari dalam minggu. Skala dibulatkan ke atas per Rp500.000, tinggi maksimal 180px.
        $maks  = max($mingguan);
        $skala = max(500000, (int) (ceil($maks / 500000) * 500000));
        $grafik = [];

        foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $i => $label) {
            $grafik[] = [
                'label'     => $label,
                'nilai'     => $mingguan[$i],
                'tinggi'    => max(4, round($mingguan[$i] / $skala * 180)),
                'tertinggi' => ($maks > 0 && $mingguan[$i] == $maks),
            ];
        }

        // Perbandingan pendapatan DP dan lunas
        $totalPendapatan = $totalDp + $totalLunas;
        $persenDp    = $totalPendapatan > 0 ? round($totalDp / $totalPendapatan * 100, 1) : 0;
        $persenLunas = $totalPendapatan > 0 ? round(100 - $persenDp, 1) : 0;

        return [
            'bulan'           => $bulan,
            'tahun'           => $tahun,
            'namaBulan'       => $awal->copy()->locale('id')->isoFormat('MMMM YYYY'),
            'daftarTahun'     => range(now()->year - 2, now()->year + 1),
            'totalReservasi'  => $totalReservasi,
            'totalSelesai'    => $totalSelesai,
            'totalBatal'      => $totalBatal,
            'rincian'         => $rincian,
            'totalDp'         => $totalDp,
            'totalLunas'      => $totalLunas,
            'totalPendapatan' => $totalPendapatan,
            'grafik'          => $grafik,
            'skala'           => $skala,
            'persenDp'        => $persenDp,
            'persenLunas'     => $persenLunas,
        ];
    }
}
