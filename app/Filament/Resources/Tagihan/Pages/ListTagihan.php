<?php

namespace App\Filament\Resources\Tagihan\Pages;

use App\Filament\Resources\Tagihan\TagihanResource;
use Filament\Resources\Pages\ListRecords;

class ListTagihan extends ListRecords
{
    protected static string $resource = TagihanResource::class;

    /** Sentence case, sama seperti label menunya. */
    protected static ?string $title = 'Tagihan';

    /**
     * Tanpa aksi kepala halaman: tagihan lahir dari perintah terjadwal, tidak
     * pernah diketik pengurus (BAGIAN 3 fitur 03 baca saja).
     *
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [];
    }
}
