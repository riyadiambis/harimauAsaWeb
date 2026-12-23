<?php

namespace App\Filament\Resources\Rantings\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RantingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('wilayah_id')
                    ->label('Cabang')
                    ->relationship('wilayah', 'nama')
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('nama')
                    ->label('Nama ranting')
                    ->required()
                    ->maxLength(255),

                TextInput::make('jadwal_latihan')
                    ->label('Jadwal latihan')
                    ->placeholder('Selasa dan Jumat, 19.30 sampai 22.00')
                    ->helperText('Tampil untuk umum. Kosongkan kalau belum tetap.')
                    ->maxLength(150),

                TextInput::make('tempat_latihan')
                    ->label('Tempat latihan')
                    ->placeholder('Halaman balai kampung Melak Ulu')
                    ->helperText('Tampil untuk umum. Jangan tulis alamat rumah orang tanpa izinnya.')
                    ->maxLength(200),

                TextInput::make('urutan')
                    ->label('Urutan tampil')
                    ->helperText('Angka kecil tampil lebih dulu.')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
