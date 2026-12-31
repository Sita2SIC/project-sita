<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\User;
use App\Services\JadwalService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReservasiController extends Controller
{
    // Daftar reservasi dengan pencarian, filter, dan pagination
    public function index(Request $request)
    {
        $query = Reservasi::with(['user', 'layanan', 'stylist', 'pembayaran']);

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
        $reservasi->load(['user', 'layanan', 'stylist', 'pembayaran', 'ulasan']);

        return view('admin.reservasi.show', compact('reservasi'));
    }

    // Kasir menyetujui bukti pembayaran: pembayaran menjadi DP/lunas, reservasi menjadi dikonfirmasi
    public function konfirmasiPembayaran(Reservasi $reservasi)
    {
        $reservasi->load(['layanan', 'pembayaran']);
        $pembayaran = $reservasi->pembayaran;

        if ($reservasi->status_reservasi == 'dibatalkan') {
            return back()->with('error', 'Pembayaran tidak dapat dikonfirmasi karena reservasi ini sudah dibatalkan. Proses pengembalian dana secara manual jika dana sudah masuk.');
        }

        if (! $pembayaran || $pembayaran->status_pembayaran != 'menunggu_konfirmasi') {
            return back()->with('error', 'Tidak ada pembayaran yang perlu dikonfirmasi.');
        }

        $lunas = ($pembayaran->jenis_pembayaran == 'lunas');

        $hasil = DB::transaction(function () use ($reservasi, $pembayaran, $lunas) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->first();

            if (! $terkunci || $terkunci->status_reservasi == 'dibatalkan') {
                return 'dibatalkan';
            }

            // Pastikan stylist belum bentrok dengan reservasi aktif lain di jam yang sama
            $idStylist = $terkunci->id_stylist;
            if (JadwalService::adaStylist()) {
                $bentrok = $idStylist && Reservasi::whereDate('tanggal_reservasi', $terkunci->tanggal_reservasi->toDateString())
                    ->where('jam_reservasi', $terkunci->jam_reservasi)
                    ->whereIn('status_reservasi', JadwalService::STATUS_AKTIF)
                    ->where('id_reservasi', '!=', $terkunci->id_reservasi)
                    ->where('id_stylist', $idStylist)
                    ->lockForUpdate()
                    ->exists();

                if (! $idStylist || $bentrok) {
                    $idStylist = JadwalService::pilihStylist(
                        $terkunci->tanggal_reservasi->toDateString(),
                        $terkunci->jam_reservasi,
                        $terkunci->id_reservasi
                    );

                    if (! $idStylist) {
                        return 'penuh';
                    }
                }
            }

            $pembayaran->update([
                'status_pembayaran'  => $lunas ? 'lunas' : 'dp',
                'sisa_bayar'         => $lunas ? 0 : $pembayaran->total_bayar - $pembayaran->nominal_dp,
                'tanggal_pembayaran' => now(),
            ]);

            $terkunci->update([
                'id_stylist'       => $idStylist,
                'status_reservasi' => 'dikonfirmasi',
            ]);

            return 'ok';
        });

        if ($hasil === 'dibatalkan') {
            return back()->with('error', 'Pembayaran tidak dapat dikonfirmasi karena reservasi ini sudah dibatalkan.');
        }

        if ($hasil === 'penuh') {
            return back()->with('error', 'Pembayaran tidak dapat dikonfirmasi karena semua stylist di jam tersebut sudah penuh.');
        }

        $pesanPembayaran = $lunas
            ? 'Terima kasih, pembayaran lunas sebesar Rp' . number_format($pembayaran->total_bayar, 0, ',', '.') . ' sudah kami terima.'
            : 'Terima kasih, DP sebesar Rp' . number_format($pembayaran->nominal_dp, 0, ',', '.') . ' sudah kami terima. Sisa pembayaran Rp' . number_format($pembayaran->sisa_bayar, 0, ',', '.') . ' dapat dilunasi saat di salon.';

        $this->kirimKePelanggan($reservasi, 'Reservasi Anda dikonfirmasi', $reservasi->layanan->nama_layanan . ' pada ' . $reservasi->tanggal_reservasi->format('d/m/Y') . ' pukul ' . substr($reservasi->jam_reservasi, 0, 5) . '.');
        $this->kirimKePelanggan($reservasi, $lunas ? 'Pembayaran lunas diterima' : 'Pembayaran DP diterima', $pesanPembayaran);

        return back()->with('success', 'Pembayaran dikonfirmasi dan reservasi berstatus dikonfirmasi.');
    }

    // Kasir menolak bukti pembayaran: pelanggan diminta mengunggah ulang
    public function tolakPembayaran(Reservasi $reservasi)
    {
        if ($reservasi->status_reservasi == 'dibatalkan') {
            return back()->with('error', 'Reservasi ini sudah dibatalkan. Tidak perlu menolak bukti pembayaran.');
        }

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

        $this->kirimKePelanggan($reservasi, 'Bukti pembayaran ditolak', 'Bukti pembayaran Anda tidak sesuai. Silakan unggah ulang.');

        return back()->with('success', 'Bukti pembayaran ditolak. Pelanggan diminta mengunggah ulang.');
    }

    // Mencatat pelunasan sisa pembayaran (biasanya saat pelanggan datang ke salon)
    public function pelunasan(Reservasi $reservasi)
    {
        $reservasi->load(['layanan', 'pembayaran']);
        $pembayaran = $reservasi->pembayaran;

        if (! $pembayaran || $pembayaran->status_pembayaran != 'dp') {
            return back()->with('error', 'Pelunasan hanya bisa dicatat untuk pembayaran yang baru DP.');
        }

        $sisa = $pembayaran->sisa_bayar;

        $pembayaran->update([
            'jenis_pembayaran'   => 'lunas',
            'status_pembayaran'  => 'lunas',
            'sisa_bayar'         => 0,
            'tanggal_pembayaran' => now(),
        ]);

        $this->kirimKePelanggan(
            $reservasi,
            'Pelunasan diterima',
            'Pelunasan untuk reservasi ' . $reservasi->kode_reservasi . ' (' . $reservasi->layanan->nama_layanan . ') sebesar Rp' . number_format($sisa, 0, ',', '.') . ' sudah kami terima. Status pembayaran kini Lunas.'
        );

        return back()->with('success', 'Pelunasan berhasil dicatat dan notifikasi telah dikirim ke pelanggan.');
    }

    // Unduh struk PDF pembayaran (status DP atau Lunas)
    public function struk(Reservasi $reservasi)
    {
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

        $this->kirimKePelanggan($reservasi, 'Perawatan selesai', 'Terima kasih sudah berkunjung. Ceritakan pengalaman ' . $reservasi->layanan->nama_layanan . ' Anda lewat ulasan.');

        return back()->with('success', 'Reservasi ditandai selesai.');
    }

    // Membatalkan reservasi (jadwalnya otomatis terbuka kembali)
    public function batal(Reservasi $reservasi)
    {
        if (! in_array($reservasi->status_reservasi, ['menunggu', 'dikonfirmasi'])) {
            return back()->with('error', 'Reservasi ini tidak dapat dibatalkan.');
        }

        $reservasi->update(['status_reservasi' => 'dibatalkan']);

        $this->kirimKePelanggan($reservasi, 'Reservasi dibatalkan', 'Reservasi ' . $reservasi->kode_reservasi . ' telah dibatalkan.');

        return back()->with('success', 'Reservasi dibatalkan.');
    }

    // Endpoint JSON daftar slot jam berdasarkan tanggal (dipakai form tambah dan edit reservasi admin)
    public function slot(Request $request)
    {
        $tanggal = $request->query('tanggal', now()->toDateString());

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal)) {
            return response()->json(['slot' => []], 422);
        }

        $kecuali = $request->query('kecuali');
        $kecualiId = is_numeric($kecuali) ? (int) $kecuali : null;

        return response()->json([
            'tanggal' => $tanggal,
            'slot'    => JadwalService::daftarSlot($tanggal, $kecualiId),
        ]);
    }

    // Form tambah reservasi (untuk pelanggan yang datang langsung atau memesan lewat telepon)
    public function create()
    {
        $tanggalAwal = old('tanggal_reservasi', now()->toDateString());

        return view('admin.reservasi.create', [
            'pelanggan' => User::where('role', 'pelanggan')->where('username', 'not like', 'hapus-%')->orderBy('nama_lengkap')->get(),
            'layanan'   => Layanan::aktif()->orderBy('nama_layanan')->get(),
            'slotList'  => JadwalService::daftarSlot($tanggalAwal),
        ]);
    }

    // Menyimpan reservasi baru dengan pengecekan jadwal yang sama seperti sisi pelanggan
    public function store(Request $request)
    {
        $modeBaru = ($request->input('mode_pelanggan') === 'baru');

        $request->validate($this->aturan(true, $modeBaru), $this->pesan());

        $layanan = Layanan::findOrFail($request->id_layanan);

        if (! in_array($request->jam_reservasi, JadwalService::daftarJam($request->tanggal_reservasi))) {
            return back()->withInput()->withErrors(['jam_reservasi' => 'Jam di luar jam operasional salon.']);
        }

        $hasil = DB::transaction(function () use ($request, $layanan, $modeBaru) {
            $idStylist = null;

            if ($request->status_reservasi != 'dibatalkan') {
                if (JadwalService::adaStylist()) {
                    $idStylist = JadwalService::pilihStylist($request->tanggal_reservasi, $request->jam_reservasi);
                    if (! $idStylist) {
                        return 'bentrok';
                    }
                } elseif (! JadwalService::kunciDanCek($request->tanggal_reservasi, $request->jam_reservasi)) {
                    return 'bentrok';
                }
            }

            if ($modeBaru) {
                // Gunakan pelanggan lama jika nomor HP sudah terdaftar (bukan akun terhapus)
                $pelanggan = User::where('role', 'pelanggan')
                    ->where('username', 'not like', 'hapus-%')
                    ->where('no_hp', $request->no_hp)
                    ->first();

                if (! $pelanggan) {
                    if ($request->filled('email') && User::where('email', $request->email)->exists()) {
                        return 'email_ada';
                    }

                    do {
                        $acak = Str::lower(Str::random(8));
                        $username = 'tamu-' . $acak;
                    } while (User::where('username', $username)->exists());

                    $pelanggan = User::create([
                        'username'     => $username,
                        'password'     => Hash::make(Str::random(32)),
                        'nama_lengkap' => $request->nama_lengkap,
                        'email'        => $request->filled('email') ? $request->email : $username . '@noona.invalid',
                        'no_hp'        => $request->no_hp,
                        'role'         => 'pelanggan',
                    ]);
                }

                $idUser = $pelanggan->id_user;
            } else {
                $idUser = $request->id_user;
            }

            $reservasi = Reservasi::create([
                'id_user'           => $idUser,
                'id_layanan'        => $layanan->id_layanan,
                'id_stylist'        => $idStylist,
                'kode_reservasi'    => JadwalService::buatKode(),
                'tanggal_reservasi' => $request->tanggal_reservasi,
                'jam_reservasi'     => $request->jam_reservasi,
                'catatan'           => $request->catatan,
                'status_reservasi'  => $request->status_reservasi,
            ]);

            Pembayaran::buat($reservasi->id_reservasi, $layanan->harga, $request->status_pembayaran);

            return $reservasi;
        });

        if ($hasil === 'bentrok') {
            return back()->withInput()->with('error', 'Jadwal ' . $request->jam_reservasi . ' pada tanggal tersebut sudah terisi.');
        }

        if ($hasil === 'email_ada') {
            return back()->withInput()->withErrors(['email' => 'Email sudah dipakai akun lain. Kosongkan email atau gunakan email berbeda.']);
        }

        $this->kirimKePelanggan(
            $hasil,
            'Reservasi dibuat',
            'Reservasi ' . $hasil->kode_reservasi . ' untuk ' . $layanan->nama_layanan . ' pada ' . $hasil->tanggal_reservasi->format('d/m/Y') . ' pukul ' . $request->jam_reservasi . ' telah dicatat oleh admin.'
        );

        return redirect()->route('admin.reservasi.index')->with('success', 'Reservasi berhasil ditambahkan.');
    }

    // Form edit reservasi
    public function edit(Reservasi $reservasi)
    {
        $reservasi->load(['user', 'layanan', 'pembayaran']);
        $tanggalAwal = old('tanggal_reservasi', $reservasi->tanggal_reservasi->toDateString());

        return view('admin.reservasi.edit', [
            'reservasi' => $reservasi,
            'slotList'  => JadwalService::daftarSlot($tanggalAwal, $reservasi->id_reservasi),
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

            $diaktifkanKembali = $reservasi->status_reservasi == 'dibatalkan'
                && $request->status_reservasi != 'dibatalkan';

            $idStylist = $reservasi->id_stylist;

            $stylistBentrok = $idStylist && $request->status_reservasi != 'dibatalkan' && Reservasi::whereDate('tanggal_reservasi', $request->tanggal_reservasi)
                ->where('jam_reservasi', $request->jam_reservasi . ':00')
                ->whereIn('status_reservasi', JadwalService::STATUS_AKTIF)
                ->where('id_reservasi', '!=', $reservasi->id_reservasi)
                ->where('id_stylist', $idStylist)
                ->lockForUpdate()
                ->exists();

            // Cek bentrok & hitung ulang stylist jika jadwal diganti, diaktifkan kembali, stylist kosong, atau bentrok
            if (($jadwalBerubah || $diaktifkanKembali || is_null($idStylist) || $stylistBentrok) && $request->status_reservasi != 'dibatalkan') {
                if (JadwalService::adaStylist()) {
                    $idStylist = JadwalService::pilihStylist($request->tanggal_reservasi, $request->jam_reservasi, $reservasi->id_reservasi);
                    if (! $idStylist) {
                        return false;
                    }
                } elseif (! JadwalService::kunciDanCek($request->tanggal_reservasi, $request->jam_reservasi, $reservasi->id_reservasi)) {
                    return false;
                }
            }

            $reservasi->update([
                'id_stylist'        => $idStylist,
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

    // Aturan validasi. Saat tambah, id_user wajib hanya pada mode pelanggan terdaftar.
    private function aturan($tambah, $modeBaru = false)
    {
        $aturan = [
            'tanggal_reservasi' => 'required|date_format:Y-m-d',
            'jam_reservasi'     => 'required|date_format:H:i',
            'status_reservasi'  => 'required|in:menunggu,dikonfirmasi,selesai,dibatalkan',
            'status_pembayaran' => 'required|in:belum_bayar,menunggu_konfirmasi,dp,lunas',
            'catatan'           => 'nullable|string|max:500',
        ];

        if ($tambah) {
            $aturan['id_layanan']     = 'required|exists:layanan,id_layanan';
            $aturan['mode_pelanggan'] = 'nullable|in:terdaftar,baru';

            if ($modeBaru) {
                $aturan['nama_lengkap'] = 'required|string|max:100';
                $aturan['no_hp']        = 'required|numeric|digits_between:9,15';
                $aturan['email']        = 'nullable|email';
            } else {
                $aturan['id_user'] = 'required|exists:users,id_user';
            }
        }

        return $aturan;
    }

    private function pesan()
    {
        return [
            'id_user.required'           => 'Pelanggan wajib dipilih.',
            'id_layanan.required'        => 'Layanan wajib dipilih.',
            'nama_lengkap.required'      => 'Nama pelanggan wajib diisi.',
            'no_hp.required'             => 'Nomor HP pelanggan wajib diisi.',
            'no_hp.numeric'              => 'Nomor HP hanya boleh berisi angka.',
            'no_hp.digits_between'       => 'Nomor HP harus 9 sampai 15 digit.',
            'email.email'                => 'Format email tidak valid.',
            'tanggal_reservasi.required' => 'Tanggal wajib diisi.',
            'jam_reservasi.required'     => 'Jam wajib dipilih.',
            'status_reservasi.required'  => 'Status reservasi wajib dipilih.',
            'status_pembayaran.required' => 'Status pembayaran wajib dipilih.',
        ];
    }

    // Kirim notifikasi ke pelanggan hanya jika bukan akun tamu/terhapus
    private function kirimKePelanggan(Reservasi $reservasi, $judul, $pesan)
    {
        $user = $reservasi->relationLoaded('user') ? $reservasi->user : User::find($reservasi->id_user);

        if (! $user || str_starts_with($user->username, 'tamu-') || str_starts_with($user->username, 'hapus-')) {
            return;
        }

        Notifikasi::kirim($user->id_user, $judul, $pesan, $reservasi->id_reservasi);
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
