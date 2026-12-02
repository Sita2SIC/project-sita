<?php

namespace App\Console\Commands;

use App\Models\Notifikasi;
use App\Models\Reservasi;
use Illuminate\Console\Command;

class KirimPengingatReservasi extends Command
{
    // Cara menjalankan: php artisan reservasi:pengingat  (opsi --hari=2 untuk uji coba)
    protected $signature = 'reservasi:pengingat {--hari=1 : Berapa hari sebelum jadwal pengingat dikirim}';

    protected $description = 'Kirim notifikasi pengingat kepada pelanggan yang punya reservasi terkonfirmasi besok';

    public function handle(): int
    {
        $tanggal = now()->addDays((int) $this->option('hari'))->toDateString();

        $daftar = Reservasi::with('layanan')
            ->whereDate('tanggal_reservasi', $tanggal)
            ->where('status_reservasi', 'dikonfirmasi')
            ->get();

        $terkirim = 0;

        foreach ($daftar as $reservasi) {
            // Satu reservasi hanya mendapat satu pengingat
            $sudahAda = Notifikasi::where('id_reservasi', $reservasi->id_reservasi)
                ->where('judul', 'Pengingat reservasi')
                ->exists();

            if ($sudahAda) {
                continue;
            }

            Notifikasi::kirim(
                $reservasi->id_user,
                'Pengingat reservasi',
                $reservasi->layanan->nama_layanan . ' pada ' . $reservasi->tanggal_reservasi->format('d/m/Y') . ' pukul ' . substr($reservasi->jam_reservasi, 0, 5) . '. Mohon hadir 10 menit lebih awal.',
                $reservasi->id_reservasi
            );

            $terkirim++;
        }

        $this->info($terkirim . ' pengingat terkirim.');

        return self::SUCCESS;
    }
}
