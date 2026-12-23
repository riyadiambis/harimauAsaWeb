<?php

namespace App\Filament\Resources\BukuKas\Pages;

use App\Filament\Resources\BukuKas\BukuKasResource;
use App\Filament\Resources\BukuKas\Widgets\SaldoKas;
use App\Filament\Resources\Verifikasi\VerifikasiResource;
use App\Models\MutasiKas;
use App\Models\User;
use App\Rules\GambarAsli;
use App\Support\Kas\BukuKas;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class ListBukuKas extends ListRecords
{
    protected static string $resource = BukuKasResource::class;

    protected static ?string $title = 'Buku kas';

    protected function getHeaderWidgets(): array
    {
        return [SaldoKas::class];
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $bolehMenulis = fn (): bool => auth()->user()?->can('create', MutasiKas::class) ?? false;

        return [
            Action::make('cocokkan')
                ->label('Cocokkan saldo')
                ->icon(Heroicon::OutlinedScale)
                ->color('gray')
                ->visible($bolehMenulis)
                ->modalHeading('Cocokkan dengan kantong')
                ->modalDescription('Buka aplikasi bank, lalu ketik saldo kantong kas yang tampil sekarang.')
                ->modalSubmitActionLabel('Cocokkan')
                ->schema([
                    TextInput::make('saldo')->label('Saldo di kantong')->prefix('Rp')->integer()->minValue(0)->required(),
                ])
                ->action(function (array $data): void {
                    $selisih = app(BukuKas::class)->cocokkan((int) $data['saldo']);

                    if ($selisih === 0) {
                        Notification::make()->success()->title('Saldonya cocok')->body('Catatan sama persis dengan kantong.')->send();

                        return;
                    }

                    Notification::make()
                        ->danger()
                        ->title('Ada selisih Rp'.number_format(abs($selisih), 0, ',', '.'))
                        ->body($selisih > 0
                            ? 'Uang di kantong lebih banyak dari catatan. Cek uang masuk yang belum dicatat.'
                            : 'Uang di kantong lebih sedikit dari catatan. Cek pengeluaran atau biaya bank yang belum dicatat.')
                        ->persistent()
                        ->send();
                }),

            Action::make('pencairan')
                ->label('Catat pencairan QRIS')
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->visible(fn (): bool => $bolehMenulis() && app(BukuKas::class)->pernahQris())
                ->modalHeading('Uang QRIS masuk ke kantong')
                ->modalDescription(fn (): string => 'Yang belum cair Rp'.number_format(app(BukuKas::class)->qrisBelumCair(), 0, ',', '.').'. Salin kedua angkanya dari laporan pencairan di Midtrans.')
                ->modalSubmitActionLabel('Simpan')
                ->schema([
                    TextInput::make('masuk')->label('Uang yang masuk ke kantong')->prefix('Rp')->integer()->minValue(1)->maxValue(1_000_000_000)->required(),
                    TextInput::make('potongan')->label('Potongan Midtrans')->helperText('Isi 0 kalau tidak ada potongan.')->prefix('Rp')->integer()->minValue(0)->maxValue(1_000_000_000)->default(0)->required(),
                    DatePicker::make('tanggal')->label('Tanggal')->default(today())->maxDate(today())->required(),
                ])
                ->action(fn (array $data) => VerifikasiResource::jalankan(
                    fn () => app(BukuKas::class)->catatPencairan((int) $data['masuk'], (int) $data['potongan'], $data['tanggal'], auth()->user()),
                    'Pencairan tercatat',
                    'Saldo sudah dihitung ulang.',
                )),

            Action::make('catat')
                ->label('Catat uang')
                ->icon(Heroicon::OutlinedPlus)
                ->visible($bolehMenulis)
                ->modalHeading('Catat uang masuk atau keluar')
                ->modalSubmitActionLabel('Simpan')
                ->schema([
                    Select::make('kategori')
                        ->label('Jenis')
                        // Dua kategori QRIS selalu dicatat berpasangan lewat tombolnya sendiri.
                        ->options(Arr::except(MutasiKas::LABEL_KATEGORI, ['pencairan_qris', 'potongan_qris']))
                        ->required()
                        ->native(false)
                        ->live(),

                    Select::make('jenis')
                        ->label('Arah uang')
                        ->options(['masuk' => 'Masuk', 'keluar' => 'Keluar'])
                        ->visible(fn (Get $get): bool => $get('kategori') === 'koreksi')
                        ->required()
                        ->native(false),

                    TextInput::make('nominal')->label('Jumlah')->prefix('Rp')->integer()->minValue(1)->maxValue(1_000_000_000)->required(),

                    DatePicker::make('tanggal')->label('Tanggal')->default(today())->maxDate(today())->required(),

                    TextInput::make('keterangan')->label('Keterangan')->required()->maxLength(200),

                    FileUpload::make('bukti_path')
                        ->label('Foto nota')
                        ->helperText('Boleh dikosongkan. JPEG, PNG, atau WebP, maksimal 4 MB.')
                        ->image()
                        ->disk('local')
                        ->directory('nota-kas')
                        ->visibility('private')
                        ->maxSize(4096)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->rules([new GambarAsli]),

                    Select::make('diketahui_oleh')
                        ->label('Diketahui oleh')
                        ->helperText('Ketua Perguruan atau Guru Besar, sesuai AD Pasal 22.')
                        ->visible(fn (Get $get): bool => $get('kategori') === 'pengeluaran')
                        ->options(fn (): array => User::query()
                            ->where('is_guru_besar', true)
                            ->orWhereHas('jabatan', fn (Builder $query) => $query
                                ->where('nama_jabatan', 'like', 'Ketua Perguruan%')
                                ->whereHas('periode', fn (Builder $periode) => $periode->where('aktif', true)))
                            ->orderBy('nama')
                            ->pluck('nama', 'id')
                            ->all())
                        ->required()
                        ->native(false),
                ])
                ->action(fn (array $data) => VerifikasiResource::jalankan(
                    fn () => MutasiKas::create([...$data, 'dicatat_oleh' => auth()->id()]),
                    'Tercatat di buku kas',
                    'Saldo sudah dihitung ulang.',
                )),
        ];
    }
}
