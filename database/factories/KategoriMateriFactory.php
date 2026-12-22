<?php

namespace Database\Factories;

use App\Models\KategoriMateri;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KategoriMateri>
 */
class KategoriMateriFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['nama' => 'Kategori '.fake()->unique()->numberBetween(1, 99999), 'urutan' => 0];
    }
}
