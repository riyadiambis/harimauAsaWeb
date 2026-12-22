<?php

namespace App\Filament\Resources\Materi\Pages;

use App\Filament\Resources\Materi\MateriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMateri extends ListRecords
{
    protected static string $resource = MateriResource::class;

    protected static ?string $title = 'Materi jurus';

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah materi')->modalHeading('Tambah materi')];
    }
}
