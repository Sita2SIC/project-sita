<?php

namespace App\Console\Commands;

use App\Models\Notifikasi;
use App\Models\Reservasi;
use Illuminate\Console\Command;

class BatalkanReservasiKedaluwarsa extends Command
{
    protected $signature = 'reservasi:batalkan-kedaluwarsa';

    protected $description = 'Batalkan reservasi yang belum dibayar melewati batas waktu supaya jadwalnya terbuka kembali';

    public function handle(): int
    {
        $batas = now()->subHours(config('salon.batas_bayar_jam'));

        $daftar = Reservasi::with('layanan')
            ->where('status_reservasi', 'menunggu')
            ->where('created_at', '<', $batas)
            ->whereHas('pembayaran', function ($query) {
                $query->where('status_pembayaran', 'belum_bayar');
            })
            ->get();

        foreach ($daftar as $reservasi) {
            $reservasi->update(['status_reservasi' => 'dibatalkan']);

            Notifikasi::kirim(
                $reservasi->id_user,
                'Reservasi dibatalkan',
                'Reservasi ' . $reservasi->kode_reservasi . ' dibatalkan otomatis karena belum dibayar dalam ' . config('salon.batas_bayar_jam') . ' jam.',
                $reservasi->id_reservasi
            );
        }

        $this->info($daftar->count() . ' reservasi dibatalkan.');

        return self::SUCCESS;
    }
}
