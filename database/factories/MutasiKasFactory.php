<?php

namespace Database\Factories;

use App\Models\MutasiKas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MutasiKas>
 */
class MutasiKasFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => 'masuk',
            'kategori' => 'donasi',
            'nominal' => 50000,
            'tanggal' => today(),
            'keterangan' => 'Donasi latihan bersama',
        ];
    }
}
