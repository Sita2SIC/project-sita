<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Reservasi extends Model
{
    protected $table = 'reservasi';
    protected $primaryKey = 'id_reservasi';

    protected $fillable = [
        'id_user',
        'id_layanan',
        'id_stylist',
        'kode_reservasi',
        'tanggal_reservasi',
        'jam_reservasi',
        'catatan',
        'status_reservasi',
    ];

    // Supaya tanggal_reservasi otomatis jadi objek tanggal
    protected function casts(): array
    {
        return [
            'tanggal_reservasi' => 'date',
        ];
    }

    // Relasi: reservasi dimiliki oleh satu user
    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    // Relasi: reservasi memesan satu layanan
    public function layanan()
    {
        return $this->belongsTo(Layanan::class, 'id_layanan', 'id_layanan');
    }

    // Relasi: reservasi ditangani oleh satu stylist (bisa kosong untuk data lama)
    public function stylist()
    {
        return $this->belongsTo(Stylist::class, 'id_stylist', 'id_stylist');
    }

    // Relasi: satu reservasi punya satu pembayaran 
    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class, 'id_reservasi', 'id_reservasi');
    }

    // Relasi: satu reservasi bisa punya satu ulasan
    public function ulasan()
    {
        return $this->hasOne(Ulasan::class, 'id_reservasi', 'id_reservasi');
    }

    // Relasi: satu reservasi bisa memicu banyak notifikasi 
    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'id_reservasi', 'id_reservasi');
    }

    // Gabungan tanggal dan jam reservasi menjadi objek Carbon
    public function waktuJadwal(): Carbon
    {
        return Carbon::parse($this->tanggal_reservasi->toDateString() . ' ' . $this->jam_reservasi);
    }

    // Pelanggan hanya boleh membatalkan/mengubah jadwal jika status masih aktif dan lebih dari batas_ubah_jam
    public function bolehDiubahPelanggan(): bool
    {
        if (! in_array($this->status_reservasi, ['menunggu', 'dikonfirmasi'])) {
            return false;
        }

        return $this->waktuJadwal()->gt(now()->addHours((int) config('salon.batas_ubah_jam', 24)));
    }
}
