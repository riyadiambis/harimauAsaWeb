<?php

namespace Database\Factories;

use App\Models\KategoriMateri;
use App\Models\Materi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Materi>
 */
class MateriFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kategori_id' => KategoriMateri::factory(),
            'judul' => 'Jurus '.fake()->unique()->numberBetween(1, 99999),
            'youtube_id' => 'abcDEF12345',
            'terbit' => true,
        ];
    }
}
