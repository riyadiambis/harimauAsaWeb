<?php

namespace App\Filament\Resources\RiwayatGuruBesar\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RiwayatGuruBesarTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('urutan')
            ->columns([
                ImageColumn::make('foto')
                    ->label('Foto')
                    ->disk('public')
                    ->circular()
                    ->defaultImageUrl(null),

                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tahun_mulai')
                    ->label('Mulai')
                    ->fontFamily(FontFamily::Mono)
                    ->sortable(),

                // Null berarti masih menjabat, bukan data yang belum diisi.
                TextColumn::make('tahun_selesai')
                    ->label('Selesai')
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('Masih menjabat')
                    ->sortable(),

                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(60)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('urutan')
                    ->label('Urutan')
                    ->fontFamily(FontFamily::Mono)
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->tooltip('Ubah'),

                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Hapus'),
            ])
            ->emptyStateHeading('Belum ada riwayat Guru Besar');
    }
}
