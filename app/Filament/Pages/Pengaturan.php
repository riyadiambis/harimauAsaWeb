<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SatuMenu;
use App\Models\Setting;
use App\Rules\GambarAsli;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Pengaturan sistem, Admin saja (PRD 5.2).
 *
 * Yang diubah di sini berlaku untuk bulan berikutnya. Bulan yang sudah terbit
 * memegang salinannya sendiri di `periods` (C-3, BR-30, BR-31).
 *
 * @property-read Schema $form
 */
class Pengaturan extends Page
{
    use SatuMenu;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'pengaturan';

    protected static ?string $title = 'Pengaturan';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->is_admin;
    }

    public function mount(): void
    {
        $this->isiFormulir();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan pengaturan')->submit('simpan'),
                    ]),
                ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Iuran bulanan')
                    ->description('Berlaku mulai bulan berikutnya. Tagihan yang sudah terbit tidak berubah.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nominal_iuran')->label(Setting::LABEL['nominal_iuran'])->prefix('Rp')->integer()->minValue(0)->maxValue(10_000_000)->required(),
                        CheckboxList::make('tingkat_wajib_iuran')
                            ->label(Setting::LABEL['tingkat_wajib_iuran'])
                            ->options(['warga' => 'Warga', 'anggota' => 'Anggota'])
                            ->required(),
                        TextInput::make('tanggal_buka')->label(Setting::LABEL['tanggal_buka'])->integer()->minValue(1)->maxValue(28)->required(),
                        TextInput::make('tanggal_tutup')->label(Setting::LABEL['tanggal_tutup'])->integer()->minValue(1)->maxValue(28)->gte('tanggal_buka')->required(),
                        TextInput::make('tagihan_mulai')
                            ->label(Setting::LABEL['tagihan_mulai'])
                            ->type('month')
                            ->regex('/^20\d{2}-(0[1-9]|1[0-2])$/')
                            ->helperText('Sebelum bulan ini tagihan tidak terbit sendiri. Kosong berarti langsung.')
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state ?: null),
                    ]),

                Section::make('Denda')
                    ->description('Nyalakan setelah disepakati musyawarah pengurus. Denda hanya mengenai tagihan bulan yang terbit sesudah dinyalakan.')
                    ->columns(2)
                    ->schema([
                        Toggle::make('denda_aktif')->label('Nyalakan denda')->columnSpanFull(),
                        TextInput::make('denda_nominal')->label(Setting::LABEL['denda_nominal'])->prefix('Rp')->integer()->minValue(1)->maxValue(1_000_000)->required(),
                        TextInput::make('denda_batas')->label(Setting::LABEL['denda_batas'])->suffix('kali')->integer()->minValue(1)->maxValue(3)->required(),
                    ]),

                Section::make('Cara membayar')
                    ->description('Dibaca Warga di halaman bayar. Cek dua kali, karena uang orang dikirim ke sini.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nama_kantong')->label(Setting::LABEL['nama_kantong'])->maxLength(100),
                        TextInput::make('nomor_kantong')->label(Setting::LABEL['nomor_kantong'])->regex('/^[0-9 \-]{6,30}$/'),
                        TextInput::make('kode_berlaku_jam')->label(Setting::LABEL['kode_berlaku_jam'])->integer()->minValue(1)->maxValue(24)->required(),
                        FileUpload::make('qris_path')
                            ->label(Setting::LABEL['qris_path'])
                            ->image()
                            ->disk('local')
                            ->directory('qris')
                            ->visibility('private')
                            ->maxSize(4096)
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->rules([new GambarAsli])
                            ->columnSpanFull(),
                    ]),

                Section::make('Halaman Struktur')
                    ->schema([
                        Toggle::make('daftar_anggota_publik')
                            ->label('Tampilkan nama dan sabuk anggota ke semua orang')
                            ->helperText('Kalau mati, daftarnya hanya terlihat setelah masuk. Nomor HP dan data lain tidak pernah ditampilkan.'),
                    ]),

                Section::make('Keterbukaan kas')
                    ->schema([
                        Toggle::make('laporan_untuk_anggota')
                            ->label('Anggota boleh melihat laporan kas')
                            ->helperText('Isinya jumlah saja: uang masuk, uang keluar, dan sisa. Nama yang belum membayar tidak pernah ditampilkan.'),
                        Toggle::make('biaya_publik')
                            ->label('Tampilkan iuran dan biaya di halaman Profil')
                            ->helperText('Midtrans meminta harga terlihat tanpa masuk saat memeriksa pendaftaran.'),
                    ]),

                Section::make('Kontak')
                    ->schema([
                        TextInput::make('kontak_pengurus')
                            ->label(Setting::LABEL['kontak_pengurus'])
                            ->helperText('Untuk orang yang lupa sandi atau ditolak masuk. Contoh 081234567890.')
                            ->tel()
                            ->regex('/^(\+?62|0)8[0-9]{7,12}$/'),
                    ]),
            ]);
    }

    public function simpan(): void
    {
        $data = $this->form->getState();

        // Formulir mengembalikan teks. Disamakan tipenya dengan isi awal supaya
        // "5000" dan 5000 tidak terbaca sebagai perubahan.
        foreach (Setting::BAWAAN as $kunci => $bawaan) {
            if (is_int($bawaan)) {
                $data[$kunci] = (int) $data[$kunci];
            }
        }

        $data['tingkat_wajib_iuran'] = array_values(array_intersect(['warga', 'anggota'], $data['tingkat_wajib_iuran']));

        $jumlah = Setting::simpan($data);
        $this->isiFormulir();

        Notification::make()
            ->success()
            ->title($jumlah === 0 ? 'Tidak ada yang berubah' : 'Pengaturan disimpan')
            ->send();
    }

    private function isiFormulir(): void
    {
        $this->form->fill(collect(Setting::BAWAAN)
            ->map(fn (mixed $bawaan, string $kunci): mixed => Setting::nilai($kunci))
            ->all());
    }
}
