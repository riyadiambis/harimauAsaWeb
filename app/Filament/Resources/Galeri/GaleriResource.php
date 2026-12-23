<?php

namespace App\Filament\Resources\Galeri;

use App\Filament\Resources\Galeri\Pages\ListGaleri;
use App\Models\GalleryItem;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Fitur 11: foto kegiatan. Editor saja (GalleryItemPolicy).
 */
class GaleriResource extends Resource
{
    protected static ?string $model = GalleryItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'galeri';

    protected static ?string $modelLabel = 'foto';

    protected static ?string $pluralModelLabel = 'foto';

    protected static ?string $navigationLabel = 'Galeri';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('keterangan')->label('Keterangan')->required()->maxLength(200),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('urutan')
            ->reorderable('urutan')
            ->columns([
                ImageColumn::make('path_thumb')->label('Foto')->disk('public')->imageHeight(72),
                TextColumn::make('keterangan')->label('Keterangan')->wrap()->searchable(),
                TextColumn::make('created_at')->label('Diunggah')->date('j M Y'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah')->modalHeading('Ubah keterangan'),
                DeleteAction::make()->label('Hapus')->modalHeading('Hapus foto ini?'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada foto')
            ->emptyStateDescription('Unggah foto kegiatan. Bagian galeri di beranda baru muncul kalau sudah ada isinya.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ListGaleri::route('/')];
    }
}
