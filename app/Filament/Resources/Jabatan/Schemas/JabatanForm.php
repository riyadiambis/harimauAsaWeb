<?php

namespace App\Filament\Resources\Jabatan\Schemas;

use App\Models\Jabatan;
use App\Support\HakJabatan;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class JabatanForm
{
    /** BR-50. Dipakai formulir ini dan bagan. */
    public static function hak(): CheckboxList
    {
        return CheckboxList::make('hak')
            ->label('Hak akses yang ikut jabatan ini')
            ->options(HakJabatan::PILIHAN)
            ->visible(fn (): bool => auth()->user()?->can('aturHak', Jabatan::class) ?? false)
            ->helperText('Menyala otomatis untuk pemegangnya selama masa jabatannya aktif, dan dicabut begitu diganti. Kosongkan kalau hanya untuk ditampilkan di bagan.')
            ->rules([fn (callable $get): Closure => function (string $kolom, mixed $isi, Closure $gagal) use ($get): void {
                $aku = auth()->user();

                if (filled($isi) && ! $aku->is_admin && (int) $get('user_id') === $aku->id) {
                    $gagal('Hak akses untuk dirimu sendiri hanya bisa diberikan Admin.');
                }
            }])
            ->dehydrateStateUsing(fn (?array $state): ?array => $state ?: null)
            ->columnSpanFull();
    }

    /** BR-51. Dipakai formulir ini dan bagan. */
    public static function pendamping(): Toggle
    {
        return Toggle::make('pendamping')
            ->label('Pendamping atasannya')
            ->helperText('Untuk Sekretaris atau Bendahara: kotaknya di samping atasan, tidak sebaris dengan bawahan lain.')
            ->visible(fn (callable $get): bool => filled($get('parent_id')))
            ->dehydratedWhenHidden()
            ->dehydrateStateUsing(fn (mixed $state, callable $get): bool => $state && filled($get('parent_id')));
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('periode_id')
                ->label('Periode kepengurusan')
                ->relationship('periode', 'nama')
                ->required()
                ->searchable()
                ->preload()
                // Mengganti periode membuat atasan yang sudah dipilih jadi tidak
                // sah, karena atasan wajib satu periode.
                ->live()
                ->afterStateUpdated(fn (Select $component) => $component
                    ->getContainer()
                    ->getComponent('parent_id')
                    ?->state(null)),

            Select::make('user_id')
                ->label('Pemegang jabatan')
                ->relationship('user', 'nama')
                ->placeholder('Belum punya akun')
                ->searchable()
                ->preload()
                ->live(),

            TextInput::make('nama_pemegang')
                ->label('Nama pemegang')
                ->helperText('Untuk pengurus yang belum punya akun. Kosongkan kalau jabatannya belum ada orangnya.')
                ->visible(fn (callable $get): bool => blank($get('user_id')))
                ->maxLength(150),

            // B-3: teks bebas. Tidak ada enum, daftar pilihan, maupun validasi
            // terhadap daftar apa pun — hanya panjang maksimum kolomnya.
            TextInput::make('nama_jabatan')
                ->label('Nama jabatan')
                ->placeholder('Ketua Ranting Melak Ulu')
                ->required()
                ->maxLength(255),

            Select::make('parent_id')
                ->key('parent_id')
                ->label('Atasan di bagan')
                ->placeholder('Tanpa atasan (akar bagan)')
                ->live()
                ->searchable()
                ->preload()
                ->options(fn (?Jabatan $record, callable $get): array => Jabatan::query()
                    ->where('periode_id', $get('periode_id'))
                    // B-19: dirinya sendiri dan seluruh bawahannya tidak boleh
                    // jadi atasan, karena itu menutup lingkaran.
                    ->when($record, fn (Builder $q) => $q->whereIn('id', $record->idCalonAtasan()))
                    ->orderBy('urutan')
                    ->pluck('nama_jabatan', 'id')
                    ->all())
                ->helperText('Hanya jabatan dalam periode yang sama. Kosongkan untuk jabatan puncak.'),

            self::pendamping(),

            Select::make('ranting_id')
                ->label('Ranting')
                ->relationship('ranting', 'nama')
                ->placeholder('Tidak terikat ranting')
                ->searchable()
                ->preload(),

            self::hak(),

            TextInput::make('urutan')
                ->label('Urutan tampil')
                ->helperText('Angka kecil tampil lebih dulu.')
                ->required()
                ->numeric()
                ->default(0),
        ]);
    }
}
