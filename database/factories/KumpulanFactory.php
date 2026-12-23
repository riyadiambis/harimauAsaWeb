<?php

namespace Database\Factories;

use App\Models\Kumpulan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kumpulan>
 */
class KumpulanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['nama' => 'Perlengkapan ujian', 'nominal' => 20000, 'target' => 'semua'];
    }
}
