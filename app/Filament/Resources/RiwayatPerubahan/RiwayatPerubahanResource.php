<?php

namespace App\Filament\Resources\RiwayatPerubahan;

use App\Filament\Concerns\SatuMenu;
use App\Filament\Resources\RiwayatPerubahan\Pages\ListRiwayatPerubahan;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\UraianAudit;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Riwayat perubahan, baca saja. Admin saja (AuditLogPolicy).
 */
class RiwayatPerubahanResource extends Resource
{
    use SatuMenu;

    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'riwayat-perubahan';

    protected static ?string $modelLabel = 'riwayat perubahan';

    protected static ?string $pluralModelLabel = 'riwayat perubahan';

    protected static ?string $navigationLabel = 'Riwayat perubahan';

    public static function table(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['actor' => fn ($pelaku) => $pelaku->withTrashed()]))
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('j M Y, H:i'),
                TextColumn::make('actor.nama')->label('Pelaku')->placeholder('Sistem'),
                TextColumn::make('subjek')
                    ->label('Yang berubah')
                    ->getStateUsing(fn (AuditLog $record): string => UraianAudit::subjek($record))
                    ->wrap(),
                TextColumn::make('aksi')
                    ->label('Perubahan')
                    ->formatStateUsing(fn (string $state): string => UraianAudit::AKSI[$state] ?? $state)
                    ->description(fn (AuditLog $record): string => str(UraianAudit::ringkas($record))->limit(110)->toString())
                    ->wrap(),
                TextColumn::make('alasan')->label('Alasan')->placeholder('Tidak ada')->wrap()->limit(80),
            ])
            ->filters([
                SelectFilter::make('subject_type')->label('Bagian')->options(UraianAudit::SUBJEK),
                SelectFilter::make('actor_id')
                    ->label('Pelaku')
                    ->searchable()
                    ->options(fn (): array => User::withTrashed()
                        ->whereIn('id', AuditLog::query()->whereNotNull('actor_id')->distinct()->select('actor_id'))
                        ->orderBy('nama')
                        ->pluck('nama', 'id')
                        ->all()),
                Filter::make('tanggal')
                    ->schema([
                        DatePicker::make('dari')->label('Dari tanggal'),
                        DatePicker::make('sampai')->label('Sampai tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['dari'] ?? null, fn (Builder $q, string $t): Builder => $q->whereDate('created_at', '>=', $t))
                        ->when($data['sampai'] ?? null, fn (Builder $q, string $t): Builder => $q->whereDate('created_at', '<=', $t))),
            ])
            ->recordActions([
                Action::make('rincian')
                    ->label('Rincian')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (AuditLog $record): string => UraianAudit::subjek($record))
                    ->modalContent(fn (AuditLog $record): View => view('filament.rincian-audit', [
                        'log' => $record,
                        'rincian' => UraianAudit::rincian($record),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada perubahan')
            ->emptyStateDescription('Setiap perubahan uang, keanggotaan, jabatan, dan hak akses tercatat di sini.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ListRiwayatPerubahan::route('/')];
    }
}
