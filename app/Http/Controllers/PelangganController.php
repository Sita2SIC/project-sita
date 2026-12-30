<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Http\Request;

class PelangganController extends Controller
{
    // Daftar pelanggan (pencarian + pagination) dan panel detail di sisi kanan
    public function index(Request $request)
    {
        // withCount('reservasi') menambah kolom reservasi_count tanpa query tambahan per baris
        $data = User::where('role', 'pelanggan')
            ->where('username', 'not like', 'hapus-%')
            ->withCount('reservasi')
            ->when($request->filled('search'), function ($query) use ($request) {
                $kata = $request->search;
                $query->where(function ($q) use ($kata) {
                    $q->where('nama_lengkap', 'LIKE', '%' . $kata . '%')
                      ->orWhere('email', 'LIKE', '%' . $kata . '%')
                      ->orWhere('no_hp', 'LIKE', '%' . $kata . '%');
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        // Detail pelanggan yang dipilih (?lihat=id)
        $detail = null;
        $riwayat = collect();

        if ($request->filled('lihat')) {
            $detail = User::where('role', 'pelanggan')
                ->where('username', 'not like', 'hapus-%')
                ->withCount('reservasi')
                ->find($request->lihat);

            if ($detail) {
                $riwayat = Reservasi::with(['layanan', 'pembayaran'])
                    ->where('id_user', $detail->id_user)
                    ->orderBy('tanggal_reservasi', 'desc')
                    ->take(5)
                    ->get();
            }
        }

        return view('admin.pelanggan.index', compact('data', 'detail', 'riwayat'));
    }
}
