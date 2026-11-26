<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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
}
