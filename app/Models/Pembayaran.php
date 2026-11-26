<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';
    protected $primaryKey = 'id_pembayaran';

    protected $fillable = [
        'id_reservasi',
        'total_bayar',
        'nominal_dp',
        'sisa_bayar',
        'jenis_pembayaran',
        'metode_pembayaran',
        'status_pembayaran',
        'bukti_pembayaran',
        'tanggal_pembayaran',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pembayaran' => 'datetime',
        ];
    }

    // Accessor: jumlah uang yang sudah diterima, dipanggil dengan $pembayaran->diterima
    // Lunas = total tagihan, DP = nominal DP, selain itu belum ada uang masuk
    public function getDiterimaAttribute()
    {
        if ($this->status_pembayaran == 'lunas') {
            return $this->total_bayar;
        }

        if ($this->status_pembayaran == 'dp') {
            return $this->nominal_dp;
        }

        return 0;
    }

    // Membuat data pembayaran baru untuk sebuah reservasi.
    // $status: belum_bayar (default), dp, atau lunas. Dipakai oleh pelanggan dan admin.
    public static function buat($idReservasi, $total, $status = 'belum_bayar')
    {
        $dp = (int) round($total * config('salon.persen_dp') / 100);

        $data = [
            'id_reservasi'      => $idReservasi,
            'total_bayar'       => $total,
            'nominal_dp'        => $dp,
            'sisa_bayar'        => $total - $dp,
            'jenis_pembayaran'  => 'dp',
            'status_pembayaran' => 'belum_bayar',
        ];

        if ($status == 'dp') {
            $data['status_pembayaran']  = 'dp';
            $data['tanggal_pembayaran'] = now();
        }

        if ($status == 'lunas') {
            $data['jenis_pembayaran']   = 'lunas';
            $data['status_pembayaran']  = 'lunas';
            $data['sisa_bayar']         = 0;
            $data['tanggal_pembayaran'] = now();
        }

        return self::create($data);
    }

    // Relasi: pembayaran milik satu reservasi
    public function reservasi()
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }
}
