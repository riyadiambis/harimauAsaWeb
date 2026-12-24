<?php

namespace App\Filament\Resources\RiwayatGuruBesar;

use App\Filament\Concerns\SatuMenu;
use App\Filament\Resources\RiwayatGuruBesar\Pages\CreateRiwayatGuruBesar;
use App\Filament\Resources\RiwayatGuruBesar\Pages\EditRiwayatGuruBesar;
use App\Filament\Resources\RiwayatGuruBesar\Pages\ListRiwayatGuruBesar;
use App\Filament\Resources\RiwayatGuruBesar\Schemas\RiwayatGuruBesarForm;
use App\Filament\Resources\RiwayatGuruBesar\Tables\RiwayatGuruBesarTable;
use App\Models\RiwayatGuruBesar as ModelRiwayatGuruBesar;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * B-11: diisi manual, tidak disinkronkan dengan `jabatan`.
 *
 * Guru Besar yang sedang menjabat bisa saja punya baris di kedua tabel, dan itu
 * memang dibiarkan: yang satu jabatan struktural periode berjalan, yang satu
 * catatan sejarah. Menyatukannya akan menghapus Guru Besar lama yang tidak
 * pernah punya akun.
 */
class RiwayatGuruBesarResource extends Resource
{
    use SatuMenu;

    protected static ?string $model = ModelRiwayatGuruBesar::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'riwayat-guru-besar';

    protected static ?string $modelLabel = 'riwayat Guru Besar';

    protected static ?string $pluralModelLabel = 'riwayat Guru Besar';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return RiwayatGuruBesarForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RiwayatGuruBesarTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRiwayatGuruBesar::route('/'),
            'create' => CreateRiwayatGuruBesar::route('/create'),
            'edit' => EditRiwayatGuruBesar::route('/{record}/edit'),
        ];
    }
}
