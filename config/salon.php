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
    // Tujuan pembayaran e-wallet: satu nomor yang sama untuk semua aplikasi yang disebut
    'ewallet' => [
        'nomor'     => '081234567890',
        'atas_nama' => 'Noona Salon',
        'aplikasi'  => 'GoPay, OVO, DANA, ShopeePay',
    ],

    // Gambar QRIS salon. Simpan filenya di public/images/qris.jpg
    'qris_gambar' => 'images/qris.jpg',

    // Batas pesan: maksimal berapa hari ke depan
    'maks_hari_pesan' => 60,

    // Reservasi yang belum dibayar dibatalkan otomatis setelah sekian jam
    'batas_bayar_jam' => 2,

    // Batas waktu pelanggan boleh membatalkan atau mengubah jadwal (jam sebelum jadwal)
    'batas_ubah_jam' => 24,
];
