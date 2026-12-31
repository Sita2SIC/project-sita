<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Ulasan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UlasanController extends Controller
{
    // Daftar ulasan dengan filter rating dan status
    public function index(Request $request)
    {
        $query = Ulasan::with(['user', 'reservasi.layanan', 'reservasi.stylist']);

        if ($request->filled('rating')) {
            $query->where('rating', (int) $request->rating);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $data = $query->latest('tanggal_ulasan')
            ->latest('id_ulasan')
            ->paginate(10)
            ->withQueryString();

        // Jumlah ulasan per rating, dipakai pada tombol filter
        $jumlah = Ulasan::select('rating', DB::raw('count(*) as total'))
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $tampil = Ulasan::where('status', 'tampil')->count();
        $disembunyikan = Ulasan::where('status', 'disembunyikan')->count();
        $menunggu = Ulasan::where('status', 'menunggu')->count();

        return view('admin.ulasan.index', compact('data', 'jumlah', 'tampil', 'disembunyikan', 'menunggu'));
    }

    // Menampilkan atau menyembunyikan ulasan di situs publik
    public function status(Request $request, Ulasan $ulasan)
    {
        $request->validate([
            'status' => 'required|in:tampil,disembunyikan',
        ]);

        $ulasan->update(['status' => $request->status]);

        if ($request->status == 'tampil') {
            Notifikasi::kirim($ulasan->id_user, 'Ulasan Anda ditampilkan', 'Terima kasih, ulasan Anda sudah tampil di halaman Ulasan.', $ulasan->id_reservasi);
        }

        return back()->with('success', $request->status == 'tampil' ? 'Ulasan ditampilkan.' : 'Ulasan disembunyikan.');
    }

    // Menghapus ulasan
    public function destroy(Ulasan $ulasan)
    {
        if ($ulasan->foto_ulasan) {
            Storage::disk('public')->delete($ulasan->foto_ulasan);
        }

        $ulasan->delete();

        return back()->with('success', 'Ulasan berhasil dihapus.');
    }
}
