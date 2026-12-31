<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Reservasi;
use App\Models\Ulasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UlasanPelangganController extends Controller
{
    // Daftar reservasi yang belum diulas dan ulasan yang pernah ditulis
    public function index()
    {
        $idUser = Auth::id();

        // doesntHave('ulasan') = reservasi yang belum punya ulasan
        $belumDiulas = Reservasi::with('layanan')
            ->where('id_user', $idUser)
            ->where('status_reservasi', 'selesai')
            ->doesntHave('ulasan')
            ->orderBy('tanggal_reservasi', 'desc')
            ->get();

        $ulasanSaya = Ulasan::with('reservasi.layanan')
            ->where('id_user', $idUser)
            ->latest('tanggal_ulasan')
            ->get();

        return view('pelanggan.ulasan.index', compact('belumDiulas', 'ulasanSaya'));
    }

    // Form menulis ulasan untuk satu reservasi
    public function create(Reservasi $reservasi)
    {
        if ($pesan = $this->alasanTidakBisa($reservasi)) {
            return redirect()->route('pelanggan.reservasi.show', $reservasi)->with('error', $pesan);
        }

        $reservasi->load(['layanan', 'stylist']);

        return view('pelanggan.ulasan.create', compact('reservasi'));
    }

    // Menyimpan ulasan. Statusnya langsung "tampil", admin dapat menyembunyikannya bila perlu.
    public function store(Request $request, Reservasi $reservasi)
    {
        if ($pesan = $this->alasanTidakBisa($reservasi)) {
            return redirect()->route('pelanggan.reservasi.show', $reservasi)->with('error', $pesan);
        }

        $request->validate([
            'rating'   => 'required|integer|between:1,5',
            'komentar' => 'required|string|min:10|max:1000',
            'foto'     => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ], [
            'rating.required'   => 'Pilih rating bintang.',
            'komentar.required' => 'Ceritakan pengalaman Anda.',
            'komentar.min'      => 'Komentar minimal 10 karakter.',
            'komentar.max'      => 'Komentar maksimal 1000 karakter.',
            'foto.image'        => 'File harus berupa gambar.',
            'foto.mimes'        => 'Foto harus berformat JPG atau PNG.',
            'foto.max'          => 'Ukuran foto maksimal 2 MB.',
        ]);

        $data['id_user']        = Auth::id();
        $data['id_reservasi']   = $reservasi->id_reservasi;
        $data['rating']         = $request->rating;
        $data['komentar']       = $request->komentar;
        $data['tanggal_ulasan'] = now()->toDateString();
        $data['status']         = 'tampil';

        if ($request->hasFile('foto')) {
            $data['foto_ulasan'] = $request->file('foto')->store('ulasan', 'public');
        }

        Ulasan::create($data);

        Notifikasi::kirimKeAdmin('Ulasan baru', Auth::user()->nama_lengkap . ' memberi ulasan ' . $request->rating . ' bintang.', $reservasi->id_reservasi);

        return redirect()->route('pelanggan.ulasan.index')
            ->with('success', 'Terima kasih! Ulasan Anda sudah tampil di halaman Ulasan.');
    }

    // Aturan: reservasi milik sendiri, sudah selesai, dan belum pernah diulas
    private function alasanTidakBisa(Reservasi $reservasi)
    {
        abort_if($reservasi->id_user != Auth::id(), 403);

        if ($reservasi->status_reservasi != 'selesai') {
            return 'Ulasan hanya bisa diberikan setelah perawatan selesai.';
        }

        if ($reservasi->ulasan()->exists()) {
            return 'Anda sudah memberikan ulasan untuk reservasi ini.';
        }

        return null;
    }
}
