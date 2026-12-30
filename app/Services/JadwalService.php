<?php

namespace App\Services;

use App\Models\Reservasi;
use Carbon\Carbon;

/*
| Aturan jadwal dan validasi anti double booking.
| Dipakai oleh alur reservasi pelanggan dan form reservasi admin.
*/
class JadwalService
{
    // Satu jam hanya boleh dipakai oleh 1 reservasi yang masih aktif
    const KAPASITAS = 1;

    // Status reservasi yang dianggap memakai jadwal (yang dibatalkan tidak)
    const STATUS_AKTIF = ['menunggu', 'dikonfirmasi', 'selesai'];

    // Jam mulai yang tersedia pada tanggal tertentu.
    // Senin-Sabtu 09.00-19.00, Minggu 10.00-17.00. Reservasi terakhir 60 menit sebelum tutup.
    public static function daftarJam($tanggal): array
    {
        $hari = Carbon::parse($tanggal);

        if ($hari->isSunday()) {
            $mulai = 10;
            $akhir = 16;
        } else {
            $mulai = 9;
            $akhir = 18;
        }

        $jam = [];
        for ($i = $mulai; $i <= $akhir; $i++) {
            $jam[] = sprintf('%02d:00', $i);
        }

        return $jam;
    }

    // Daftar jam yang sudah penuh pada tanggal tertentu
    public static function jamTerisi($tanggal, $kecualiId = null): array
    {
        $query = Reservasi::where('tanggal_reservasi', $tanggal)
            ->whereIn('status_reservasi', self::STATUS_AKTIF);

        if ($kecualiId) {
            $query->where('id_reservasi', '!=', $kecualiId);
        }

        // Hitung jumlah reservasi per jam, jam yang jumlahnya sudah mencapai kapasitas dianggap penuh
        $perJam = $query->pluck('jam_reservasi')
            ->map(fn ($jam) => substr($jam, 0, 5))
            ->countBy()
            ->all();

        return array_keys(array_filter($perJam, fn ($jumlah) => $jumlah >= self::KAPASITAS));
    }

    // Daftar jam beserta statusnya: tersedia, terisi, atau lewat
    public static function daftarSlot($tanggal, $kecualiId = null): array
    {
        $terisi = self::jamTerisi($tanggal, $kecualiId);
        $hariIni = ($tanggal == now()->toDateString());
        $slot = [];

        foreach (self::daftarJam($tanggal) as $jam) {
            if ($hariIni && $jam <= now()->format('H:i')) {
                $status = 'lewat';
            } elseif (in_array($jam, $terisi)) {
                $status = 'terisi';
            } else {
                $status = 'tersedia';
            }

            $slot[] = ['jam' => $jam, 'status' => $status];
        }

        return $slot;
    }

    // Apakah tanggal ini boleh dipesan pelanggan 
    public static function tanggalBolehDipilih($tanggal): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $tanggal)) {
            return false;
        }

        try {
            $t = Carbon::createFromFormat('Y-m-d', $tanggal)->startOfDay();
        } catch (\Exception $e) {
            return false;
        }

        $batas = now()->addDays(config('salon.maks_hari_pesan'))->startOfDay();

        return $t->toDateString() === $tanggal && $t->gte(now()->startOfDay()) && $t->lte($batas);
    }

    // Cek cepat (tanpa kunci database): apakah jam ini masih tersedia untuk dipesan
    public static function slotTersedia($tanggal, $jam, $kecualiId = null): bool
    {
        foreach (self::daftarSlot($tanggal, $kecualiId) as $slot) {
            if ($slot['jam'] == $jam) {
                return $slot['status'] == 'tersedia';
            }
        }

        return false;
    }

    // Cek ulang jadwal di dalam DB::transaction(). lockForUpdate() mengunci baris yang cocok,
    // sehingga dua pelanggan yang menekan tombol bersamaan tidak bisa sama-sama lolos.
    // Mengembalikan true kalau jadwal masih kosong.
    public static function kunciDanCek($tanggal, $jam, $kecualiId = null): bool
    {
        $query = Reservasi::where('tanggal_reservasi', $tanggal)
            ->where('jam_reservasi', $jam . ':00')
            ->whereIn('status_reservasi', self::STATUS_AKTIF);

        if ($kecualiId) {
            $query->where('id_reservasi', '!=', $kecualiId);
        }

        $jumlah = $query->lockForUpdate()->get()->count();

        return $jumlah < self::KAPASITAS;
    }

    // Kode reservasi berurutan per hari, contoh: NNA-261116-003
    public static function buatKode(): string
    {
        $awalan = 'NNA-' . now()->format('ymd') . '-';
        $urut = Reservasi::where('kode_reservasi', 'like', $awalan . '%')->lockForUpdate()->get()->count() + 1;

        return $awalan . str_pad($urut, 3, '0', STR_PAD_LEFT);
    }

    // Susunan kalender satu bulan (minggu mulai Senin) untuk halaman pilih tanggal
    public static function kalender($bulan, $terpilih = null): array
    {
        $awal = Carbon::parse($bulan . '-01')->startOfMonth();
        $mulai = $awal->copy()->startOfWeek(Carbon::MONDAY);
        $selesai = $awal->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $hariIni = now()->startOfDay();
        $batas = now()->addDays(config('salon.maks_hari_pesan'))->startOfDay();

        $minggu = [];
        $hari = $mulai->copy();

        while ($hari->lte($selesai)) {
            $baris = [];

            for ($i = 0; $i < 7; $i++) {
                $baris[] = [
                    'tanggal'  => $hari->toDateString(),
                    'angka'    => $hari->day,
                    'bulanIni' => $hari->month == $awal->month,
                    'lewat'    => $hari->lt($hariIni) || $hari->gt($batas),
                    'terpilih' => $terpilih == $hari->toDateString(),
                ];
                $hari->addDay();
            }

            $minggu[] = $baris;
        }

        return $minggu;
    }
}
