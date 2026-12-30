<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\JadwalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReservasiController extends Controller
{
    // Daftar reservasi dengan pencarian, filter, dan pagination
    public function index(Request $request)
    {
        $query = Reservasi::with(['user', 'layanan', 'pembayaran']);

        if ($request->filled('status')) {
            $query->where('status_reservasi', $request->status);
        }

        if ($request->filled('pembayaran')) {
            $query->whereHas('pembayaran', function ($q) use ($request) {
                $q->where('status_pembayaran', $request->pembayaran);
            });
        }

        if ($request->filled('tanggal')) {
            $query->whereDate('tanggal_reservasi', $request->tanggal);
        }

        if ($request->filled('search')) {
            $kata = $request->search;
            $query->where(function ($q) use ($kata) {
                $q->where('kode_reservasi', 'LIKE', '%' . $kata . '%')
                  ->orWhereHas('user', function ($u) use ($kata) {
                      $u->where('nama_lengkap', 'LIKE', '%' . $kata . '%');
                  })
                  ->orWhereHas('layanan', function ($l) use ($kata) {
                      $l->where('nama_layanan', 'LIKE', '%' . $kata . '%');
                  });
            });
        }

        $data = $query->orderBy('tanggal_reservasi', 'desc')
            ->orderBy('jam_reservasi', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Jumlah reservasi per status, dipakai pada tombol filter
        $jumlah = Reservasi::select('status_reservasi', DB::raw('count(*) as total'))
            ->groupBy('status_reservasi')
            ->pluck('total', 'status_reservasi');

        return view('admin.reservasi.index', compact('data', 'jumlah'));
    }

    // Detail satu reservasi beserta tombol verifikasi pembayaran
    public function show(Reservasi $reservasi)
    {
        $reservasi->load(['user', 'layanan', 'pembayaran', 'ulasan']);

        return view('admin.reservasi.show', compact('reservasi'));
    }

    // Kasir menyetujui bukti pembayaran: pembayaran menjadi DP/lunas, reservasi menjadi dikonfirmasi
    public function konfirmasiPembayaran(Reservasi $reservasi)
    {
        $reservasi->load(['layanan', 'pembayaran']);
        $pembayaran = $reservasi->pembayaran;

        if (! $pembayaran || $pembayaran->status_pembayaran != 'menunggu_konfirmasi') {
            return back()->with('error', 'Tidak ada pembayaran yang perlu dikonfirmasi.');
        }

        $lunas = ($pembayaran->jenis_pembayaran == 'lunas');

        DB::transaction(function () use ($reservasi, $pembayaran, $lunas) {
            $pembayaran->update([
                'status_pembayaran' => $lunas ? 'lunas' : 'dp',
                'sisa_bayar'        => $lunas ? 0 : $pembayaran->total_bayar - $pembayaran->nominal_dp,
                'tanggal_pembayaran' => now(),
            ]);

            $reservasi->update(['status_reservasi' => 'dikonfirmasi']);
        });

        Notifikasi::kirim($reservasi->id_user, 'Reservasi Anda dikonfirmasi', $reservasi->layanan->nama_layanan . ' pada ' . $reservasi->tanggal_reservasi->format('d/m/Y') . ' pukul ' . substr($reservasi->jam_reservasi, 0, 5) . '.', $reservasi->id_reservasi);
        Notifikasi::kirim($reservasi->id_user, $lunas ? 'Pembayaran lunas diterima' : 'Pembayaran DP diterima', 'Terima kasih, pembayaran Anda sudah kami terima.', $reservasi->id_reservasi);

        return back()->with('success', 'Pembayaran dikonfirmasi dan reservasi berstatus dikonfirmasi.');
    }

    // Kasir menolak bukti pembayaran: pelanggan diminta mengunggah ulang
    public function tolakPembayaran(Reservasi $reservasi)
    {
        $pembayaran = $reservasi->pembayaran;

        if (! $pembayaran || $pembayaran->status_pembayaran != 'menunggu_konfirmasi') {
            return back()->with('error', 'Tidak ada pembayaran yang perlu ditolak.');
        }

        if ($pembayaran->bukti_pembayaran) {
            Storage::disk('public')->delete($pembayaran->bukti_pembayaran);
        }

        $pembayaran->update([
            'status_pembayaran'  => 'belum_bayar',
            'bukti_pembayaran'   => null,
            'tanggal_pembayaran' => null,
        ]);

        Notifikasi::kirim($reservasi->id_user, 'Bukti pembayaran ditolak', 'Bukti pembayaran Anda tidak sesuai. Silakan unggah ulang.', $reservasi->id_reservasi);

        return back()->with('success', 'Bukti pembayaran ditolak. Pelanggan diminta mengunggah ulang.');
    }

    // Mencatat pelunasan sisa pembayaran (biasanya saat pelanggan datang ke salon)
    public function pelunasan(Reservasi $reservasi)
    {
        $pembayaran = $reservasi->pembayaran;

        if (! $pembayaran || $pembayaran->status_pembayaran != 'dp') {
            return back()->with('error', 'Pelunasan hanya bisa dicatat untuk pembayaran yang baru DP.');
        }

        $pembayaran->update([
            'jenis_pembayaran'   => 'lunas',
            'status_pembayaran'  => 'lunas',
            'sisa_bayar'         => 0,
            'tanggal_pembayaran' => now(),
        ]);

        return back()->with('success', 'Pelunasan berhasil dicatat.');
    }

    // Menandai perawatan selesai (harus sudah dikonfirmasi dan lunas)
    public function selesai(Reservasi $reservasi)
    {
        $reservasi->load(['layanan', 'pembayaran']);

        if ($reservasi->status_reservasi != 'dikonfirmasi') {
            return back()->with('error', 'Hanya reservasi yang sudah dikonfirmasi yang bisa diselesaikan.');
        }

        if (! $reservasi->pembayaran || $reservasi->pembayaran->status_pembayaran != 'lunas') {
            return back()->with('error', 'Catat pelunasan terlebih dahulu sebelum menyelesaikan reservasi.');
        }

        $reservasi->update(['status_reservasi' => 'selesai']);

        Notifikasi::kirim($reservasi->id_user, 'Perawatan selesai', 'Terima kasih sudah berkunjung. Ceritakan pengalaman ' . $reservasi->layanan->nama_layanan . ' Anda lewat ulasan.', $reservasi->id_reservasi);

        return back()->with('success', 'Reservasi ditandai selesai.');
    }

    // Membatalkan reservasi (jadwalnya otomatis terbuka kembali)
    public function batal(Reservasi $reservasi)
    {
        if (! in_array($reservasi->status_reservasi, ['menunggu', 'dikonfirmasi'])) {
            return back()->with('error', 'Reservasi ini tidak dapat dibatalkan.');
        }

        $reservasi->update(['status_reservasi' => 'dibatalkan']);

        Notifikasi::kirim($reservasi->id_user, 'Reservasi dibatalkan', 'Reservasi ' . $reservasi->kode_reservasi . ' telah dibatalkan.', $reservasi->id_reservasi);

        return back()->with('success', 'Reservasi dibatalkan.');
    }

    // Form tambah reservasi (untuk pelanggan yang datang langsung atau memesan lewat telepon)
    public function create()
    {
        return view('admin.reservasi.create', [
            'pelanggan' => User::where('role', 'pelanggan')->orderBy('nama_lengkap')->get(),
            'layanan'   => Layanan::aktif()->orderBy('nama_layanan')->get(),
            'jamList'   => JadwalService::daftarJam(now()->toDateString()),
        ]);
    }

    // Menyimpan reservasi baru dengan pengecekan jadwal yang sama seperti sisi pelanggan
    public function store(Request $request)
    {
        $request->validate($this->aturan(true), $this->pesan());

        $layanan = Layanan::findOrFail($request->id_layanan);

        if (! in_array($request->jam_reservasi, JadwalService::daftarJam($request->tanggal_reservasi))) {
            return back()->withInput()->withErrors(['jam_reservasi' => 'Jam di luar jam operasional salon.']);
        }

        $reservasi = DB::transaction(function () use ($request, $layanan) {
            if ($request->status_reservasi != 'dibatalkan' && ! JadwalService::kunciDanCek($request->tanggal_reservasi, $request->jam_reservasi)) {
                return null;
            }

            $reservasi = Reservasi::create([
                'id_user'           => $request->id_user,
                'id_layanan'        => $layanan->id_layanan,
                'kode_reservasi'    => JadwalService::buatKode(),
                'tanggal_reservasi' => $request->tanggal_reservasi,
                'jam_reservasi'     => $request->jam_reservasi,
                'catatan'           => $request->catatan,
                'status_reservasi'  => $request->status_reservasi,
            ]);

            Pembayaran::buat($reservasi->id_reservasi, $layanan->harga, $request->status_pembayaran);

            return $reservasi;
        });

        if (! $reservasi) {
            return back()->withInput()->with('error', 'Jadwal ' . $request->jam_reservasi . ' pada tanggal tersebut sudah terisi.');
        }

        return redirect()->route('admin.reservasi.index')->with('success', 'Reservasi berhasil ditambahkan.');
    }

    // Form edit reservasi
    public function edit(Reservasi $reservasi)
    {
        $reservasi->load(['user', 'layanan', 'pembayaran']);

        return view('admin.reservasi.edit', [
            'reservasi' => $reservasi,
            'jamList'   => JadwalService::daftarJam($reservasi->tanggal_reservasi->toDateString()),
        ]);
    }

    // Menyimpan perubahan jadwal, status reservasi, status pembayaran, dan catatan
    public function update(Request $request, Reservasi $reservasi)
    {
        $request->validate($this->aturan(false), $this->pesan());

        if (! in_array($request->jam_reservasi, JadwalService::daftarJam($request->tanggal_reservasi))) {
            return back()->withInput()->withErrors(['jam_reservasi' => 'Jam di luar jam operasional salon.']);
        }

        $berhasil = DB::transaction(function () use ($request, $reservasi) {
            $jadwalBerubah = $request->tanggal_reservasi != $reservasi->tanggal_reservasi->toDateString()
                || $request->jam_reservasi . ':00' != $reservasi->jam_reservasi;

            // Kalau jadwal diganti, cek bentrok (reservasi ini sendiri dikecualikan)
            if ($jadwalBerubah && $request->status_reservasi != 'dibatalkan'
                && ! JadwalService::kunciDanCek($request->tanggal_reservasi, $request->jam_reservasi, $reservasi->id_reservasi)) {
                return false;
            }

            $reservasi->update([
                'tanggal_reservasi' => $request->tanggal_reservasi,
                'jam_reservasi'     => $request->jam_reservasi,
                'status_reservasi'  => $request->status_reservasi,
                'catatan'           => $request->catatan,
            ]);

            $this->terapkanStatusPembayaran($reservasi, $request->status_pembayaran);

            return true;
        });

        if (! $berhasil) {
            return back()->withInput()->with('error', 'Jadwal ' . $request->jam_reservasi . ' pada tanggal tersebut sudah terisi.');
        }

        return redirect()->route('admin.reservasi.index')->with('success', 'Reservasi berhasil diperbarui.');
    }

    // Menghapus reservasi beserta pembayaran dan ulasannya (cascade di database)
    public function destroy(Reservasi $reservasi)
    {
        $reservasi->load(['pembayaran', 'ulasan']);

        if ($reservasi->pembayaran && $reservasi->pembayaran->bukti_pembayaran) {
            Storage::disk('public')->delete($reservasi->pembayaran->bukti_pembayaran);
        }

        if ($reservasi->ulasan && $reservasi->ulasan->foto_ulasan) {
            Storage::disk('public')->delete($reservasi->ulasan->foto_ulasan);
        }

        $reservasi->delete();

        return redirect()->route('admin.reservasi.index')->with('success', 'Reservasi berhasil dihapus.');
    }

    // Aturan validasi. Saat tambah, pelanggan dan layanan wajib dipilih.
    private function aturan($tambah)
    {
        $aturan = [
            'tanggal_reservasi' => 'required|date_format:Y-m-d',
            'jam_reservasi'     => 'required|date_format:H:i',
            'status_reservasi'  => 'required|in:menunggu,dikonfirmasi,selesai,dibatalkan',
            'status_pembayaran' => 'required|in:belum_bayar,menunggu_konfirmasi,dp,lunas',
            'catatan'           => 'nullable|string|max:500',
        ];

        if ($tambah) {
            $aturan['id_user']    = 'required|exists:users,id_user';
            $aturan['id_layanan'] = 'required|exists:layanan,id_layanan';
        }

        return $aturan;
    }

    private function pesan()
    {
        return [
            'id_user.required'           => 'Pelanggan wajib dipilih.',
            'id_layanan.required'        => 'Layanan wajib dipilih.',
            'tanggal_reservasi.required' => 'Tanggal wajib diisi.',
            'jam_reservasi.required'     => 'Jam wajib dipilih.',
            'status_reservasi.required'  => 'Status reservasi wajib dipilih.',
            'status_pembayaran.required' => 'Status pembayaran wajib dipilih.',
        ];
    }

    // Menyesuaikan data pembayaran dengan status yang dipilih admin
    private function terapkanStatusPembayaran(Reservasi $reservasi, $status)
    {
        $pembayaran = $reservasi->pembayaran;

        if (! $pembayaran || $pembayaran->status_pembayaran == $status) {
            return;
        }

        $data = ['status_pembayaran' => $status];

        if ($status == 'lunas') {
            $data['jenis_pembayaran']   = 'lunas';
            $data['sisa_bayar']         = 0;
            $data['tanggal_pembayaran'] = now();
        } elseif ($status == 'dp') {
            $data['sisa_bayar']         = $pembayaran->total_bayar - $pembayaran->nominal_dp;
            $data['tanggal_pembayaran'] = $pembayaran->tanggal_pembayaran ?? now();
        } elseif ($status == 'belum_bayar') {
            $data['tanggal_pembayaran'] = null;
        }

        $pembayaran->update($data);
    }
}
