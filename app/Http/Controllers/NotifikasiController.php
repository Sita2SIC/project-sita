<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class NotifikasiController extends Controller
{
    // Semua notifikasi milik user yang sedang login
    public function index()
    {
        $data = Notifikasi::where('id_user', Auth::id())->latest()->paginate(10);

        return view('notifikasi.index', compact('data'));
    }

    // Menandai semua notifikasi sebagai sudah dibaca
    public function bacaSemua()
    {
        Notifikasi::where('id_user', Auth::id())->belumDibaca()->update(['status' => 'dibaca']);

        return back()->with('success', 'Semua notifikasi sudah ditandai dibaca.');
    }

    // Membuka satu notifikasi: ditandai dibaca, lalu diarahkan ke reservasi terkait
    public function buka(Notifikasi $notifikasi)
    {
        abort_if($notifikasi->id_user != Auth::id(), 403);

        $notifikasi->update(['status' => 'dibaca']);

        if ($notifikasi->id_reservasi) {
            if (Auth::user()->role == 'admin' && Route::has('admin.reservasi.show')) {
                return redirect()->route('admin.reservasi.show', $notifikasi->id_reservasi);
            }

            if (Auth::user()->role == 'pelanggan') {
                return redirect()->route('pelanggan.reservasi.show', $notifikasi->id_reservasi);
            }
        }

        return redirect()->route('notifikasi.index');
    }
}
