<?php

namespace App\Filament\Resources\Tagihan\Tables;

use App\Models\Invoice;
use App\Models\Period;
use App\Models\Ranting;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Fitur 03: BACA SAJA. Tidak ada satu pun aksi di sini.
 *
 * Verifikasi pembayaran menyusul di fitur 06 dan pemutihan denda di fitur 04,
 * masing-masing dengan aturannya sendiri. Jangan menambahkan aksi ke tabel ini
 * lebih dulu hanya karena tempatnya kelihatan pas.
 */
class TagihanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            // Nama, periode, dan ranting dibaca dari relasi; tanpa ini tiap baris
            // memicu query sendiri.
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'period']))
            ->columns([
                TextColumn::make('user.nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('period_id')
                    ->label('Periode')
                    // Nama bulan Indonesia, dari label() yang sama dengan yang
                    // dipakai perintah konsol dan tabel periode kas.
                    //
                    // Tagihan kumpulan (fitur 08) tidak terikat periode kas, jadi
                    // kolom ini memang kosong untuk baris seperti itu nanti.
                    ->getStateUsing(fn (Invoice $record): ?string => $record->period?->label())
                    ->placeholder('—'),

                TextColumn::make('nominal_tagihan')
                    ->label('Nominal tagihan')
                    // design-tokens: JetBrains Mono khusus angka rupiah dan
                    // tanggal di tabel.
                    ->fontFamily(FontFamily::Mono)
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),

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
            ->recordActions([])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada tagihan')
            ->emptyStateDescription('Tagihan terbit sendiri tanggal 1 tiap bulan untuk Warga aktif.');
    }
}
