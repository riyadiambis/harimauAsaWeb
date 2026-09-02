<?php

namespace App\Filament\Resources\RiwayatGuruBesar\Pages;

use App\Filament\Resources\RiwayatGuruBesar\RiwayatGuruBesarResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRiwayatGuruBesar extends ListRecords
{
    protected static string $resource = RiwayatGuruBesarResource::class;

    /**
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
