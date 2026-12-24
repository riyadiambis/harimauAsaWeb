<?php

namespace App\Filament\Resources\Tagihan;

use App\Filament\Concerns\SatuMenu;
use App\Filament\Resources\Tagihan\Pages\ListTagihan;
use App\Filament\Resources\Tagihan\Tables\TagihanTable;
use App\Models\Invoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Daftar tagihan.
 *
 * Hak bacanya ditegakkan InvoicePolicy: Guru Besar dan Sekben. Sengaja lebih
 * longgar daripada PeriodKasResource di sebelahnya, yang hanya Sekben (C-12) —
 * membaca keadaan kas dipisah dari mengelola periodenya.
 */
class TagihanResource extends Resource
{
    use SatuMenu;

    protected static ?string $model = Invoice::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Kas';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'tagihan';

    protected static ?string $modelLabel = 'tagihan';

    protected static ?string $pluralModelLabel = 'tagihan';

    protected static ?string $navigationLabel = 'Tagihan';

    public static function table(Table $table): Table
    {
        return TagihanTable::configure($table);
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListTagihan::route('/'),
        ];
    }
}
