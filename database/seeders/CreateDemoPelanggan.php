<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\User;
use Illuminate\Database\Seeder;

class CreateDemoPelanggan extends Seeder
{
    /**
     * Data contoh untuk akun pelanggan@noona.test: satu reservasi mendatang dan dua riwayat selesai.
     */
    public function run(): void
    {
        $user = User::where('email', 'pelanggan@noona.test')->first();

        if (! $user) {
            return;
        }

        // [nama layanan, selisih hari dari hari ini, jam, status reservasi, status pembayaran]
        $data = [
            ['Facial Glow',         2,   '10:00', 'dikonfirmasi', 'dp'],
            ['Manicure & Pedicure', -8,  '13:00', 'selesai',      'lunas'],
            ['Penataan Rambut',     -15, '11:00', 'selesai',      'lunas'],
        ];

        foreach ($data as $i => $baris) {
            $layanan = Layanan::where('nama_layanan', $baris[0])->first();
            $tanggal = now()->addDays($baris[1]);

            $reservasi = Reservasi::create([
                'id_user'           => $user->id_user,
                'id_layanan'        => $layanan->id_layanan,
                'kode_reservasi'    => 'NNA-' . $tanggal->format('ymd') . '-90' . ($i + 1),
                'tanggal_reservasi' => $tanggal->toDateString(),
                'jam_reservasi'     => $baris[2],
                'status_reservasi'  => $baris[3],
            ]);

            Pembayaran::buat($reservasi->id_reservasi, $layanan->harga, $baris[4]);

            if ($baris[3] == 'dikonfirmasi') {
                Notifikasi::kirim($user->id_user, 'Reservasi Anda dikonfirmasi', $layanan->nama_layanan . ' pada ' . $tanggal->format('d/m/Y') . ' pukul ' . $baris[2] . '.', $reservasi->id_reservasi);
                Notifikasi::kirim($user->id_user, 'Pembayaran DP diterima', 'DP untuk ' . $layanan->nama_layanan . ' sudah kami terima.', $reservasi->id_reservasi);
            }
        }
    }
}
