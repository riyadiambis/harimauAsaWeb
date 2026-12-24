<?php

namespace App\Filament\Resources\Jabatan\Tables;

use App\Models\Jabatan;
use App\Support\HakJabatan;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JabatanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('urutan')
            ->modifyQueryUsing(fn ($query) => $query->with(['periode', 'user', 'parent', 'ranting']))
            ->columns([
                TextColumn::make('nama_jabatan')
                    ->label('Jabatan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('user.nama')
                    ->label('Pemegang')
                    ->getStateUsing(fn (Jabatan $record): ?string => $record->pemegang())
                    ->placeholder('Belum diisi')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->where(fn (Builder $q) => $q
                            ->where('nama_pemegang', 'like', "%{$search}%")
                            ->orWhereHas('user', fn (Builder $u) => $u->where('nama', 'like', "%{$search}%"))))
                    ->sortable(),

                TextColumn::make('parent.nama_jabatan')
                    ->label('Atasan')
                    // Akar bagan memang tidak punya atasan; ini bukan data hilang.
                    ->placeholder('Paling atas'),

                TextColumn::make('periode.nama')
                    ->label('Periode')
                    // Penyaringnya sudah ada. Disembunyikan supaya tombol aksi muat.
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),

                TextColumn::make('ranting.nama')
                    ->label('Ranting')
                    // Biasanya sudah tertulis di nama jabatannya.
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('Tidak terikat'),

                TextColumn::make('hak')
                    ->label('Hak akses')
                    ->formatStateUsing(fn (string $state): string => strtok(HakJabatan::PILIHAN[$state] ?? $state, ','))
                    ->badge()
                    ->placeholder('Tidak ada'),

                TextColumn::make('urutan')
                    ->label('Urutan')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('periode_id')
                    ->label('Periode')
                    ->relationship('periode', 'nama')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('ranting_id')
                    ->label('Ranting')
                    ->relationship('ranting', 'nama')
                    ->searchable()
                    ->preload(),
            ])
            // Tombol ikon: dengan 7 kolom, aksi berlabel teks terdorong keluar
            // tepi wadah tabel di 1440px.
            ->recordActions([
                EditAction::make()->label('Ubah'),

                // Aturan hapus induk: bawahannya naik jadi akar lewat foreign key
                // nullOnDelete, tidak ikut terhapus. Tidak perlu pagar tambahan.
                DeleteAction::make()->label('Hapus'),
            ])
            ->emptyStateHeading('Belum ada jabatan');
    }
}
