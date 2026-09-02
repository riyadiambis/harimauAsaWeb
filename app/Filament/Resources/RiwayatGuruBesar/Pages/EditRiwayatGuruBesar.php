<?php

namespace App\Filament\Resources\RiwayatGuruBesar\Pages;

use App\Filament\Resources\RiwayatGuruBesar\RiwayatGuruBesarResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRiwayatGuruBesar extends EditRecord
{
    protected static string $resource = RiwayatGuruBesarResource::class;

    /**
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
