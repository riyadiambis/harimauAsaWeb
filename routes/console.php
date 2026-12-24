<?php

use App\Models\Setting;
use App\Support\HakJabatan;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Semua jadwal menyebut zona waktunya sendiri supaya tidak bergantung pada nilai
// bawaan konfigurasi (C-14), dan semuanya aman dijalankan berulang (BR-4).

// BR-27: setiap hari, bukan hanya tanggal 1. Kalau server mati tanggal 1,
// tagihannya terbit sendiri begitu server menyala lagi.
Schedule::command('kas:terbitkan-tagihan')
    ->when(fn (): bool => Setting::sudahMulaiMenagih())
    ->dailyAt('00:05')
    ->timezone('Asia/Makassar');

// BR-25: sesudah penerbitan, supaya tagihan yang baru ditambal ikut dihitung.
Schedule::command('kas:terapkan-denda')
    ->dailyAt('00:10')
    ->timezone('Asia/Makassar');

// BR-54: serah terima jabatan yang berakhir kemarin.
Schedule::call(fn () => HakJabatan::sinkronkan())
    ->name('hak-jabatan')
    ->dailyAt('00:02')
    ->timezone('Asia/Makassar');

Schedule::command('kas:periksa-qris')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->timezone('Asia/Makassar');

Schedule::command('kas:lepas-kode')
    ->everyTenMinutes()
    ->timezone('Asia/Makassar');

// BR-40: hari mana saja yang diingatkan diputuskan perintahnya.
Schedule::command('kas:pengingat')
    ->dailyAt('08:00')
    ->timezone('Asia/Makassar');
