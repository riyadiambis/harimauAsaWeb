<?php

namespace App\Filament\Resources\Tulisan\Pages;

use App\Filament\Resources\Tulisan\TulisanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class UbahTulisan extends EditRecord
{
    protected static string $resource = TulisanResource::class;

    protected static ?string $title = 'Ubah tulisan';

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->label('Hapus')->modalHeading('Hapus tulisan ini?')];
    }

    protected function getRedirectUrl(): string
    {
        return TulisanResource::getUrl('index');
    }
}
