<?php

namespace App\Filament\Resources\Tagihan\Tables;

use App\Filament\Resources\Verifikasi\VerifikasiResource;
use App\Models\Invoice;
use App\Models\Period;
use App\Models\Ranting;
use App\Rules\GambarAsli;
use App\Support\Kas\Pembayaran;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/**
 * Daftar tagihan. Guru Besar hanya membaca; aksinya muncul untuk Sekben saja,
 * lewat InvoicePolicy::bebaskanDenda() dan catatPembayaran().
 */
class TagihanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('created_at', 'desc')
            // Nama, periode, dan ranting dibaca dari relasi; tanpa ini tiap baris
            // memicu query sendiri.
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'period', 'kumpulan', 'items']))
            ->columns([
                TextColumn::make('user.nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('period_id')
                    ->label('Untuk')
                    // Nama bulan Indonesia, dari label() yang sama dengan yang
                    // dipakai perintah konsol dan tabel periode kas.
                    //
                    // Tagihan kumpulan (fitur 08) menampilkan nama kumpulannya.
                    ->getStateUsing(fn (Invoice $record): string => $record->labelUntuk())
                    ->wrap(),

                TextColumn::make('nominal_tagihan')
                    ->label('Nominal')
                    // design-tokens: JetBrains Mono khusus angka rupiah dan
                    // tanggal di tabel.
                    ->fontFamily(FontFamily::Mono)
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),

                TextColumn::make('denda')
                    ->label('Denda')
                    ->visibleFrom('md')
                    ->fontFamily(FontFamily::Mono)
                    ->getStateUsing(fn (Invoice $record): ?int => $record->totalDenda() ?: null)
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->placeholder('Tidak ada'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Invoice::LABEL_STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'menunggu_verifikasi' => 'info',
                        'lunas' => 'success',
                        'dibatalkan' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Tanggal terbit')
                    // Kolom periode sudah menjawabnya; disembunyikan supaya tombol
                    // aksinya muat.
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->fontFamily(FontFamily::Mono)
                    ->date('Y-m-d')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('period_id')
                    ->label('Periode')
                    // Pilihannya memakai label() juga, supaya penyaring dan kolom
                    // menyebut periode dengan kata yang sama.
                    ->options(fn (): array => Period::query()
                        ->orderByDesc('tanggal_buka')
                        ->get()
                        ->mapWithKeys(fn (Period $periode): array => [$periode->id => $periode->label()])
                        ->all()),

                SelectFilter::make('tipe')->label('Jenis')->options(['kas' => 'Kas bulanan', 'kumpulan' => 'Kumpulan']),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Invoice::LABEL_STATUS),

                // Ranting menempel di anggota, bukan di tagihan. Disaring lewat
                // relasi user.member dengan query sendiri — ->relationship()
                // hanya menelusuri satu tingkat, dan jalur ini tiga tingkat.
                SelectFilter::make('ranting_id')
                    ->label('Ranting')
                    ->options(fn (): array => Ranting::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'user.member',
                            fn (Builder $anggota): Builder => $anggota->where('ranting_id', $data['value']),
                        ),
                    )),
            ])
            ->recordActions([
                Action::make('catatPembayaran')
                    ->label('Catat bayar')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->visible(fn (Invoice $record): bool => auth()->user()?->can('catatPembayaran', $record) ?? false)
                    ->modalHeading(fn (Invoice $record): string => 'Catat pembayaran '.$record->user->nama)
                    ->modalDescription(fn (Invoice $record): string => 'Tagihan '.$record->labelUntuk().' sebesar Rp'.number_format($record->nominal_tagihan, 0, ',', '.').'.')
                    ->modalSubmitActionLabel('Simpan')
                    ->schema([
                        Select::make('metode')
                            ->label('Cara bayar')
                            ->options([
                                'tunai' => 'Tunai, uangnya sudah kuterima',
                                'transfer' => 'Transfer, buktinya dikirim lewat WhatsApp',
                                'subsidi' => 'Ditanggung perguruan',
                            ])
                            ->required()
                            ->native(false)
                            ->live(),

                        FileUpload::make('bukti')
                            ->label('Gambar bukti transfer')
                            ->helperText('Masuk ke antrean Verifikasi, belum langsung lunas. JPEG, PNG, atau WebP, maksimal 4 MB.')
                            ->visible(fn (Get $get): bool => $get('metode') === 'transfer')
                            ->required()
                            ->image()
                            ->disk('local')
                            ->directory('bukti-bayar')
                            ->visibility('private')
                            ->maxSize(4096)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->rules([new GambarAsli]),

                        Textarea::make('catatan')
                            ->label('Catatan')
                            ->helperText('Misalnya kapan dan di mana uangnya diterima, atau kenapa ditanggung perguruan.')
                            ->visible(fn (Get $get): bool => in_array($get('metode'), ['tunai', 'subsidi'], true))
                            ->required()
                            ->maxLength(500)
                            ->rows(2),
                    ])
                    ->action(function (Invoice $record, array $data): void {
                        $transfer = $data['metode'] === 'transfer';

                        VerifikasiResource::jalankan(
                            fn () => $transfer
                                ? app(Pembayaran::class)->ajukanTransfer(
                                    $record,
                                    $data['bukti'],
                                    hash('sha256', (string) Storage::disk('local')->get($data['bukti'])),
                                    auth()->user(),
                                )
                                : app(Pembayaran::class)->catatLangsung($record, $data['metode'], $data['catatan'], auth()->user()),
                            $transfer ? 'Bukti masuk antrean' : 'Pembayaran dicatat',
                            $transfer ? 'Buka menu Verifikasi untuk memeriksanya.' : $record->user->nama.' lunas untuk '.$record->labelUntuk().'.',
                        );
                    }),

                Action::make('bebaskanDenda')
                    ->label('Hapus denda')
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->color('gray')
                    ->visible(fn (Invoice $record): bool => $record->totalDenda() > 0
                        && (auth()->user()?->can('bebaskanDenda', $record) ?? false))
                    ->modalHeading(fn (Invoice $record): string => 'Bebaskan denda '.$record->user->nama.'?')
                    ->modalDescription(fn (Invoice $record): string => 'Denda Rp'.number_format($record->totalDenda(), 0, ',', '.').' dicoret dari tagihan '.$record->labelUntuk().'. Iurannya tetap harus dibayar.')
                    ->modalSubmitActionLabel('Bebaskan')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(250)->rows(2),
                    ])
                    ->action(fn (Invoice $record, array $data) => VerifikasiResource::jalankan(
                        fn () => $record->bebaskanDenda($data['alasan']),
                        'Denda dibebaskan',
                        'Alasannya tersimpan di riwayat perubahan.',
                    )),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada tagihan')
            ->emptyStateDescription('Tagihan terbit sendiri tanggal 1 tiap bulan untuk Warga aktif.');
    }
}
