<?php

namespace App\Services;

use App\Models\Reservasi;
use App\Models\Stylist;
use Carbon\Carbon;

/*
| Aturan jadwal, kapasitas dinamis berdasarkan stylist, dan auto-assign stylist.
| Dipakai oleh alur reservasi pelanggan dan form reservasi admin.
*/
class JadwalService
{
    // Kapasitas cadangan jika belum ada data stylist sama sekali
    const KAPASITAS = 1;

    // Status reservasi yang dianggap memakai jadwal (yang dibatalkan tidak)
    const STATUS_AKTIF = ['menunggu', 'dikonfirmasi', 'selesai'];

    // Apakah tabel stylist sudah memiliki data (jika kosong, pakai perilaku lama kapasitas 1)
    public static function adaStylist(): bool
    {
        return Stylist::exists();
    }

    // Jumlah kapasitas pada tanggal dan jam tertentu
    public static function kapasitas($tanggal, $jam): int
    {
        if (! self::adaStylist()) {
            return self::KAPASITAS;
        }

        return Stylist::aktif()
            ->get()
            ->filter(fn ($s) => $s->bertugasPada($tanggal, $jam))
            ->count();
    }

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

        $perJam = $query->pluck('jam_reservasi')
            ->map(fn ($jam) => substr($jam, 0, 5))
            ->countBy()
            ->all();

        if (! self::adaStylist()) {
            return array_keys(array_filter($perJam, fn ($jumlah) => $jumlah >= self::KAPASITAS));
        }

        $stylistAktif = Stylist::aktif()->get();
        $terisi = [];

        foreach (self::daftarJam($tanggal) as $jam) {
            $kapasitas = $stylistAktif->filter(fn ($s) => $s->bertugasPada($tanggal, $jam))->count();
            if ($kapasitas <= 0 || ($perJam[$jam] ?? 0) >= $kapasitas) {
                $terisi[] = $jam;
            }
        }

        return $terisi;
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
    public static function kunciDanCek($tanggal, $jam, $kecualiId = null): bool
    {
        $jam = substr((string) $jam, 0, 5);

        if (self::adaStylist()) {
            return self::pilihStylist($tanggal, $jam, $kecualiId) !== null;
        }

        $query = Reservasi::where('tanggal_reservasi', $tanggal)
            ->where('jam_reservasi', $jam . ':00')
            ->whereIn('status_reservasi', self::STATUS_AKTIF);

        if ($kecualiId) {
            $query->where('id_reservasi', '!=', $kecualiId);
        }

        $jumlah = $query->lockForUpdate()->get()->count();

        return $jumlah < self::KAPASITAS;
    }

    // Memilih stylist otomatis di dalam DB::transaction() dengan lockForUpdate.
    // Prioritas: stylist bertugas yang belum terpakai di jam itu, beban hari itu paling sedikit,
    // lalu id_stylist terkecil. Mengembalikan null jika penuh / tidak ada stylist bertugas.
    public static function pilihStylist($tanggal, $jam, $kecualiId = null): ?int
    {
        $jam = substr((string) $jam, 0, 5);

        $bertugas = Stylist::aktif()
            ->orderBy('id_stylist')
            ->lockForUpdate()
            ->get()
            ->filter(fn ($s) => $s->bertugasPada($tanggal, $jam));

        if ($bertugas->isEmpty()) {
            return null;
        }

        $aktifHariIni = Reservasi::where('tanggal_reservasi', $tanggal)
            ->whereIn('status_reservasi', self::STATUS_AKTIF)
            ->when($kecualiId, fn ($q) => $q->where('id_reservasi', '!=', $kecualiId))
            ->lockForUpdate()
            ->get();

        $diJamIni = $aktifHariIni->filter(fn ($r) => substr($r->jam_reservasi, 0, 5) === $jam);

        // Jika jumlah reservasi aktif di jam ini sudah mencapai jumlah stylist bertugas, jadwal penuh
        if ($diJamIni->count() >= $bertugas->count()) {
            return null;
        }

        $terpakai = $diJamIni->whereNotNull('id_stylist')->pluck('id_stylist')->all();
        $kosong = $bertugas->reject(fn ($s) => in_array($s->id_stylist, $terpakai));

        if ($kosong->isEmpty()) {
            return null;
        }

        // Hitung beban layanan masing-masing stylist pada tanggal tersebut
        $beban = $aktifHariIni->whereNotNull('id_stylist')
            ->groupBy('id_stylist')
            ->map->count();

        $terpilih = $kosong
            ->sortBy(fn ($s) => [$beban->get($s->id_stylist, 0), $s->id_stylist])
            ->first();

        return $terpilih ? $terpilih->id_stylist : null;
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
