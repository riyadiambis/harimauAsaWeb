<?php

namespace App\Filament\Resources\PeriodKas\Tables;

use App\Models\Period;
use App\Support\HasilPenerbitanTagihan;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Artisan;

class PeriodTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // tanggal_buka sudah memuat bulan DAN tahun sekaligus, jadi satu
            // kolom ini mengurutkan periode secara kronologis. Mengurutkan
            // 'tahun' saja mengacak bulan di dalam tahun yang sama.
            ->defaultSort('tanggal_buka', 'desc')
            // Jumlah tagihan dan jumlah lunas dihitung di query, bukan per baris.
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'invoices',
                'invoices as invoices_lunas_count' => fn ($query) => $query->where('status', 'lunas'),
            ]))
            ->columns([
                TextColumn::make('bulan')
                    ->label('Bulan')
                    // Nama bulan Indonesia, bukan angka. Petanya di model, sumber
                    // yang sama dengan yang dipakai label() dan perintah konsol.
                    ->formatStateUsing(fn (int $state): string => Period::NAMA_BULAN[$state] ?? (string) $state)
                    ->sortable(),

                TextColumn::make('tahun')
                    ->label('Tahun')
                    // design-tokens: JetBrains Mono khusus angka.
                    ->fontFamily(FontFamily::Mono)
                    ->sortable(),

                TextColumn::make('nominal_dasar')
                    ->label('Nominal dasar')
                    ->fontFamily(FontFamily::Mono)
                    // Tanpa sen: iuran kas selalu bulat, dan ",00" di tiap baris
                    // hanya menambah angka yang harus dibaca Sekben.
                    ->money('IDR', locale: 'id', decimalPlaces: 0)
                    ->sortable(),

                TextColumn::make('invoices_count')
                    ->label('Jumlah tagihan')
                    ->fontFamily(FontFamily::Mono)
                    ->sortable(),

                TextColumn::make('invoices_lunas_count')
                    ->label('Jumlah lunas')
                    ->fontFamily(FontFamily::Mono)
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Period::LABEL_STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'warning',
                        'aktif' => 'success',
                        'ditutup' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
            ])
            // Tombol ikon bertooltip, sama seperti tabel anggota dan jabatan:
            // empat aksi berlabel teks tidak muat bersama enam kolom di 1440px.
            ->recordActions([
                // --- C-11: nominal dasar hanya selama draft -------------------
                //
                // Tombolnya hilang begitu periode tidak lagi draft, TAPI itu
                // bukan pagarnya. Pagarnya di model Period (event `updating`),
                // yang menolak perubahan nominal_dasar dari jalur mana pun —
                // panel, Tinker, maupun seeder.
                EditAction::make()
                    ->label('Nominal dasar')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->iconButton()
                    ->tooltip('Ubah nominal dasar')
                    ->visible(fn (Period $record): bool => ! $record->nominalDasarTerkunci())
                    ->modalHeading('Ubah nominal dasar')
                    ->modalDescription('Hanya bisa selama periode masih draft. Sesudah tagihannya terbit, nominal ini terkunci (C-11).')
                    ->modalSubmitActionLabel('Simpan')
                    ->schema([
                        TextInput::make('nominal_dasar')
                            ->label('Nominal dasar')
                            ->numeric()
                            ->minValue(0)
                            ->required()
                            ->prefix('Rp'),
                    ]),

                // --- C-1: terbitkan tagihan untuk periode ini -----------------
                //
                // Memanggil perintah yang sama dengan yang dijadwalkan tanggal 1,
                // lewat Artisan::call() — tidak ada satu baris pun logika
                // penerbitan yang ditulis ulang di sini. Angka untuk notifikasi
                // diambil dari HasilPenerbitanTagihan yang ditaruh perintah itu
                // di container, bukan dari mengurai teks keluarannya.
                Action::make('terbitkan')
                    ->label('Terbitkan')
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->iconButton()
                    ->tooltip('Terbitkan tagihan untuk periode ini')
                    ->color('success')
                    // C-11: periode yang sudah ditutup tidak menerima tagihan baru.
                    ->visible(fn (Period $record): bool => $record->status !== 'ditutup')
                    ->requiresConfirmation()
                    ->modalHeading('Terbitkan tagihan periode ini?')
                    ->modalDescription('Tagihan dibuat untuk Warga aktif yang belum punya tagihan di periode ini. Menjalankannya lagi tidak membuat tagihan ganda (C-6).')
                    ->modalSubmitActionLabel('Terbitkan')
                    ->action(function (Period $record): void {
                        Artisan::call('kas:terbitkan-tagihan', [
                            '--bulan' => $record->bulan,
                            '--tahun' => $record->tahun,
                        ]);

                        $hasil = app(HasilPenerbitanTagihan::class);

                        Notification::make()
                            ->success()
                            ->title('Penerbitan selesai — '.$hasil->periode)
                            ->body("Tagihan baru: {$hasil->baru}. Dilewati karena sudah punya tagihan: {$hasil->dilewati}.")
                            ->send();
                    }),

                // --- C-11: menutup periode ------------------------------------
                Action::make('tutup')
                    ->label('Tutup')
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->iconButton()
                    ->tooltip('Tutup periode')
                    ->color('danger')
                    ->visible(fn (Period $record): bool => $record->status !== 'ditutup')
                    ->requiresConfirmation()
                    ->modalHeading('Tutup periode ini?')
                    ->modalDescription('Sesudah ditutup, tidak ada tagihan baru yang bisa terbit ke periode ini. Tagihan yang sudah ada tetap utuh.')
                    ->modalSubmitActionLabel('Tutup')
                    ->action(function (Period $record): void {
                        $record->update(['status' => 'ditutup']);

                        Notification::make()
                            ->success()
                            ->title('Periode ditutup')
                            ->body($record->label().' tidak lagi menerima tagihan baru.')
                            ->send();
                    }),

                // --- Aturan hapus induk: periode bertagihan ditolak ------------
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Hapus')
                    ->before(function (Period $record, DeleteAction $action): void {
                        // Kalimatnya datang dari pagar di model, bukan diketik
                        // ulang di sini — supaya panel dan Tinker tidak pernah
                        // menjelaskan penolakan yang sama dengan kata berbeda.
                        $penolakan = $record->alasanTidakBisaDihapus();

                        if ($penolakan === null) {
                            return;
                        }

                        Notification::make()
                            ->danger()
                            ->title('Periode ini tidak bisa dihapus')
                            ->body($penolakan->getMessage())
                            ->persistent()
                            ->send();

                        // cancel(), bukan halt(): modal konfirmasi ikut tertutup.
                        $action->cancel();
                    }),
            ])
            ->toolbarActions([])
            ->emptyStateHeading('Belum ada periode kas')
            ->emptyStateDescription('Periode terbit sendiri tanggal 1 tiap bulan. Tombol "Buat periode" di atas untuk menambal bulan yang terlewat.');
    }
}
