<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat reservasi besok dikirim setiap hari pukul 18.00
Schedule::command('reservasi:pengingat')->dailyAt('18:00');

// Reservasi yang belum dibayar melewati batas waktu dibatalkan otomatis
Schedule::command('reservasi:batalkan-kedaluwarsa')->everyFifteenMinutes();
