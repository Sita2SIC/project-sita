<?php

namespace App\Http\Controllers;

use App\Models\Ulasan;
use Illuminate\Http\Request;

class UlasanPublikController extends Controller
{
    // Halaman Ulasan untuk pengunjung. Hanya ulasan berstatus tampil yang ditampilkan.
    public function index(Request $request)
    {
        $jumlah = Ulasan::tampil()->count();
        $rata   = Ulasan::tampil()->avg('rating');

        // Jumlah ulasan untuk setiap bintang (5 sampai 1)
        $sebaran = [];
        for ($i = 5; $i >= 1; $i--) {
            $sebaran[$i] = Ulasan::tampil()->where('rating', $i)->count();
        }

        $data = Ulasan::tampil()
            ->with(['user', 'reservasi.layanan'])
            ->when($request->filled('rating'), function ($query) use ($request) {
                $query->where('rating', (int) $request->rating);
            })
            ->latest('tanggal_ulasan')
            ->paginate(6)
            ->withQueryString();

        return view('guest.ulasan', compact('jumlah', 'rata', 'sebaran', 'data'));
    }
}
