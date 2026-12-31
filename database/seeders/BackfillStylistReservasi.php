<?php

namespace Database\Seeders;

use App\Models\Reservasi;
use App\Models\Stylist;
use Illuminate\Database\Seeder;

class BackfillStylistReservasi extends Seeder
{
    /**
     * Mengisi id_stylist pada reservasi lama yang masih kosong secara bergilir (abaikan kapasitas).
     */
    public function run(): void
    {
        $stylists = Stylist::aktif()->orderBy('id_stylist')->get();

        if ($stylists->isEmpty()) {
            return;
        }

        $reservasiKosong = Reservasi::whereNull('id_stylist')
            ->orderBy('id_reservasi')
            ->get();

        foreach ($reservasiKosong as $index => $reservasi) {
            $reservasi->update([
                'id_stylist' => $stylists[$index % $stylists->count()]->id_stylist,
            ]);
        }
    }
}
