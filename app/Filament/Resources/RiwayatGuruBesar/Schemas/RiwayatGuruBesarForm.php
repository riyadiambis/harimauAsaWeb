<?php

namespace App\Filament\Resources\RiwayatGuruBesar\Schemas;

use App\Rules\GambarAsli;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class RiwayatGuruBesarForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')
                ->label('Nama')
                ->required()
                ->maxLength(255),

            TextInput::make('tahun_mulai')
                ->label('Tahun mulai')
                ->required()
                ->numeric()
                ->minValue(1900)
                ->maxValue(2200),

            TextInput::make('tahun_selesai')
                ->label('Tahun selesai')
                ->helperText('Kosongkan kalau beliau masih menjabat.')
                ->numeric()
                ->minValue(1900)
                ->maxValue(2200)
                ->gte('tahun_mulai'),

            FileUpload::make('foto')
                ->label('Foto')
                ->image()
                ->disk('public')
                ->directory('guru-besar')
                ->maxSize(4096)
                // acceptedFileTypes hanya menyaring dialog berkas di browser.
                // Yang menegakkan PRD 12 adalah GambarAsli, yang membaca isi
                // berkasnya — lihat komentar di kelas itu soal kenapa
                // `mimetypes` tidak cukup.
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->rules([new GambarAsli])
                // TODO: PRD 12 juga meminta gambar dikompres jadi WebP dua
                // ukuran (asli maks 1600px, thumbnail 400px). Butuh
                // intervention/image yang belum terpasang, dan berlaku untuk
                // semua unggahan — bukan cuma foto ini. Dikerjakan tersendiri.
                ->helperText('JPEG, PNG, atau WebP. Maksimal 4 MB.'),

            Textarea::make('keterangan')
                ->label('Keterangan')
                ->rows(4)
                ->maxLength(2000),

            TextInput::make('urutan')
                ->label('Urutan tampil')
                ->helperText('Angka kecil tampil lebih dulu.')
                ->required()
                ->numeric()
                ->default(0),
        ]);
    }
}
