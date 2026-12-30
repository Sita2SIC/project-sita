<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProfilController extends Controller
{
    // Halaman profil pelanggan
    public function index()
    {
        return view('pelanggan.profil');
    }

    // Menyimpan perubahan data pribadi
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            // unique dikecualikan untuk baris milik sendiri: unique:tabel,kolom,idDikecualikan,kolomId
            'email'        => 'required|email|unique:users,email,' . $user->id_user . ',id_user',
            'no_hp'        => 'required|numeric|digits_between:9,15',
        ], [
            'email.unique' => 'Email sudah dipakai akun lain.',
        ]);

        $user->update($request->only('nama_lengkap', 'email', 'no_hp'));

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    // Mengganti password (password lama harus benar)
    public function password(Request $request)
    {
        $request->validate([
            'password_lama' => 'required',
            'password'      => 'required|min:8|confirmed',
        ], [
            'password.min'       => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($request->password_lama, Auth::user()->password)) {
            return back()->withErrors(['password_lama' => 'Password lama salah.']);
        }

        Auth::user()->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password berhasil diganti.');
    }

    // Menghapus akun pelanggan dengan cara anonimisasi agar riwayat transaksi laporan tetap utuh
    public function hapus(Request $request)
    {
        $user = Auth::user();
        abort_if($user->role !== 'pelanggan', 403);

        $request->validate([
            'password_hapus' => 'required',
        ], [
            'password_hapus.required' => 'Password wajib diisi untuk mengonfirmasi penghapusan akun.',
        ]);

        if (! Hash::check($request->password_hapus, $user->password)) {
            return back()->withErrors(['password_hapus' => 'Password salah. Akun tidak dihapus.']);
        }

        $adaAktif = Reservasi::where('id_user', $user->id_user)
            ->whereIn('status_reservasi', ['menunggu', 'dikonfirmasi'])
            ->exists();

        if ($adaAktif) {
            return back()->with('error', 'Akun tidak dapat dihapus karena masih ada reservasi aktif (menunggu atau dikonfirmasi). Selesaikan atau batalkan terlebih dahulu.');
        }

        $fotoUlasan = [];

        DB::transaction(function () use ($user, &$fotoUlasan) {
            $fotoUlasan = $user->ulasan()
                ->whereNotNull('foto_ulasan')
                ->pluck('foto_ulasan')
                ->all();

            $user->notifikasi()->delete();
            $user->ulasan()->delete();

            $user->forceFill([
                'nama_lengkap'   => 'Pelanggan Terhapus',
                'username'       => 'hapus-' . $user->id_user,
                'email'          => 'hapus-' . $user->id_user . '@noona.invalid',
                'no_hp'          => null,
                'password'       => Hash::make(Str::random(32)),
                'remember_token' => null,
            ])->save();
        });

        foreach ($fotoUlasan as $foto) {
            Storage::disk('public')->delete($foto);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda')->with('success', 'Akun Anda telah dihapus dan data pribadi telah dianonimkan.');
    }
}
