<?php

namespace App\Filament\Resources\Kumpulan;

use App\Filament\Resources\Kumpulan\Pages\ListKumpulan;
use App\Filament\Resources\Verifikasi\VerifikasiResource;
use App\Models\Kumpulan;
use App\Models\Member;
use App\Support\Kas\PenerbitKumpulan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Fitur 08. Hak aksesnya KumpulanPolicy, aturannya di PenerbitKumpulan dan model.
 */
class KumpulanResource extends Resource
{
    protected static ?string $model = Kumpulan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Kas';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'kumpulan';

    protected static ?string $modelLabel = 'kumpulan';

    protected static ?string $pluralModelLabel = 'kumpulan';

    protected static ?string $navigationLabel = 'Kumpulan';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('nama')->label('Untuk apa')->placeholder('Perlengkapan ujian')->required()->maxLength(100),
            Textarea::make('deskripsi')->label('Keterangan')->helperText('Dibaca anggota. Tulis uangnya dipakai untuk apa.')->rows(3)->maxLength(500),
            TextInput::make('nominal')->label('Jumlah per orang')->prefix('Rp')->integer()->minValue(1)->maxValue(100_000_000)->required(),
            Select::make('target')->label('Siapa yang ditagih')->options(Kumpulan::LABEL_TARGET)->default('semua')->required()->native(false)->live(),
            Select::make('peserta')
                ->label('Orangnya')
                ->multiple()
                ->searchable()
                ->visible(fn (Get $get): bool => $get('target') === 'pilih')
                ->required()
                ->options(fn (): array => Member::where('status', 'aktif')->with('user')->get()
                    ->filter(fn (Member $m): bool => $m->user !== null)
                    ->sortBy('user.nama')
                    ->mapWithKeys(fn (Member $m): array => [$m->user_id => $m->user->nama])
                    ->all()),
            DatePicker::make('tanggal_tutup')->label('Dibayar paling lambat')->helperText('Boleh dikosongkan. Tidak ada denda untuk kumpulan.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query
                ->withCount([
                    'invoices as ditagih' => fn ($q) => $q->where('status', '!=', 'dibatalkan'),
                    'invoices as lunas' => fn ($q) => $q->where('status', 'lunas'),
                ])
                ->withSum(['invoices as terkumpul' => fn ($q) => $q->where('status', 'lunas')], 'nominal_tagihan'))
            ->columns([
                TextColumn::make('nama')->label('Untuk apa')->searchable()->wrap(),
                TextColumn::make('nominal')->label('Per orang')->fontFamily(FontFamily::Mono)->money('IDR', locale: 'id', decimalPlaces: 0),
                TextColumn::make('target')->label('Yang ditagih')->formatStateUsing(fn (string $state): string => Kumpulan::LABEL_TARGET[$state] ?? $state)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lunas')->label('Sudah bayar')->formatStateUsing(fn (int $state, Kumpulan $record): string => "{$state} dari {$record->ditagih}"),
                TextColumn::make('terkumpul')->label('Terkumpul')->fontFamily(FontFamily::Mono)->money('IDR', locale: 'id', decimalPlaces: 0)->placeholder('Rp0'),
                TextColumn::make('tanggal_tutup')->label('Batas bayar')->date('j M Y')->placeholder('Tidak ada'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Kumpulan::LABEL_STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => ['draft' => 'warning', 'aktif' => 'success'][$state] ?? 'gray'),
            ])
            ->recordActions([
                Action::make('tagihkan')
                    ->label(fn (Kumpulan $record): string => $record->status === 'draft' ? 'Tagihkan' : 'Tagih yang baru')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->visible(fn (Kumpulan $record): bool => auth()->user()?->can('jalankan', $record) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Kumpulan $record): string => 'Tagihkan '.$record->nama.'?')
                    ->modalDescription(fn (Kumpulan $record): string => 'Rp'.number_format($record->nominal, 0, ',', '.').' untuk '
                        .app(PenerbitKumpulan::class)->penerima($record)->diff($record->invoices()->withTrashed()->pluck('user_id'))->count()
                        .' orang. Setelah ini jumlahnya tidak bisa diubah.')
                    ->modalSubmitActionLabel('Tagihkan')
                    ->action(function (Kumpulan $record): void {
                        $baru = 0;

                        VerifikasiResource::jalankan(
                            function () use ($record, &$baru): void {
                                $baru = app(PenerbitKumpulan::class)->tagihkan($record);
                            },
                            'Sudah ditagihkan',
                            fn (): string => $baru === 0 ? 'Tidak ada orang baru. Semua sudah punya tagihannya.' : "{$baru} orang mendapat tagihan.",
                        );
                    }),

                EditAction::make()->label('Ubah')->visible(fn (Kumpulan $record): bool => auth()->user()?->can('update', $record) ?? false),

                ActionGroup::make([
                    Action::make('tutup')
                        ->label('Tutup')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->color('gray')
                        ->visible(fn (Kumpulan $record): bool => $record->status === 'aktif' && (auth()->user()?->can('jalankan', $record) ?? false))
                        ->requiresConfirmation()
                        ->modalHeading('Tutup kumpulan ini?')
                        ->modalDescription('Tidak ada orang baru yang ditagih. Yang belum membayar tetap bisa membayar.')
                        ->modalSubmitActionLabel('Tutup')
                        ->modalCancelActionLabel('Kembali')
                        ->action(fn (Kumpulan $record) => VerifikasiResource::jalankan(
                            fn () => app(PenerbitKumpulan::class)->tutup($record),
                            'Kumpulan ditutup',
                            'Tagihan yang sudah ada tetap utuh.',
                        )),

                    Action::make('batalkan')
                        ->label('Batalkan')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->visible(fn (Kumpulan $record): bool => $record->status === 'aktif' && (auth()->user()?->can('jalankan', $record) ?? false))
                        ->modalHeading('Batalkan kumpulan ini?')
                        ->modalDescription('Untuk acara yang tidak jadi. Tagihan yang belum dibayar gugur. Yang sudah lunas tidak berubah: kalau uangnya dikembalikan, catat di Buku kas.')
                        ->modalSubmitActionLabel('Batalkan kumpulan')
                        ->modalCancelActionLabel('Kembali')
                        ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(500)->rows(2)])
                        ->action(function (Kumpulan $record, array $data): void {
                            $lunas = 0;

                            VerifikasiResource::jalankan(
                                function () use ($record, $data, &$lunas): void {
                                    $lunas = app(PenerbitKumpulan::class)->batalkan($record, $data['alasan']);
                                },
                                'Kumpulan dibatalkan',
                                fn (): string => $lunas === 0 ? 'Semua tagihannya gugur.' : "{$lunas} orang sudah telanjur membayar. Catat pengembaliannya di Buku kas.",
                            );
                        }),

                    DeleteAction::make()->label('Hapus')->visible(fn (Kumpulan $record): bool => auth()->user()?->can('delete', $record) ?? false),
                ])->label('Lainnya')->button()->color('gray'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada kumpulan')
            ->emptyStateDescription('Untuk dana di luar kas bulanan, misalnya perlengkapan ujian atau bakti sosial.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ListKumpulan::route('/')];
    }
}
