<?php

namespace App\Filament\Resources\KategoriMateri;

use App\Exceptions\HapusIndukException;
use App\Filament\Concerns\SatuMenu;
use App\Filament\Resources\KategoriMateri\Pages\ListKategoriMateri;
use App\Models\KategoriMateri;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Fitur 13: pengelompokan materi jurus.
 */
class KategoriMateriResource extends Resource
{
    use SatuMenu;

    protected static ?string $model = KategoriMateri::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static string|UnitEnum|null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'kategori-materi';

    protected static ?string $modelLabel = 'kategori';

    protected static ?string $pluralModelLabel = 'kategori materi';

    protected static ?string $navigationLabel = 'Kategori materi';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->label('Nama')->required()->maxLength(100),
            TextInput::make('urutan')->label('Urutan tampil')->helperText('Angka kecil tampil lebih dulu.')->integer()->minValue(0)->maxValue(999)->default(0)->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('urutan')
            ->reorderable('urutan')
            ->modifyQueryUsing(fn ($query) => $query->withCount('materi'))
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable(),
                TextColumn::make('materi_count')->label('Jumlah materi'),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah')->modalHeading('Ubah kategori'),
                Action::make('hapus')
                    ->label('Hapus')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (KategoriMateri $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Hapus kategori ini?')
                    ->modalSubmitActionLabel('Hapus')
                    ->action(function (KategoriMateri $record): void {
                        try {
                            $record->delete();
                        } catch (HapusIndukException $e) {
                            Notification::make()->danger()->title('Kategori ini tidak bisa dihapus')->body($e->getMessage())->persistent()->send();

                            return;
                        }

                        Notification::make()->success()->title('Kategori dihapus')->send();
                    }),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada kategori')
            ->emptyStateDescription('Buat kategori dulu, misalnya "Dasar", supaya materinya bisa dikelompokkan.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ListKategoriMateri::route('/')];
    }
}
