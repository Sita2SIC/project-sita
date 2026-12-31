<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\JadwalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReservasiPelangganController extends Controller
{
    // LANGKAH 1: pelanggan memilih layanan
    public function layanan()
    {
        $data = Layanan::aktif()->orderBy('id_layanan')->get();

        return view('pelanggan.reservasi.layanan', compact('data'));
    }

    // LANGKAH 2: pelanggan memilih tanggal (kalender) dan jam
    public function jadwal(Request $request, Layanan $layanan)
    {
        abort_if($layanan->status != 'aktif', 404);

        $tanggal = $request->query('tanggal');
        if (! JadwalService::tanggalBolehDipilih($tanggal)) {
            $tanggal = null;
        }

        // Bulan yang ditampilkan di kalender (format 2026-11)
        $bulan = $request->query('bulan', $tanggal ? substr($tanggal, 0, 7) : now()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $awalBulan = Carbon::parse($bulan . '-01');

        return view('pelanggan.reservasi.jadwal', [
            'layanan'    => $layanan,
            'tanggal'    => $tanggal,
            'bulan'      => $bulan,
            'namaBulan'  => $awalBulan->locale('id')->isoFormat('MMMM YYYY'),
            'bulanLalu'  => $awalBulan->copy()->subMonth()->format('Y-m'),
            'bulanDepan' => $awalBulan->copy()->addMonth()->format('Y-m'),
            'kalender'   => JadwalService::kalender($bulan, $tanggal),
            'slot'       => $tanggal ? JadwalService::daftarSlot($tanggal) : [],
        ]);
    }

    // LANGKAH 3: halaman konfirmasi (data pelanggan, catatan, kebijakan)
    public function konfirmasi(Request $request, Layanan $layanan)
    {
        abort_if($layanan->status != 'aktif', 404);

        $tanggal = $request->query('tanggal');
        $jam = $request->query('jam');

        if (! JadwalService::tanggalBolehDipilih($tanggal) || ! $jam) {
            return redirect()->route('pelanggan.reservasi.jadwal', $layanan)
                ->with('error', 'Silakan pilih tanggal dan jam terlebih dahulu.');
        }

        // Jadwal bisa saja diambil orang lain sejak halaman sebelumnya dibuka
        if (! JadwalService::slotTersedia($tanggal, $jam)) {
            return redirect()->route('pelanggan.reservasi.jadwal', [$layanan, 'tanggal' => $tanggal])
                ->with('error', 'Jadwal ' . $jam . ' sudah terisi. Silakan pilih jam lain.');
        }

        return view('pelanggan.reservasi.konfirmasi', compact('layanan', 'tanggal', 'jam'));
    }

    // Menyimpan reservasi. Proses simpan dibungkus DB::transaction supaya semua data
    // (reservasi + pembayaran) tersimpan bersamaan atau dibatalkan semuanya.
    public function store(Request $request)
    {
        $request->validate([
            'id_layanan' => 'required|exists:layanan,id_layanan',
            'tanggal'    => 'required|date_format:Y-m-d',
            'jam'        => 'required|date_format:H:i',
            'catatan'    => 'nullable|string|max:500',
            'setuju'     => 'accepted',
        ], [
            'setuju.accepted' => 'Anda harus menyetujui kebijakan reservasi.',
            'catatan.max'     => 'Catatan maksimal 500 karakter.',
        ]);

        $layanan = Layanan::aktif()->findOrFail($request->id_layanan);

        // Pemeriksaan awal (tanpa kunci), supaya pesan error cepat muncul
        if (! JadwalService::tanggalBolehDipilih($request->tanggal) || ! JadwalService::slotTersedia($request->tanggal, $request->jam)) {
            return redirect()->route('pelanggan.reservasi.jadwal', [$layanan, 'tanggal' => $request->tanggal])
                ->with('error', 'Jadwal yang Anda pilih sudah terisi. Silakan pilih jam lain.');
        }

        $user = Auth::user();

        $reservasi = DB::transaction(function () use ($request, $layanan, $user) {
            // Pilih stylist otomatis (atau cek kapasitas 1 jika belum ada data stylist)
            $idStylist = null;
            if (JadwalService::adaStylist()) {
                $idStylist = JadwalService::pilihStylist($request->tanggal, $request->jam);
                if (! $idStylist) {
                    return null;
                }
            } elseif (! JadwalService::kunciDanCek($request->tanggal, $request->jam)) {
                return null;
            }

            $reservasi = Reservasi::create([
                'id_user'           => $user->id_user,
                'id_layanan'        => $layanan->id_layanan,
                'id_stylist'        => $idStylist,
                'kode_reservasi'    => JadwalService::buatKode(),
                'tanggal_reservasi' => $request->tanggal,
                'jam_reservasi'     => $request->jam,
                'catatan'           => $request->catatan,
                'status_reservasi'  => 'menunggu',
            ]);

            Pembayaran::buat($reservasi->id_reservasi, $layanan->harga, 'belum_bayar');

            return $reservasi;
        });

        // Kalau null berarti jadwal baru saja diambil orang lain
        if (! $reservasi) {
            return redirect()->route('pelanggan.reservasi.jadwal', [$layanan, 'tanggal' => $request->tanggal])
                ->with('error', 'Maaf, jadwal tersebut baru saja dipesan orang lain. Silakan pilih jam lain.');
        }

        // Notifikasi untuk pelanggan dan admin
        Notifikasi::kirim($user->id_user, 'Reservasi dibuat', 'Selesaikan pembayaran untuk mengunci jadwal ' . $layanan->nama_layanan . '.', $reservasi->id_reservasi);
        Notifikasi::kirimKeAdmin('Reservasi baru', $user->nama_lengkap . ' memesan ' . $layanan->nama_layanan . ' pada ' . $reservasi->tanggal_reservasi->format('d/m/Y') . ' pukul ' . $request->jam . '.', $reservasi->id_reservasi);

        return redirect()->route('pelanggan.reservasi.pembayaran', $reservasi)
            ->with('success', 'Reservasi dibuat. Selesaikan pembayaran untuk mengunci jadwal Anda.');
    }

    // Riwayat reservasi milik pelanggan (pencarian, filter, pagination)
    public function index(Request $request)
    {
        $query = Reservasi::with(['layanan', 'pembayaran', 'ulasan'])
            ->where('id_user', Auth::id());

        if ($request->filled('status')) {
            $query->where('status_reservasi', $request->status);
        }

        if ($request->filled('search')) {
            $kata = $request->search;
            $query->where(function ($q) use ($kata) {
                $q->where('kode_reservasi', 'LIKE', '%' . $kata . '%')
                  ->orWhereHas('layanan', function ($l) use ($kata) {
                      $l->where('nama_layanan', 'LIKE', '%' . $kata . '%');
                  });
            });
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal_reservasi', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal_reservasi', '<=', $request->sampai);
        }

        $data = $query->orderBy('tanggal_reservasi', 'desc')
            ->orderBy('jam_reservasi', 'desc')
            ->paginate(5)
            ->withQueryString();

        return view('pelanggan.reservasi.index', compact('data'));
    }

    // Detail satu reservasi (hanya boleh dibuka pemiliknya)
    public function show(Reservasi $reservasi)
    {
        abort_if($reservasi->id_user != Auth::id(), 403);

        $reservasi->load(['layanan', 'stylist', 'pembayaran', 'ulasan']);

        return view('pelanggan.reservasi.show', compact('reservasi'));
    }

    // Unduh struk PDF pembayaran milik pelanggan (hanya status DP atau Lunas)
    public function struk(Reservasi $reservasi)
    {
        abort_if($reservasi->id_user != Auth::id(), 403);

        $reservasi->load(['user', 'layanan', 'stylist', 'pembayaran']);
        $pembayaran = $reservasi->pembayaran;

        if (! $pembayaran || ! in_array($pembayaran->status_pembayaran, ['dp', 'lunas']) || $reservasi->status_reservasi == 'dibatalkan') {
            return back()->with('error', 'Struk hanya tersedia untuk pembayaran yang sudah berstatus DP atau Lunas.');
        }

        $nama = 'struk-' . strtolower($reservasi->kode_reservasi) . '.pdf';

        return Pdf::loadView('pdf.struk', compact('reservasi', 'pembayaran'))
            ->setPaper('a5', 'portrait')
            ->download($nama);
    }

    // Form ubah tanggal, jam, dan catatan reservasi milik pelanggan
    public function ubahJadwal(Request $request, Reservasi $reservasi)
    {
        abort_if($reservasi->id_user != Auth::id(), 403);

        if (! $reservasi->bolehDiubahPelanggan()) {
            return redirect()->route('pelanggan.reservasi.show', $reservasi)
                ->with('error', 'Jadwal tidak dapat diubah karena sudah lewat batas ' . config('salon.batas_ubah_jam') . ' jam sebelum jadwal atau statusnya tidak aktif.');
        }

        $reservasi->load(['layanan', 'pembayaran']);

        $tanggalAsal = $reservasi->tanggal_reservasi->toDateString();
        $tanggal = $request->query('tanggal', $tanggalAsal);
        if (! JadwalService::tanggalBolehDipilih($tanggal)) {
            $tanggal = JadwalService::tanggalBolehDipilih($tanggalAsal) ? $tanggalAsal : null;
        }

        $bulan = $request->query('bulan', $tanggal ? substr($tanggal, 0, 7) : now()->format('Y-m'));
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
            $bulan = now()->format('Y-m');
        }

        $awalBulan = Carbon::parse($bulan . '-01');
        $jamDefault = ($tanggal === $tanggalAsal) ? substr($reservasi->jam_reservasi, 0, 5) : null;

        return view('pelanggan.reservasi.ubah-jadwal', [
            'reservasi'  => $reservasi,
            'tanggal'    => $tanggal,
            'jamDefault' => $jamDefault,
            'bulan'      => $bulan,
            'namaBulan'  => $awalBulan->locale('id')->isoFormat('MMMM YYYY'),
            'bulanLalu'  => $awalBulan->copy()->subMonth()->format('Y-m'),
            'bulanDepan' => $awalBulan->copy()->addMonth()->format('Y-m'),
            'kalender'   => JadwalService::kalender($bulan, $tanggal),
            'slot'       => $tanggal ? JadwalService::daftarSlot($tanggal, $reservasi->id_reservasi) : [],
        ]);
    }

    // Menyimpan perubahan tanggal, jam, dan catatan (layanan, harga, dan status tetap)
    public function simpanUbahJadwal(Request $request, Reservasi $reservasi)
    {
        abort_if($reservasi->id_user != Auth::id(), 403);

        $request->validate([
            'tanggal' => 'required|date_format:Y-m-d',
            'jam'     => 'required|date_format:H:i',
            'catatan' => 'nullable|string|max:500',
        ], [
            'tanggal.required' => 'Tanggal baru wajib dipilih.',
            'jam.required'     => 'Jam baru wajib dipilih.',
            'catatan.max'      => 'Catatan maksimal 500 karakter.',
        ]);

        if (! $reservasi->bolehDiubahPelanggan()) {
            return redirect()->route('pelanggan.reservasi.show', $reservasi)
                ->with('error', 'Jadwal tidak dapat diubah karena sudah lewat batas ' . config('salon.batas_ubah_jam') . ' jam sebelum jadwal atau statusnya tidak aktif.');
        }

        if (! JadwalService::tanggalBolehDipilih($request->tanggal)) {
            return back()->withInput()->with('error', 'Tanggal yang dipilih tidak tersedia untuk reservasi.');
        }

        if (! in_array($request->jam, JadwalService::daftarJam($request->tanggal))) {
            return back()->withInput()->with('error', 'Jam yang dipilih di luar jam operasional salon.');
        }

        if (! JadwalService::slotTersedia($request->tanggal, $request->jam, $reservasi->id_reservasi)) {
            return back()->withInput()->with('error', 'Jadwal ' . $request->jam . ' pada tanggal tersebut sudah terisi atau sudah lewat. Silakan pilih jam lain.');
        }

        $jadwalLama = $reservasi->tanggal_reservasi->format('d/m/Y') . ' pukul ' . substr($reservasi->jam_reservasi, 0, 5);

        $hasil = DB::transaction(function () use ($request, $reservasi) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->first();

            if (! $terkunci || ! $terkunci->bolehDiubahPelanggan()) {
                return 'ditolak';
            }

            // Hitung ulang stylist otomatis saat jadwal diubah
            $idStylist = $terkunci->id_stylist;
            if (JadwalService::adaStylist()) {
                $idStylist = JadwalService::pilihStylist($request->tanggal, $request->jam, $reservasi->id_reservasi);
                if (! $idStylist) {
                    return 'bentrok';
                }
            } elseif (! JadwalService::kunciDanCek($request->tanggal, $request->jam, $reservasi->id_reservasi)) {
                return 'bentrok';
            }

            $terkunci->update([
                'id_stylist'        => $idStylist,
                'tanggal_reservasi' => $request->tanggal,
                'jam_reservasi'     => $request->jam,
                'catatan'           => $request->catatan,
            ]);

            return 'ok';
        });

        if ($hasil == 'bentrok') {
            return back()->withInput()->with('error', 'Maaf, jadwal ' . $request->jam . ' pada tanggal tersebut baru saja dipesan orang lain. Silakan pilih jam lain.');
        }

        if ($hasil == 'ditolak') {
            return redirect()->route('pelanggan.reservasi.show', $reservasi)
                ->with('error', 'Jadwal sudah tidak dapat diubah.');
        }

        $reservasi->load('layanan');
        $jadwalBaru = Carbon::parse($request->tanggal)->format('d/m/Y') . ' pukul ' . $request->jam;

        Notifikasi::kirim(
            $reservasi->id_user,
            'Jadwal reservasi diubah',
            'Reservasi ' . $reservasi->kode_reservasi . ' (' . $reservasi->layanan->nama_layanan . ') dipindahkan dari ' . $jadwalLama . ' ke ' . $jadwalBaru . '.',
            $reservasi->id_reservasi
        );
        Notifikasi::kirimKeAdmin(
            'Pelanggan mengubah jadwal',
            Auth::user()->nama_lengkap . ' mengubah jadwal reservasi ' . $reservasi->kode_reservasi . ' dari ' . $jadwalLama . ' ke ' . $jadwalBaru . '.',
            $reservasi->id_reservasi
        );

        return redirect()->route('pelanggan.reservasi.show', $reservasi)
            ->with('success', 'Jadwal reservasi berhasil diubah ke ' . $jadwalBaru . '.');
    }

    // Pelanggan membatalkan reservasi miliknya (maksimal batas_ubah_jam sebelum jadwal)
    public function batal(Request $request, Reservasi $reservasi)
    {
        abort_if($reservasi->id_user != Auth::id(), 403);

        $request->validate([
            'alasan' => 'nullable|string|max:300',
        ], [
            'alasan.max' => 'Alasan pembatalan maksimal 300 karakter.',
        ]);

        if (! $reservasi->bolehDiubahPelanggan()) {
            return back()->with('error', 'Reservasi tidak dapat dibatalkan karena sudah lewat batas ' . config('salon.batas_ubah_jam') . ' jam sebelum jadwal atau statusnya tidak aktif.');
        }

        $dibatalkan = DB::transaction(function () use ($reservasi) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->first();

            if (! $terkunci || ! $terkunci->bolehDiubahPelanggan()) {
                return false;
            }

            $terkunci->update(['status_reservasi' => 'dibatalkan']);

            return true;
        });

        if (! $dibatalkan) {
            return back()->with('error', 'Reservasi sudah tidak dapat dibatalkan.');
        }

        $reservasi->load(['layanan', 'pembayaran']);
        $pembayaran = $reservasi->pembayaran;
        $alasan = trim((string) $request->input('alasan'));
        $perluRefund = $pembayaran && in_array($pembayaran->status_pembayaran, ['dp', 'lunas', 'menunggu_konfirmasi']);

        $pesanPelanggan = 'Reservasi ' . $reservasi->kode_reservasi . ' (' . $reservasi->layanan->nama_layanan . ') telah dibatalkan.';
        if ($perluRefund) {
            $pesanPelanggan .= ' Pengembalian dana akan diproses manual oleh admin.';
        }

        $pesanAdmin = Auth::user()->nama_lengkap . ' membatalkan reservasi ' . $reservasi->kode_reservasi
            . ' (' . $reservasi->layanan->nama_layanan . ' pada ' . $reservasi->tanggal_reservasi->format('d/m/Y')
            . ' pukul ' . substr($reservasi->jam_reservasi, 0, 5) . ').';
        if ($alasan !== '') {
            $pesanAdmin .= ' Alasan: ' . $alasan . '.';
        }
        if ($perluRefund) {
            $pesanAdmin .= ' Pengembalian dana perlu diproses manual (status pembayaran: ' . str_replace('_', ' ', $pembayaran->status_pembayaran) . ').';
        }

        Notifikasi::kirim($reservasi->id_user, 'Reservasi dibatalkan', $pesanPelanggan, $reservasi->id_reservasi);
        Notifikasi::kirimKeAdmin('Reservasi dibatalkan pelanggan', $pesanAdmin, $reservasi->id_reservasi);

        $flash = 'Reservasi berhasil dibatalkan.';
        if ($perluRefund) {
            $flash .= ' Karena sudah ada pembayaran/konfirmasi, pengembalian dana akan diproses manual oleh admin.';
        }

        return back()->with('success', $flash);
    }
}
