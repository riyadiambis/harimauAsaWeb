<?php

namespace App\Filament\Resources\PeriodKas;

use App\Filament\Concerns\SatuMenu;
use App\Filament\Resources\PeriodKas\Pages\ListPeriodeKas;
use App\Filament\Resources\PeriodKas\Tables\PeriodTable;
use App\Models\Period;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Hak kelolanya C-12, ditegakkan PeriodPolicy: hak `tagihan` SAJA — berbeda dari
 * resource tetangganya yang memberi wewenang ke Guru Besar dan Sekben bersama.
 *
 * Slug-nya `periode-kas`, bukan `periode`: /admin/periode sudah dipakai periode
 * kepengurusan sejak fitur 02, dan keduanya bukan hal yang sama.
 */
class PeriodKasResource extends Resource
{
    use SatuMenu;

    protected static ?string $model = Period::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Kas';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'periode-kas';

    protected static ?string $modelLabel = 'periode kas';

    protected static ?string $pluralModelLabel = 'periode kas';

    protected static ?string $navigationLabel = 'Periode kas';

    public static function table(Table $table): Table
    {
        return PeriodTable::configure($table);
    }

    /**
     * Hanya halaman daftar. Menyunting nominal dasar dan menutup periode
     * dikerjakan lewat aksi baris di tabel, jadi tidak ada halaman ubah sendiri.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListPeriodeKas::route('/'),
        ];
    }
}
