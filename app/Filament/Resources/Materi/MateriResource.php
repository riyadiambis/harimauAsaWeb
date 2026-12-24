<?php

namespace App\Filament\Resources\Materi;

use App\Filament\Concerns\SatuMenu;
use App\Filament\Resources\Materi\Pages\ListMateri;
use App\Models\Materi;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Fitur 13: pustaka video jurus. Dikelola Guru Besar, Sekben, dan Admin.
 * Yang boleh menontonnya hanya Warga (BR-20), ditegakkan di halaman anggota.
 */
class MateriResource extends Resource
{
    use SatuMenu;

    protected static ?string $model = Materi::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Latihan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'materi';

    protected static ?string $modelLabel = 'materi';

    protected static ?string $pluralModelLabel = 'materi';

    protected static ?string $navigationLabel = 'Materi jurus';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('judul')->label('Judul')->required()->maxLength(150),

            Select::make('kategori_id')
                ->label('Kategori')
                ->relationship('kategori', 'nama')
                ->required()
                ->preload()
                ->native(false),

            TextInput::make('youtube_id')
                ->label('Tautan YouTube')
                ->helperText('Tempel tautannya apa adanya. Pastikan videonya "Tidak publik" (unlisted), bukan "Publik".')
                ->required()
                ->maxLength(300)
                ->rules([
                    fn (): Closure => function (string $atribut, mixed $nilai, Closure $gagal): void {
                        if (Materi::idYoutube($nilai) === null) {
                            $gagal('Tautan YouTube-nya tidak dikenali.');
                        }
                    },
                ])
                ->dehydrateStateUsing(fn (?string $state): ?string => Materi::idYoutube($state)),

            Textarea::make('deskripsi')->label('Keterangan')->rows(4)->maxLength(3000),

            TextInput::make('urutan')->label('Urutan tampil')->integer()->minValue(0)->maxValue(999)->default(0)->required(),

            Toggle::make('terbit')->label('Tampilkan ke Warga')->helperText('Matikan selama masih disiapkan.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('urutan')
            ->modifyQueryUsing(fn ($query) => $query->with('kategori'))
            ->columns([
                TextColumn::make('judul')->label('Judul')->searchable()->wrap(),
                TextColumn::make('kategori.nama')->label('Kategori')->sortable(),
                ToggleColumn::make('terbit')->label('Tampil ke Warga'),
                TextColumn::make('updated_at')->label('Diperbarui')->date('j M Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('kategori_id')->label('Kategori')->relationship('kategori', 'nama'),
            ])
            ->recordActions([
                Action::make('tonton')
                    ->label('Tonton')
                    ->icon(Heroicon::OutlinedPlay)
                    ->color('gray')
                    ->url(fn (Materi $record): string => 'https://www.youtube.com/watch?v='.$record->youtube_id, shouldOpenInNewTab: true),
                EditAction::make()->label('Ubah')->modalHeading('Ubah materi'),
                DeleteAction::make()->label('Hapus')->modalHeading('Hapus materi ini?'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada materi')
            ->emptyStateDescription('Unggah videonya ke YouTube sebagai unlisted, lalu tempel tautannya di sini.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ListMateri::route('/')];
    }
}
