<?php

namespace App\Filament\Resources\Jabatan;

use App\Filament\Concerns\SatuMenu;
use App\Filament\Pages\Persetujuan;
use App\Filament\Resources\Jabatan\Pages\CreateJabatan;
use App\Filament\Resources\Jabatan\Pages\EditJabatan;
use App\Filament\Resources\Jabatan\Pages\ListJabatan;
use App\Filament\Resources\Jabatan\Pages\SusunJabatan;
use App\Filament\Resources\Jabatan\Schemas\JabatanForm;
use App\Filament\Resources\Jabatan\Tables\JabatanTable;
use App\Models\Jabatan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/** Hak kelolanya B-4, ditegakkan JabatanPolicy. */
class JabatanResource extends Resource
{
    use SatuMenu;

    protected static ?string $model = Jabatan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Struktur';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'jabatan';

    protected static ?string $navigationLabel = 'Pengurus';

    protected static ?string $modelLabel = 'jabatan';

    protected static ?string $pluralModelLabel = 'jabatan';

    protected static ?string $recordTitleAttribute = 'nama_jabatan';

    /** Usulan jabatan pusat yang menunggu suaranya, karena tabnya ada di menu ini. */
    public static function getNavigationBadge(): ?string
    {
        return Persetujuan::canAccess() ? Persetujuan::getNavigationBadge() : null;
    }

    public static function form(Schema $schema): Schema
    {
        return JabatanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JabatanTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => SusunJabatan::route('/'),
            'tabel' => ListJabatan::route('/tabel'),
            'create' => CreateJabatan::route('/create'),
            'edit' => EditJabatan::route('/{record}/edit'),
        ];
    }
}
