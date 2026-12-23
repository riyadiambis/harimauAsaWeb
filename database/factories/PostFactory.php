<?php

namespace Database\Factories;

use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tipe' => 'artikel',
            'judul' => 'Tulisan '.fake()->unique()->numberBetween(1, 99999),
            'ringkasan' => 'Ringkasan tulisan.',
            'konten' => '<p>Isi tulisan.</p>',
            'status' => 'terbit',
        ];
    }
}
