<?php

// Pengaturan khusus aplikasi Noona Salon. Dipanggil dengan config('salon.persen_dp') dan sejenisnya.
return [

    'nama' => 'Noona Salon by Cortis',

    // Persentase DP dari total layanan
    'persen_dp' => 50,

    // Tujuan pembayaran yang ditampilkan di halaman pembayaran
    'rekening' => [
        'bank'      => 'Bank BCA',
        'atas_nama' => 'Noona Salon',
        'nomor'     => '123 456 7890',
    ],
    'ewallet' => 'GoPay, OVO, DANA, ShopeePay',

    // Batas pesan: maksimal berapa hari ke depan
    'maks_hari_pesan' => 60,
];
