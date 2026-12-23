<?php

namespace App\Filament\Resources\Verifikasi;

use App\Exceptions\KasException;
use App\Filament\Resources\Verifikasi\Pages\ListVerifikasi;
use App\Models\Payment;
use App\Support\Kas\Pembayaran;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use UnitEnum;

/**
 * Fitur 06: antrean bukti pembayaran. Hak aksesnya PaymentPolicy, Sekben saja.
 *
 * Keputusannya dikerjakan App\Support\Kas\Pembayaran. Di sini hanya tampilan dan
 * formulirnya, supaya aturan uang tidak tertulis di dua tempat.
 */
class VerifikasiResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Kas';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'verifikasi';

    protected static ?string $modelLabel = 'pembayaran';

    protected static ?string $pluralModelLabel = 'pembayaran';

    protected static ?string $navigationLabel = 'Verifikasi';

    public static function getNavigationBadge(): ?string
    {
        $jumlah = Payment::where('status', 'menunggu')->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            // Yang paling lama menunggu diperiksa lebih dulu.
            ->defaultSort('created_at')
            ->modifyQueryUsing(fn ($query) => $query->with(['invoice.user', 'invoice.period', 'invoice.kumpulan', 'pemeriksa']))
            ->columns([
                TextColumn::make('invoice.user.nama')->label('Nama')->searchable(),
                TextColumn::make('periode')
                    ->label('Untuk')
                    ->getStateUsing(fn (Payment $record): ?string => $record->invoice?->labelUntuk()),
                TextColumn::make('metode')
                    ->label('Cara bayar')
                    ->formatStateUsing(fn (string $state): string => Payment::LABEL_METODE[$state] ?? $state),
                TextColumn::make('nominal_diharapkan')
                    ->label('Seharusnya')
                    ->fontFamily(FontFamily::Mono)
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                TextColumn::make('nominal_diterima')
                    ->label('Diterima')
                    ->fontFamily(FontFamily::Mono)
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->placeholder('Belum diperiksa')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Payment::LABEL_STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'menunggu' => 'warning',
                        'disetujui' => 'success',
                        default => 'danger',
                    })
                    // Tab di atas tabel sudah menyebutkannya.
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->dateTime('j M Y, H:i')
                    ->sortable(),
                TextColumn::make('pemeriksa.nama')->label('Diperiksa')->placeholder('Belum')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('catatan')->label('Catatan')->limit(40)->placeholder('Tidak ada')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('periksa')
                    ->label('Periksa')
                    ->icon(Heroicon::OutlinedMagnifyingGlass)
                    ->visible(fn (Payment $record): bool => auth()->user()?->can('putuskan', $record) ?? false)
                    ->modalHeading(fn (Payment $record): string => ($record->metode === 'qris' ? 'Kelebihan bayar dari ' : 'Bukti dari ').$record->invoice->user->nama)
                    ->modalWidth(Width::FourExtraLarge)
                    ->modalContent(fn (Payment $record): View => view('filament.bukti-bayar', ['pembayaran' => $record]))
                    ->schema([
                        TextInput::make('nominal_diterima')
                            ->visible(fn (Payment $record): bool => $record->metode !== 'qris')
                            ->label('Uang yang masuk ke kantong')
                            ->helperText('Lihat di mutasi kantong, ketik sampai angka terakhir.')
                            ->prefix('Rp')
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100_000_000)
                            ->required(),
                    ])
                    ->modalSubmitActionLabel('Setujui, uangnya sudah masuk')
                    ->action(fn (Payment $record, array $data) => self::jalankan(
                        function () use ($record, $data): void {
                            app(Pembayaran::class)->setujui($record, (int) ($data['nominal_diterima'] ?? 0), auth()->user());
                        },
                        'Pembayaran disetujui',
                        $record->invoice->user->nama.' lunas untuk '.$record->invoice->labelUntuk().'.',
                    )),

                Action::make('tolak')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(fn (Payment $record): bool => auth()->user()?->can('putuskan', $record) ?? false)
                    ->modalHeading('Tolak bukti ini?')
                    ->modalDescription('Alasannya dibaca anggota, dan ia bisa mengirim bukti baru.')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(500)->rows(3),
                    ])
                    ->modalSubmitActionLabel('Tolak')
                    ->action(fn (Payment $record, array $data) => self::jalankan(
                        fn () => app(Pembayaran::class)->tolak($record, $data['alasan'], auth()->user()),
                        'Bukti ditolak',
                        'Tagihannya kembali menunggu dibayar.',
                    )),

                Action::make('lihat')
                    ->label('Lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (Payment $record): bool => $record->status !== 'menunggu')
                    ->modalHeading(fn (Payment $record): string => 'Pembayaran '.$record->invoice->user->nama)
                    ->modalWidth(Width::FourExtraLarge)
                    ->modalContent(fn (Payment $record): View => view('filament.bukti-bayar', ['pembayaran' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),

                Action::make('batalkan')
                    ->label('Batalkan persetujuan')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->visible(fn (Payment $record): bool => auth()->user()?->can('batalkan', $record) ?? false)
                    ->modalHeading(fn (Payment $record): string => 'Batalkan pembayaran '.$record->invoice->user->nama.'?')
                    ->modalDescription('Tagihannya kembali belum dibayar dan uangnya dikeluarkan dari hitungan saldo. Alasannya dibaca anggota dan tersimpan di riwayat perubahan.')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(500)->rows(3),
                    ])
                    ->modalSubmitActionLabel('Batalkan persetujuan')
                    ->modalCancelActionLabel('Kembali')
                    ->action(fn (Payment $record, array $data) => self::jalankan(
                        fn () => app(Pembayaran::class)->batalkan($record, $data['alasan'], auth()->user()),
                        'Persetujuan dibatalkan',
                        'Tagihannya kembali menunggu dibayar.',
                    )),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Tidak ada bukti di sini')
            ->emptyStateDescription('Bukti transfer dari anggota muncul di sini untuk diperiksa.');
    }

    /**
     * Penolakan aturan kas muncul sebagai kalimat, bukan halaman galat.
     */
    public static function jalankan(Closure $kerja, string $judul, string|Closure $isi): void
    {
        try {
            $kerja();
        } catch (KasException $e) {
            Notification::make()->danger()->title('Tidak jadi disimpan')->body($e->getMessage())->persistent()->send();

            return;
        }

        Notification::make()->success()->title($judul)->body(value($isi))->send();
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ListVerifikasi::route('/')];
    }
}
