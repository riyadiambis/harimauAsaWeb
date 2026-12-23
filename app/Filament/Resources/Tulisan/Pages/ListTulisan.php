<?php

namespace App\Filament\Resources\Tulisan\Pages;

use App\Filament\Resources\Tulisan\TulisanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTulisan extends ListRecords
{
    protected static string $resource = TulisanResource::class;

    protected static ?string $title = 'Artikel dan pengumuman';

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tulis baru')];
    }
}
