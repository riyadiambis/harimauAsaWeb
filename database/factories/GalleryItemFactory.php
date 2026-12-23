<?php

namespace Database\Factories;

use App\Models\GalleryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryItem>
 */
class GalleryItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['path' => 'galeri/a.webp', 'path_thumb' => 'galeri/a-kecil.webp', 'keterangan' => 'Latihan bersama'];
    }
}
