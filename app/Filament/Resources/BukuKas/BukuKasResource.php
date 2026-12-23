<?php

namespace App\Filament\Resources\BukuKas;

use App\Filament\Resources\BukuKas\Pages\ListBukuKas;
use App\Filament\Resources\Verifikasi\VerifikasiResource;
use App\Models\MutasiKas;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * BR-28: uang masuk dan keluar kantong di luar pembayaran tagihan.
 *
 * Sekben menulis, Guru Besar membaca (MutasiKasPolicy).
 */
class BukuKasResource extends Resource
{
    protected static ?string $model = MutasiKas::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Kas';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'buku-kas';

    protected static ?string $modelLabel = 'catatan kas';

    protected static ?string $pluralModelLabel = 'catatan kas';

    protected static ?string $navigationLabel = 'Buku kas';

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort(fn ($query) => $query->orderByDesc('tanggal')->orderByDesc('id'))
            ->modifyQueryUsing(fn ($query) => $query->with(['pencatat', 'yangMengetahui']))
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('j M Y')->sortable(),
                TextColumn::make('kategori')
                    ->label('Jenis')
                    ->formatStateUsing(fn (string $state): string => MutasiKas::LABEL_KATEGORI[$state] ?? $state),
                TextColumn::make('keterangan')->label('Keterangan')->wrap()->searchable(),
                TextColumn::make('masuk')
                    ->label('Masuk')
                    ->fontFamily(FontFamily::Mono)
                    ->color('success')
                    ->getStateUsing(fn (MutasiKas $record): ?int => $record->jenis === 'masuk' ? $record->nominal : null)
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                TextColumn::make('keluar')
                    ->label('Keluar')
                    ->fontFamily(FontFamily::Mono)
                    ->color('danger')
                    ->getStateUsing(fn (MutasiKas $record): ?int => $record->jenis === 'keluar' ? $record->nominal : null)
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                TextColumn::make('pencatat.nama')->label('Dicatat')->toggleable(),
                TextColumn::make('yangMengetahui.nama')->label('Diketahui')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('kategori')->label('Jenis')->options(MutasiKas::LABEL_KATEGORI),
            ])
            ->recordActions([
                Action::make('nota')
                    ->label('Lihat nota')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->color('gray')
                    ->visible(fn (MutasiKas $record): bool => $record->bukti_path !== null)
                    ->url(fn (MutasiKas $record): string => route('kas.nota', $record), shouldOpenInNewTab: true),

                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (MutasiKas $record): bool => auth()->user()?->can('delete', $record) ?? false)
                    ->modalHeading('Batalkan catatan ini?')
                    ->modalDescription('Catatannya hilang dari buku kas dan saldonya dihitung ulang. Jejaknya tetap ada di riwayat perubahan.')
                    ->modalSubmitActionLabel('Batalkan catatan')
                    ->modalCancelActionLabel('Kembali')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(500)->rows(2),
                    ])
                    ->action(fn (MutasiKas $record, array $data) => VerifikasiResource::jalankan(
                        fn () => $record->batalkan($data['alasan']),
                        'Catatan dibatalkan',
                        'Saldo sudah dihitung ulang.',
                    )),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada catatan')
            ->emptyStateDescription('Mulai dengan mencatat saldo awal kantong. Pembayaran iuran masuk hitungan sendiri, tidak perlu dicatat di sini.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ListBukuKas::route('/')];
    }
}
