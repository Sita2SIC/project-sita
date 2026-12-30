<?php

namespace Database\Seeders;

use App\Models\Stylist;
use Illuminate\Database\Seeder;

class CreateStylistDummy extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            [
                'nama_stylist' => 'Rani Kartika',
                'no_hp'        => '081234560001',
                'hari_kerja'   => '1,2,3,4,5,6,7',
                'jam_mulai'    => '09:00',
                'jam_selesai'  => '19:00',
                'status'       => 'aktif',
            ],
            [
                'nama_stylist' => 'Dina Melati',
                'no_hp'        => '081234560002',
                'hari_kerja'   => '1,2,3,4,5,6,7',
                'jam_mulai'    => '09:00',
                'jam_selesai'  => '19:00',
                'status'       => 'aktif',
            ],
            [
                'nama_stylist' => 'Salsa Putri',
                'no_hp'        => '081234560003',
                'hari_kerja'   => '1,2,3,4,5,6,7',
                'jam_mulai'    => '09:00',
                'jam_selesai'  => '19:00',
                'status'       => 'aktif',
            ],
        ];

        foreach ($data as $item) {
            Stylist::firstOrCreate(
                ['nama_stylist' => $item['nama_stylist']],
                $item
            );
        }
    }
}
