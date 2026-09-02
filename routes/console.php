<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fitur 03 — penerbitan tagihan kas bulanan.
// Tanggal 1, 00:05 WITA. Zona waktu eksplisit supaya tidak bergantung pada
// nilai bawaan konfigurasi (C-14).
Schedule::command('kas:terbitkan-tagihan')
    ->monthlyOn(1, '00:05')
    ->timezone('Asia/Makassar');
