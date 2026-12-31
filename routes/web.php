<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\LayananPublikController;
use App\Http\Controllers\GaleriPublikController;
use App\Http\Controllers\LayananController;
use App\Http\Controllers\GaleriController;
use App\Http\Controllers\ReservasiPelangganController;
use App\Http\Controllers\PembayaranPelangganController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\UlasanPelangganController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\UlasanPublikController;
use App\Http\Controllers\ReservasiController;
use App\Http\Controllers\UlasanController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\StylistController;

// Halaman publik (Guest)
Route::get('/', [BerandaController::class, 'index'])->name('beranda');
Route::get('layanan', [LayananPublikController::class, 'index'])->name('layanan');
Route::get('galeri', [GaleriPublikController::class, 'index'])->name('galeri');
Route::get('ulasan', [UlasanPublikController::class, 'index'])->name('ulasan');
Route::view('tentang', 'guest.tentang')->name('tentang');

// Route login & registrasi (hanya untuk yang belum login)
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.proses');

    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.proses');

    // Lupa password (nama route password.* dibutuhkan oleh Laravel untuk email reset)
    Route::get('forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Route logout (harus sudah login)
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Notifikasi (untuk admin dan pelanggan yang sudah login)
Route::middleware('auth')->prefix('notifikasi')->name('notifikasi.')->group(function () {
    Route::get('/', [NotifikasiController::class, 'index'])->name('index');
    Route::post('baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('baca-semua');
    Route::get('{notifikasi}/buka', [NotifikasiController::class, 'buka'])->name('buka');
});

// Route khusus pelanggan
Route::middleware(['auth', 'role:pelanggan'])->prefix('pelanggan')->name('pelanggan.')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'pelanggan'])->name('dashboard');

    // Alur reservasi: 1 pilih layanan, 2 pilih jadwal, 3 konfirmasi, 4 pembayaran
    Route::get('layanan', [ReservasiPelangganController::class, 'layanan'])->name('layanan');
    Route::get('reservasi/baru/{layanan}/jadwal', [ReservasiPelangganController::class, 'jadwal'])->name('reservasi.jadwal');
    Route::get('reservasi/baru/{layanan}/konfirmasi', [ReservasiPelangganController::class, 'konfirmasi'])->name('reservasi.konfirmasi');
    Route::post('reservasi', [ReservasiPelangganController::class, 'store'])->name('reservasi.store');
    Route::get('reservasi/{reservasi}/pembayaran', [PembayaranPelangganController::class, 'form'])->name('reservasi.pembayaran');
    Route::post('reservasi/{reservasi}/pembayaran', [PembayaranPelangganController::class, 'bayar'])->name('reservasi.bayar');

    // Riwayat reservasi
    Route::get('reservasi', [ReservasiPelangganController::class, 'index'])->name('reservasi.index');
    Route::get('reservasi/{reservasi}', [ReservasiPelangganController::class, 'show'])->name('reservasi.show');
    Route::get('reservasi/{reservasi}/struk', [ReservasiPelangganController::class, 'struk'])->name('reservasi.struk');
    Route::get('reservasi/{reservasi}/ubah-jadwal', [ReservasiPelangganController::class, 'ubahJadwal'])->name('reservasi.ubah');
    Route::put('reservasi/{reservasi}/ubah-jadwal', [ReservasiPelangganController::class, 'simpanUbahJadwal'])->name('reservasi.ubah.simpan');
    Route::post('reservasi/{reservasi}/batal', [ReservasiPelangganController::class, 'batal'])->name('reservasi.batal');

    // Ulasan
    Route::get('ulasan', [UlasanPelangganController::class, 'index'])->name('ulasan.index');
    Route::get('ulasan/{reservasi}/tulis', [UlasanPelangganController::class, 'create'])->name('ulasan.create');
    Route::post('ulasan/{reservasi}', [UlasanPelangganController::class, 'store'])->name('ulasan.store');

    // Profil
    Route::get('profil', [ProfilController::class, 'index'])->name('profil');
    Route::put('profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::put('profil/password', [ProfilController::class, 'password'])->name('profil.password');
    Route::delete('profil', [ProfilController::class, 'hapus'])->name('profil.hapus');
});

// Route khusus admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', [DashboardController::class, 'admin'])->name('dashboard');

    // CRUD layanan, stylist, dan galeri
    Route::resource('layanan', LayananController::class)->except('show');
    Route::resource('stylist', StylistController::class)->except('show');
    Route::resource('galeri', GaleriController::class)->except('show');

    // Kelola reservasi (CRUD) dan aksi verifikasi pembayaran
    Route::get('reservasi/slot', [ReservasiController::class, 'slot'])->name('reservasi.slot');
    Route::resource('reservasi', ReservasiController::class);
    Route::post('reservasi/{reservasi}/konfirmasi-pembayaran', [ReservasiController::class, 'konfirmasiPembayaran'])->name('reservasi.konfirmasi-pembayaran');
    Route::post('reservasi/{reservasi}/tolak-pembayaran', [ReservasiController::class, 'tolakPembayaran'])->name('reservasi.tolak-pembayaran');
    Route::post('reservasi/{reservasi}/pelunasan', [ReservasiController::class, 'pelunasan'])->name('reservasi.pelunasan');
    Route::get('reservasi/{reservasi}/struk', [ReservasiController::class, 'struk'])->name('reservasi.struk');
    Route::post('reservasi/{reservasi}/selesai', [ReservasiController::class, 'selesai'])->name('reservasi.selesai');
    Route::post('reservasi/{reservasi}/batal', [ReservasiController::class, 'batal'])->name('reservasi.batal');

    // Moderasi ulasan
    Route::get('ulasan', [UlasanController::class, 'index'])->name('ulasan.index');
    Route::patch('ulasan/{ulasan}/status', [UlasanController::class, 'status'])->name('ulasan.status');
    Route::delete('ulasan/{ulasan}', [UlasanController::class, 'destroy'])->name('ulasan.destroy');

    // Data pelanggan
    Route::get('pelanggan', [PelangganController::class, 'index'])->name('pelanggan.index');

    // Laporan
    Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
});
