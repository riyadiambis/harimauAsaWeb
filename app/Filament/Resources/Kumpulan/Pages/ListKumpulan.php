<?php

namespace App\Filament\Resources\Kumpulan\Pages;

use App\Filament\Resources\Kumpulan\KumpulanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKumpulan extends ListRecords
{
    protected static string $resource = KumpulanResource::class;

    protected static ?string $title = 'Kumpulan';

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Buat kumpulan')
                ->modalHeading('Buat kumpulan dana')
                ->modalDescription('Disimpan sebagai draf dulu. Anggota baru melihatnya setelah kamu menekan Tagihkan.')
                ->modalSubmitActionLabel('Simpan draf')
                ->createAnother(false)
                ->mutateDataUsing(fn (array $data): array => [...$data, 'dibuat_oleh' => auth()->id()]),
        ];
    }
}
