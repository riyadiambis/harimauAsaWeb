<?php

namespace App\Filament\Resources\Tulisan\Pages;

use App\Filament\Resources\Tulisan\TulisanResource;
use Filament\Resources\Pages\CreateRecord;

class BuatTulisan extends CreateRecord
{
    protected static string $resource = TulisanResource::class;

    protected static ?string $title = 'Tulis baru';

    protected static bool $canCreateAnother = false;

    protected function getRedirectUrl(): string
    {
        return TulisanResource::getUrl('index');
    }
}
