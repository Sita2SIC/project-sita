<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_user',
        'id_reservasi',
        'judul',
        'pesan',
        'status',
    ];

    // Mengirim notifikasi ke satu user. 
    public static function kirim($idUser, $judul, $pesan, $idReservasi = null)
    {
        return self::create([
            'id_user'      => $idUser,
            'id_reservasi' => $idReservasi,
            'judul'        => $judul,
            'pesan'        => $pesan,
            'status'       => 'belum_dibaca',
        ]);
    }

    // Mengirim notifikasi ke semua admin
    public static function kirimKeAdmin($judul, $pesan, $idReservasi = null)
    {
        foreach (User::where('role', 'admin')->get() as $admin) {
            self::kirim($admin->id_user, $judul, $pesan, $idReservasi);
        }
    }

    // untuk menghitung notifikasi yang belum dibaca (angka di ikon lonceng)
    public function scopeBelumDibaca($query)
    {
        return $query->where('status', 'belum_dibaca');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }
}
