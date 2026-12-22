<?php

namespace App\Filament\Resources\KategoriMateri\Pages;

use App\Filament\Resources\KategoriMateri\KategoriMateriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKategoriMateri extends ListRecords
{
    protected static string $resource = KategoriMateriResource::class;

    protected static ?string $title = 'Kategori materi';

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat kategori')->modalHeading('Buat kategori')];
    }
}
