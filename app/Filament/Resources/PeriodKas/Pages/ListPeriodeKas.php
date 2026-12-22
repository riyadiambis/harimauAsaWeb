<?php

namespace App\Filament\Resources\PeriodKas\Pages;

use App\Filament\Resources\PeriodKas\PeriodKasResource;
use App\Models\Period;
use App\Models\Setting;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;

class ListPeriodeKas extends ListRecords
{
    protected static string $resource = PeriodKasResource::class;

    /** Sentence case, sama seperti label menunya. */
    protected static ?string $title = 'Periode kas';

    /**
     * C-1: jalur manual di samping job tanggal 1.
     *
     * Ada supaya bulan yang bolong — server mati saat tanggal 1 — masih bisa
     * ditambal lewat aplikasi. Periode lahir berstatus `draft`; tagihannya baru
     * terbit lewat tombol "terbitkan" di barisnya.
     *
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Buat periode')
                ->modalHeading('Buat periode kas')
                ->modalDescription('Untuk menambal bulan yang terlewat. Periode bulan berjalan terbit sendiri tanggal 1.')
                ->modalSubmitActionLabel('Buat')
                ->schema([
                    Select::make('bulan')
                        ->label('Bulan')
                        ->options(Period::NAMA_BULAN)
                        ->required()
                        ->native(false)
                        ->default(now()->month)
                        // C-2 dijaga unique index (bulan, tahun) di database.
                        // Aturan ini bukan penggantinya — ia hanya mengubah
                        // galat SQL jadi kalimat di formulir.
                        ->rules([
                            fn (Get $get): callable => function (string $atribut, mixed $nilai, callable $gagal) use ($get): void {
                                $sudahAda = Period::where('bulan', $nilai)
                                    ->where('tahun', $get('tahun'))
                                    ->exists();

                                if ($sudahAda) {
                                    $gagal('Periode untuk bulan dan tahun itu sudah ada (C-2).');
                                }
                            },
                        ]),

                    TextInput::make('tahun')
                        ->label('Tahun')
                        ->numeric()
                        ->minValue(2000)
                        ->maxValue(2100)
                        ->required()
                        ->default(now()->year),

                    TextInput::make('nominal_dasar')
                        ->label('Nominal dasar')
                        ->numeric()
                        ->minValue(0)
                        ->required()
                        ->prefix('Rp')
                        // C-3: disalin dari settings saat periode dibuat, lalu
                        // berdiri sendiri. Sekben boleh menimpanya di sini
                        // selagi periode masih draft.
                        ->default(fn () => Setting::ambil('nominal_iuran', 5000))
                        ->helperText('Disalin dari pengaturan iuran. Terkunci begitu tagihannya terbit (C-11).'),
                ])
                // C-8: jendela bayar selalu dihitung dari tanggal 1 bulan itu,
                // sama seperti yang dilakukan perintah terjadwal.
                ->mutateDataUsing(function (array $data): array {
                    $awalBulan = Carbon::create((int) $data['tahun'], (int) $data['bulan'], 1);

                    $data['tanggal_buka'] = $awalBulan->copy()->setDay((int) Setting::ambil('tanggal_buka', 1));
                    $data['tanggal_tutup'] = $awalBulan->copy()->setDay((int) Setting::ambil('tanggal_tutup', 5));
                    // C-11: periode manual lahir draft — tagihannya belum terbit.
                    $data['status'] = 'draft';

                    return $data;
                }),
        ];
    }
}
