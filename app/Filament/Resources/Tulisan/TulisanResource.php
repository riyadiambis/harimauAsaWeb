<?php

namespace App\Filament\Resources\Tulisan;

use App\Filament\Resources\Tulisan\Pages\BuatTulisan;
use App\Filament\Resources\Tulisan\Pages\ListTulisan;
use App\Filament\Resources\Tulisan\Pages\UbahTulisan;
use App\Models\Post;
use App\Rules\GambarAsli;
use App\Support\GambarPublik;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use UnitEnum;

/**
 * Fitur 10: artikel dan pengumuman. Editor saja (PostPolicy).
 */
class TulisanResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Konten';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'konten';

    protected static ?string $modelLabel = 'tulisan';

    protected static ?string $pluralModelLabel = 'tulisan';

    protected static ?string $navigationLabel = 'Kabar';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Isi')->columnSpan(['default' => 3, 'xl' => 2])->schema([
                TextInput::make('judul')->label('Judul')->required()->maxLength(150),
                Textarea::make('ringkasan')->label('Ringkasan')->helperText('Satu atau dua kalimat, tampil di daftar kabar.')->rows(2)->maxLength(300),
                RichEditor::make('konten')
                    ->label('Isi tulisan')
                    ->helperText('Jangan memuat kode angka, kode bentuk, atau isi sumpah warga.')
                    ->toolbarButtons([['bold', 'italic', 'link'], ['h2', 'h3', 'blockquote'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                    ->required()
                    ->maxLength(100_000),
            ]),

            Section::make('Penerbitan')->columnSpan(['default' => 3, 'xl' => 1])->schema([
                Select::make('tipe')
                    ->label('Jenis')
                    ->options(['artikel' => 'Artikel', 'pengumuman' => 'Pengumuman'])
                    ->default('artikel')
                    ->required()
                    ->native(false)
                    ->live(),
                Select::make('status')
                    ->label('Status')
                    ->options(['draft' => 'Draf, belum tampil', 'terbit' => 'Terbitkan'])
                    ->default('draft')
                    ->required()
                    ->native(false),
                Select::make('visibilitas')
                    ->label('Siapa yang bisa membaca')
                    ->options(['publik' => 'Semua orang', 'anggota' => 'Anggota yang sudah masuk'])
                    ->default('publik')
                    ->required()
                    ->native(false),
                Toggle::make('penting')
                    ->label('Tandai penting')
                    ->visible(fn (Get $get): bool => $get('tipe') === 'pengumuman'),
                DatePicker::make('expired_at')
                    ->label('Berlaku sampai')
                    ->helperText('Hilang sendiri sesudah tanggal ini. Kosongkan kalau tidak ada batasnya.')
                    ->visible(fn (Get $get): bool => $get('tipe') === 'pengumuman'),
                FileUpload::make('cover_path')
                    ->label('Gambar sampul')
                    ->helperText('JPEG, PNG, atau WebP, maksimal 4 MB. Dikecilkan sendiri.')
                    ->image()
                    ->disk('public')
                    ->maxSize(4096)
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->rules([new GambarAsli])
                    ->saveUploadedFileUsing(fn (TemporaryUploadedFile $file): string => GambarPublik::simpan($file, 'tulisan', 1400)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('judul')->label('Judul')->searchable()->wrap(),
                TextColumn::make('tipe')->label('Jenis')->formatStateUsing(fn (string $state): string => ucfirst($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'terbit' ? 'Terbit' : 'Draf')
                    ->color(fn (string $state): string => $state === 'terbit' ? 'success' : 'gray'),
                TextColumn::make('visibilitas')
                    ->label('Pembaca')
                    ->formatStateUsing(fn (string $state): string => $state === 'publik' ? 'Semua orang' : 'Anggota'),
                TextColumn::make('published_at')->label('Terbit')->date('j M Y')->placeholder('Belum')->sortable(),
            ])
            ->filters([
                SelectFilter::make('tipe')->label('Jenis')->options(['artikel' => 'Artikel', 'pengumuman' => 'Pengumuman']),
                SelectFilter::make('status')->label('Status')->options(['draft' => 'Draf', 'terbit' => 'Terbit']),
            ])
            ->recordActions([
                Action::make('buka')
                    ->label('Buka')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->visible(fn (Post $record): bool => $record->status === 'terbit')
                    ->url(fn (Post $record): string => $record->alamat(), shouldOpenInNewTab: true),
                EditAction::make()->label('Ubah'),
                DeleteAction::make()->label('Hapus')->modalHeading('Hapus tulisan ini?'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada tulisan')
            ->emptyStateDescription('Tulis kabar kegiatan atau pengumuman untuk anggota.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListTulisan::route('/'),
            'create' => BuatTulisan::route('/buat'),
            'edit' => UbahTulisan::route('/{record}/ubah'),
        ];
    }
}
