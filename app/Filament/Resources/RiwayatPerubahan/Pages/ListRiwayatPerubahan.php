<?php

namespace App\Filament\Resources\RiwayatPerubahan\Pages;

use App\Filament\Resources\RiwayatPerubahan\RiwayatPerubahanResource;
use Filament\Resources\Pages\ListRecords;

class ListRiwayatPerubahan extends ListRecords
{
    protected static string $resource = RiwayatPerubahanResource::class;

    protected static ?string $title = 'Riwayat perubahan';
}
