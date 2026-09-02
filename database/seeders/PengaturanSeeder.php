<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PengaturanSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Tiga baris awal `settings`. Nilai denda dan panjang jendela kode unik
     * menyusul di fitur 04 dan 05.
     *
     * @var array<string, int>
     */
    public const AWAL = [
        'nominal_iuran' => 5000,
        'tanggal_buka' => 1,
        'tanggal_tutup' => 5,
    ];

    /**
     * MEMULIHKAN, bukan melengkapi: nilai yang terlanjur diubah kembali ke
     * keadaan awal, sama seperti seeder akun uji.
     */
    public function run(): void
    {
        foreach (self::AWAL as $kunci => $nilai) {
            Setting::updateOrCreate(['setting_key' => $kunci], ['value' => $nilai]);
        }
    }
}
