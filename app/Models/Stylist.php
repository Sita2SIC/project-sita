<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Stylist extends Model
{
    protected $table = 'stylist';
    protected $primaryKey = 'id_stylist';

    public const NAMA_HARI = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    protected $fillable = [
        'nama_stylist',
        'no_hp',
        'foto',
        'hari_kerja',
        'jam_mulai',
        'jam_selesai',
        'status',
    ];

    // Mengambil stylist yang berstatus aktif saja
    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    // URL foto stylist (jika belum ada foto, kembalikan null)
    public function getFotoUrlAttribute()
    {
        return $this->foto ? asset('storage/' . $this->foto) : null;
    }

    // Daftar angka hari kerja (1 Senin sampai 7 Minggu)
    public function getHariKerjaListAttribute(): array
    {
        if (! $this->hari_kerja) {
            return [];
        }

        return array_map('intval', array_filter(explode(',', $this->hari_kerja)));
    }

    // Teks ringkas hari kerja untuk tampilan admin
    public function getHariKerjaTeksAttribute(): string
    {
        $list = $this->hari_kerja_list;
        sort($list);

        return implode(', ', array_map(fn ($h) => self::NAMA_HARI[$h] ?? '', $list));
    }

    // Apakah stylist bertugas pada tanggal dan jam tertentu (format jam: HH:MM)
    public function bertugasPada($tanggal, $jam): bool
    {
        if ($this->status !== 'aktif') {
            return false;
        }

        $hariIso = Carbon::parse($tanggal)->dayOfWeekIso;
        if (! in_array($hariIso, $this->hari_kerja_list)) {
            return false;
        }

        $jamCek = substr((string) $jam, 0, 5);
        $mulai = substr((string) $this->jam_mulai, 0, 5);
        $selesai = substr((string) $this->jam_selesai, 0, 5);

        return $jamCek >= $mulai && $jamCek < $selesai;
    }

    // Relasi: satu stylist menangani banyak reservasi
    public function reservasi()
    {
        return $this->hasMany(Reservasi::class, 'id_stylist', 'id_stylist');
    }

    // Relasi: ulasan dari reservasi yang ditangani stylist ini
    public function ulasan()
    {
        return $this->hasManyThrough(
            Ulasan::class,
            Reservasi::class,
            'id_stylist',
            'id_reservasi',
            'id_stylist',
            'id_reservasi'
        );
    }
}
