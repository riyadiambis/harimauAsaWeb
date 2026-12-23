<?php

namespace App\Filament\Resources\Verifikasi\Pages;

use App\Filament\Resources\Verifikasi\VerifikasiResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListVerifikasi extends ListRecords
{
    protected static string $resource = VerifikasiResource::class;

    protected static ?string $title = 'Verifikasi pembayaran';

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'menunggu' => Tab::make('Perlu diperiksa')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'menunggu')),
            'disetujui' => Tab::make('Disetujui')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', 'disetujui')),
            'ditolak' => Tab::make('Ditolak dan dibatalkan')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', ['ditolak', 'dibatalkan'])),
        ];
    }
}
