<?php

namespace App\Filament\Resources\Jabatan\Schemas;

use App\Exceptions\PucukException;
use App\Exceptions\SiklusAtasanException;
use App\Models\Jabatan;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\Hak;
use App\Support\Pucuk;
use App\Support\WewenangJabatan;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class JabatanForm
{
    /**
     * BR-50 sampai BR-54. Dipakai formulir ini dan bagan.
     *
     * Yang tampil hanya yang boleh dicentang orangnya, dan daftar yang sama
     * diperiksa lagi saat disimpan.
     *
     * @return array<int, mixed>
     */
    public static function hak(): array
    {
        $bisa = fn (?Jabatan $record, callable $get): array => $record?->pucuk !== null ? [] : WewenangJabatan::bisaDiberi(auth()->user(), $record, ((int) $get('parent_id')) ?: null);
        $pilihan = fn (array $hak): array => collect($hak)->mapWithKeys(fn (string $h): array => [$h => Hak::label($h)])->all();

        return [
            Select::make('wilayah_id')
                ->label('Cabang yang diurus')
                ->placeholder('Semua cabang')
                ->visible(fn (?Jabatan $record): bool => $record?->pucuk === null)
                ->helperText('Membatasi hak data anggota, tingkat, dan absensi. Kalau rantingnya diisi, dibatasi ke ranting itu saja.')
                ->options(fn (): array => Wilayah::orderBy('nama')->pluck('nama', 'id')->all()),

            CheckboxList::make('hak')
                ->label('Hak akses yang ikut jabatan ini')
                ->options(fn (?Jabatan $record, callable $get): array => $pilihan($bisa($record, $get)))
                ->descriptions(Hak::keterangan())
                ->visible(fn (?Jabatan $record, callable $get): bool => $bisa($record, $get) !== [])
                ->helperText('Menyala otomatis untuk pemegangnya dan dicabut begitu orangnya diganti.')
                ->columns(['sm' => 2])
                ->columnSpanFull(),

            Section::make('Boleh memberi hak ke bawahannya')
                ->description('Pemegangnya bisa mengangkat orang di bawah jabatan ini, hanya dengan hak yang dicentang.')
                ->visible(fn (?Jabatan $record, callable $get): bool => $bisa($record, $get) !== [])
                ->collapsed(fn (?Jabatan $record): bool => blank($record?->boleh_beri))
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('boleh_beri')
                        ->hiddenLabel()
                        ->options(fn (?Jabatan $record, callable $get): array => $pilihan($bisa($record, $get)))
                        ->columns(['sm' => 2]),
                ]),

            Toggle::make('serah_terima')
                ->label(fn (): string => 'Serah terima '.Pucuk::HARI_SERAH.' hari')
                ->helperText(fn (?Jabatan $record): string => ($record?->user?->nama ?? 'Pemegang lama').' masih bisa membuka menunya sampai '.today()->addDays(Pucuk::HARI_SERAH)->translatedFormat('j F').', supaya sempat menyerahkan pekerjaannya.')
                ->visible(fn (?Jabatan $record, callable $get): bool => $record?->user_id !== null && (filled($record->hak) || $record->pucuk) && filled($get('user_id')) && (int) $get('user_id') !== $record->user_id)
                ->columnSpanFull(),
        ];
    }

    /**
     * Menyimpan isi formulir. Pemegang jabatan pucuk tidak disimpan di sini,
     * tapi diusulkan (BR-55); isi lainnya tetap tersimpan.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: ?string, 1: ?string} alasan ditolak, lalu kabar soal usulannya
     */
    public static function simpan(Jabatan $jabatan, array $data): array
    {
        try {
            $kabar = $jabatan->exists && $jabatan->pucuk !== null ? self::usulkan($jabatan, $data) : null;
            $alasan = self::isi($jabatan, $data);

            if ($alasan === null) {
                $jabatan->save();
            }
        } catch (PucukException|SiklusAtasanException $e) {
            $alasan = $e->getMessage();
        }

        return [$alasan, $kabar ?? null];
    }

    /** @param  array<string, mixed>  $data */
    private static function usulkan(Jabatan $jabatan, array &$data): ?string
    {
        $calon = (int) ($data['user_id'] ?? $jabatan->user_id);
        $serah = (bool) ($data['serah_terima'] ?? false);
        $kosong = array_key_exists('user_id', $data) && blank($data['user_id']) && $jabatan->user_id !== null;
        // Nama, tempat, dan hak jabatan pucuk pasti, apa pun yang dikirim browser.
        $data = [];

        if ($kosong) {
            throw new PucukException("Jabatan {$jabatan->nama_jabatan} tidak bisa dikosongkan. Pilih penggantinya.");
        }

        if ($calon === 0 || $calon === $jabatan->user_id) {
            return null;
        }

        $usulan = Pucuk::usulkan(auth()->user(), $jabatan, User::with('member')->findOrFail($calon), $serah);
        $jabatan->refresh();

        return match (true) {
            $usulan === null => "{$jabatan->nama_jabatan} sudah ditautkan ke akunnya.",
            $usulan->status === 'disetujui' => "{$jabatan->nama_jabatan} sudah berganti.",
            default => 'Usulan dikirim. Menunggu persetujuan '.Pucuk::belumSetuju($usulan)->pluck('nama')->join(', ', ' dan ').'.',
        };
    }

    /**
     * Mengisi jabatan dari formulir, lalu memeriksa wewenangnya. Belum disimpan.
     *
     * @param  array<string, mixed>  $data
     * @return string|null alasan ditolak
     */
    private static function isi(Jabatan $jabatan, array $data): ?string
    {
        $serah = (bool) ($data['serah_terima'] ?? false);
        unset($data['serah_terima']);

        foreach (array_intersect(['hak', 'boleh_beri'], array_keys($data)) as $kolom) {
            $data[$kolom] = Hak::rapikan($data[$kolom]) ?: null;
        }

        // Orang yang punya akun memakai nama akunnya.
        if (filled($data['user_id'] ?? null)) {
            $data['nama_pemegang'] = null;
        }

        $lama = $jabatan->user_id;
        $jabatan->fill($data);

        if ($jabatan->isDirty('user_id')) {
            $jabatan->serah_user_id = $serah && $jabatan->user_id !== null ? $lama : null;
            $jabatan->serah_sampai = $jabatan->serah_user_id === null ? null : today()->addDays(Pucuk::HARI_SERAH);
        }

        // Ganti jenis: carikan tempat baru di samping atau di bawah atasannya.
        if ($jabatan->exists && $jabatan->isDirty('pendamping')) {
            $jabatan->forceFill(['pos_x' => null, 'pos_y' => null]);
        }

        return WewenangJabatan::alasanDitolak(auth()->user(), $jabatan);
    }

    /**
     * Untuk halaman tabel: ditolak berarti galat di bawah kolomnya.
     *
     * @param  array<string, mixed>  $data
     */
    public static function simpanAtauGalat(Jabatan $jabatan, array $data): Jabatan
    {
        // Select berelasi sudah mengisi pemegangnya lebih dulu. Dibuang, supaya
        // yang berlaku hanya $data dan pemeriksaannya.
        if ($jabatan->exists) {
            $jabatan->refresh();
        }

        [$alasan, $kabar] = self::simpan($jabatan, $data);

        if ($alasan !== null) {
            throw ValidationException::withMessages(['data.hak' => $alasan]);
        }

        if ($kabar !== null) {
            Notification::make()->info()->title($kabar)->persistent()->send();
        }

        return $jabatan;
    }

    /** BR-51. Dipakai formulir ini dan bagan. */
    public static function pendamping(): Toggle
    {
        return Toggle::make('pendamping')
            ->label('Pendamping atasannya')
            ->helperText('Untuk Sekretaris atau Bendahara: kotaknya di samping atasan, tidak sebaris dengan bawahan lain.')
            ->visible(fn (callable $get, ?Jabatan $record): bool => filled($get('parent_id')) && $record?->pucuk === null)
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
                ->visible(fn (callable $get, ?Jabatan $record): bool => blank($get('user_id')) && $record?->pucuk === null)
                ->maxLength(150),

            // B-3: teks bebas. Tidak ada enum, daftar pilihan, maupun validasi
            // terhadap daftar apa pun — hanya panjang maksimum kolomnya.
            TextInput::make('nama_jabatan')
                ->disabled(fn (?Jabatan $record): bool => $record?->pucuk !== null)
                ->label('Nama jabatan')
                ->placeholder('Ketua Ranting Melak Ulu')
                ->required()
                ->maxLength(255),

            Select::make('parent_id')
                ->disabled(fn (?Jabatan $record): bool => $record?->pucuk !== null)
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

            ...self::hak(),

            TextInput::make('urutan')
                ->label('Urutan tampil')
                ->helperText('Angka kecil tampil lebih dulu.')
                ->required()
                ->numeric()
                ->default(0),
        ]);
    }
}
