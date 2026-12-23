<?php

namespace App\Filament\Resources\Anggota\Tables;

use App\Exceptions\HakAdminException;
use App\Models\Member;
use App\Support\DuaLangkah;
use App\Support\SandiSementara;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class AnggotaTable
{
    /**
     * Pilihan status untuk aksi "Ubah status" (B-5).
     *
     * `pending` sengaja TIDAK ada di sini. Status itu hanya bisa ditinggalkan
     * lewat aksi "Setujui" atau "Tolak pendaftar", dan tidak ada jalan kembali
     * ke sana. `ditolak` juga tidak ada: ia hanya untuk pendaftar (B-18).
     *
     * @return array<string, string>
     */
    private static function pilihanStatus(): array
    {
        return array_diff_key(Member::LABEL_STATUS, ['pending' => null, 'ditolak' => null]);
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            // Skenario uji 2: urutan bawaan memakai tingkatan_urutan, BUKAN enum
            // `tingkatan`. Kolom itu ada persis untuk ini — mengurutkan enum di
            // MySQL mengikuti urutan deklarasi, yang tidak dijamin sama dengan
            // urutan sabuk dan diam-diam berubah kalau enumnya disusun ulang.
            ->defaultSort('tingkatan_urutan', 'desc')
            // Nama dan ranting dibaca dari relasi; tanpa ini tiap baris memicu
            // query sendiri.
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'ranting']))
            ->columns([
                TextColumn::make('user.nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nia')
                    ->label('NIA')
                    // design-tokens: JetBrains Mono khusus angka, kode unik, NIA,
                    // dan no warga. Panel memakai --mono-font-family, yang
                    // diarahkan ke JetBrains Mono di AdminPanelProvider.
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    ->sortable()
                    // B-1: nia null selama pendaftar masih pending. Placeholder
                    // ini yang membuatnya terbaca sebagai keadaan yang wajar,
                    // bukan seperti kolom yang gagal terisi.
                    ->placeholder('Belum terbit'),

                TextColumn::make('no_warga')
                    ->label('No. warga')
                    ->fontFamily(FontFamily::Mono)
                    ->searchable()
                    // B-13: hanya berlaku untuk tingkat warga, jadi kosong pada
                    // sebagian besar baris. Disembunyikan secara bawaan supaya
                    // tabel tidak penuh kolom kosong.
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->placeholder('—'),

                TextColumn::make('tingkat_keanggotaan')
                    ->label('Tingkat')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Member::LABEL_TINGKAT_KEANGGOTAAN[$state] ?? $state)
                    ->color(fn (string $state): string => $state === 'warga' ? 'warning' : 'gray')
                    ->sortable(),

                TextColumn::make('tingkatan')
                    ->label('Sabuk')
                    // Peta label diambil dari model, yang isinya persis tabel
                    // "Peta tingkatan sabuk" di spek.
                    ->formatStateUsing(fn (string $state): string => Member::LABEL_TINGKATAN[$state] ?? $state)
                    // Diurutkan lewat kolom turunannya, bukan enumnya.
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('tingkatan_urutan', $direction)),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Member::LABEL_STATUS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'aktif' => 'success',
                        'pending' => 'warning',
                        'non_aktif', 'ditolak' => 'danger',
                        'alumni' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('ranting.nama')
                    ->label('Ranting')
                    ->searchable()
                    ->sortable()
                    ->placeholder('Belum ditentukan'),
            ])
            ->filters([
                SelectFilter::make('tingkat_keanggotaan')
                    ->label('Tingkat keanggotaan')
                    ->options(Member::LABEL_TINGKAT_KEANGGOTAAN),

                SelectFilter::make('tingkatan')
                    ->label('Tingkatan sabuk')
                    ->options(Member::LABEL_TINGKATAN),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Member::LABEL_STATUS),

                SelectFilter::make('ranting_id')
                    ->label('Ranting')
                    ->relationship('ranting', 'nama')
                    ->searchable()
                    ->preload(),
            ])
            // Aksi baris memakai tombol ikon bertooltip, bukan teks.
            //
            // Lima aksi berlabel teks tidak muat di 1440px: "Reset sandi"
            // terdorong seluruhnya keluar tepi wadah tabel dan hanya bisa
            // dicapai dengan menggulung tabel mendatar.
            //
            // Ini tidak melanggar larangan ikon di design-tokens: yang
            // dilarang ikon DEKORATIF sebagai pengisi ruang kosong,
            // sedangkan ini kontrol fungsional yang punya nama aksesibel.
            // Panel pengelola pun dikecualikan dari design-tokens oleh spek
            // fitur 02.
            //
            // ActionGroup (dropdown) sengaja TIDAK dipakai: membungkus aksi
            // di dalamnya membuat closure ->visible() berhenti dievaluasi
            // per baris, sehingga baris pending ikut menawarkan "Status"
            // dan baris warga kehilangan "No. warga".
            ->recordActions([
                ViewAction::make()->iconButton()->tooltip('Lihat rincian'),

                // --- B-5: menyetujui pendaftar ---------------------------
                //
                // Aksinya hanya menggeser status. NIA diterbitkan hook `saving`
                // di model Member (B-12), dan baris auditnya ditulis trait
                // MencatatAudit (B-10) — keduanya jalur yang sama dengan yang
                // dipakai Tinker dan seeder. Tidak ada logika penomoran maupun
                // pencatatan yang ditulis ulang di sini; kalau ada, ia akan
                // menyimpang diam-diam begitu aturannya berubah.
                Action::make('setujui')
                    ->label('Setujui')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->iconButton()
                    ->tooltip('Setujui pendaftar')
                    ->color('success')
                    // Policy B-5 sudah memuat syarat status === 'pending', jadi
                    // tombolnya hilang sendiri begitu pendaftarnya disetujui.
                    // Aksi yang tidak diizinkan TIDAK TAMPIL, bukan tampil lalu
                    // gagal saat diklik.
                    ->visible(fn (Member $record): bool => auth()->user()?->can('setujui', $record) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Setujui pendaftar ini?')
                    ->modalDescription('Statusnya menjadi aktif dan NIA-nya terbit. NIA tidak berubah lagi setelah diberikan.')
                    ->modalSubmitActionLabel('Setujui')
                    ->action(function (Member $record): void {
                        $record->status = 'aktif';
                        $record->save();

                        Notification::make()
                            ->success()
                            ->title('Pendaftar disetujui')
                            ->body("NIA {$record->fresh()->nia} diterbitkan untuk {$record->user->nama}.")
                            ->send();
                    }),

                Action::make('ubahData')
                    ->label('Ubah data')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->iconButton()
                    ->tooltip('Ubah nama dan nomor WhatsApp')
                    ->color('gray')
                    ->visible(fn (Member $record): bool => auth()->user()?->can('ubahData', $record) ?? false)
                    ->modalHeading(fn (Member $record): string => 'Ubah data '.$record->user->nama)
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn (Member $record): array => $record->user->only(['nama', 'no_hp']))
                    ->schema([
                        TextInput::make('nama')->label('Nama lengkap')->required()->maxLength(100),
                        TextInput::make('no_hp')->label('Nomor WhatsApp')->helperText('Contoh 081234567890. Boleh kosong.')->tel()->regex('/^(\+?62|0)8[0-9]{7,12}$/'),
                    ])
                    ->action(function (Member $record, array $data): void {
                        $record->user->update(['nama' => trim($data['nama']), 'no_hp' => $data['no_hp'] ?: null]);

                        Notification::make()->success()->title('Data disimpan')->send();
                    }),

                // --- B-18: menolak pendaftar -----------------------------
                Action::make('tolak')
                    ->label('Tolak')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->iconButton()
                    ->tooltip('Tolak pendaftar')
                    ->color('danger')
                    ->visible(fn (Member $record): bool => auth()->user()?->can('tolak', $record) ?? false)
                    ->modalHeading(fn (Member $record): string => 'Tolak '.$record->user->nama.'?')
                    ->modalDescription('NIA tidak terbit dan akunnya tidak bisa masuk. Alasannya tersimpan di riwayat perubahan.')
                    ->modalSubmitActionLabel('Tolak')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(500)->rows(3),
                    ])
                    ->action(function (Member $record, array $data): void {
                        $record->tolak($data['alasan']);

                        Notification::make()->success()->title('Pendaftar ditolak')->body($record->user->nama.' tidak bisa masuk.')->send();
                    }),

                // --- B-5: mengubah status ------------------------------------
                Action::make('ubahStatus')
                    ->label('Status')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->iconButton()
                    ->tooltip('Ubah status keanggotaan')
                    ->visible(fn (Member $record): bool => ! in_array($record->status, ['pending', 'ditolak'], true)
                        && (auth()->user()?->can('ubahStatus', $record) ?? false))
                    ->modalHeading('Ubah status keanggotaan')
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn (Member $record): array => ['status' => $record->status])
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(self::pilihanStatus())
                            ->required()
                            ->native(false)
                            // A-12: keduanya menutup akses masuk, jadi pengurus
                            // perlu tahu akibatnya sebelum menyimpan.
                            ->helperText('Non-aktif dan alumni sama-sama menutup akses masuk (A-12).'),
                    ])
                    ->action(function (Member $record, array $data): void {
                        $sebelum = $record->status;
                        $record->status = $data['status'];
                        $record->save();

                        Notification::make()
                            ->success()
                            ->title('Status diperbarui')
                            ->body(sprintf(
                                '%s: %s → %s.',
                                $record->user->nama,
                                Member::LABEL_STATUS[$sebelum] ?? $sebelum,
                                $record->labelStatus(),
                            ))
                            ->send();
                    }),

                // --- B-2: ubah tingkat keanggotaan & sabuk -------------------
                //
                // B-2 mengecualikan Admin, berbeda dari A-7 di bawah yang justru
                // menyertakannya. Keduanya ada di resource yang sama, jadi jangan
                // disamakan hanya karena berdekatan.
                Action::make('ubahTingkatSabuk')
                    ->label('Tingkat')
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->iconButton()
                    ->tooltip('Ubah tingkat & sabuk')
                    ->visible(fn (): bool => auth()->user()?->can('ubahTingkatDanSabuk', Member::class) ?? false)
                    ->modalHeading('Ubah tingkat keanggotaan & sabuk')
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn (Member $record): array => [
                        'tingkat_keanggotaan' => $record->tingkat_keanggotaan,
                        'tingkatan' => $record->tingkatan,
                    ])
                    ->schema([
                        Select::make('tingkat_keanggotaan')
                            ->label('Tingkat keanggotaan')
                            ->options(Member::LABEL_TINGKAT_KEANGGOTAAN)
                            ->required()
                            ->native(false)
                            ->helperText('Naik ke Warga mengisi tanggal naik warga otomatis (B-7). Turun ke Anggota mengosongkan nomor warga dan tanggal itu.'),

                        Select::make('tingkatan')
                            ->label('Tingkatan sabuk')
                            ->options(Member::LABEL_TINGKATAN)
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (Member $record, array $data): void {
                        $sebelum = $record->labelTingkatKeanggotaan().' · '.$record->labelTingkatan();

                        $record->tingkat_keanggotaan = $data['tingkat_keanggotaan'];
                        // Lewat mutator `tingkatan` di model, yang mengisi
                        // tingkatan_urutan. JANGAN menghitung urutannya di sini.
                        $record->tingkatan = $data['tingkatan'];
                        $record->save();

                        Notification::make()
                            ->success()
                            ->title('Tingkat & sabuk diperbarui')
                            ->body(sprintf(
                                '%s: %s → %s · %s.',
                                $record->user->nama,
                                $sebelum,
                                $record->labelTingkatKeanggotaan(),
                                $record->labelTingkatan(),
                            ))
                            ->send();
                    }),

                // --- B-2 + B-13: nomor kartu tanda warga ---------------------
                //
                // Policy isiNoWarga sudah memuat syarat tingkat === 'warga',
                // jadi tombolnya hilang sendiri pada anggota biasa (B-13).
                Action::make('isiNoWarga')
                    ->label('No. warga')
                    ->icon(Heroicon::OutlinedIdentification)
                    ->iconButton()
                    ->tooltip('Isi nomor kartu tanda warga')
                    ->visible(fn (Member $record): bool => auth()->user()?->can('isiNoWarga', $record) ?? false)
                    ->modalHeading('Isi nomor kartu tanda warga')
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn (Member $record): array => ['no_warga' => $record->no_warga])
                    ->schema([
                        TextInput::make('no_warga')
                            ->label('Nomor warga')
                            ->helperText('Tepat 8 digit angka, disalin dari kartu tanda warga fisik.')
                            // Aturan validasinya diambil dari model, sumber yang
                            // sama dengan yang dipakai halaman profil anggota —
                            // supaya keduanya tidak pernah berbeda pendapat.
                            ->rules(fn (Member $record): array => Member::aturanNoWarga($record->id)),
                    ])
                    ->action(function (Member $record, array $data): void {
                        $record->no_warga = $data['no_warga'] ?: null;
                        $record->save();

                        Notification::make()
                            ->success()
                            ->title('Nomor warga disimpan')
                            ->body($record->user->nama.': '.($record->no_warga ?? 'dikosongkan').'.')
                            ->send();
                    }),

                // --- B-21: ranting -------------------------------------------
                //
                // Wilayah tidak ikut dipilih — ia turunan dari ranting, jadi
                // ikut terisi sendiri di halaman rincian.
                Action::make('ubahRanting')
                    ->label('Ranting')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->iconButton()
                    ->tooltip('Tentukan ranting')
                    ->visible(fn (Member $record): bool => auth()->user()?->can('ubahRanting', $record) ?? false)
                    ->modalHeading(fn (Member $record): string => 'Ranting '.$record->user->nama)
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn (Member $record): array => ['ranting_id' => $record->ranting_id])
                    ->schema([
                        Select::make('ranting_id')
                            ->label('Ranting')
                            ->relationship('ranting', 'nama')
                            ->placeholder('Tidak terikat ranting')
                            ->searchable()
                            ->preload()
                            ->helperText('Cabangnya mengikuti ranting, tidak diisi terpisah.'),
                    ])
                    ->action(function (Member $record, array $data): void {
                        $record->ranting_id = $data['ranting_id'] ?: null;
                        $record->save();

                        Notification::make()
                            ->success()
                            ->title('Ranting disimpan')
                            ->body($record->user->nama.': '.($record->ranting?->nama ?? 'tidak terikat ranting').'.')
                            ->send();
                    }),

                // --- B-6: hak akses ------------------------------------------
                //
                // Admin SAJA. Guru Besar dan Sekben yang berkuasa di B-2, B-4,
                // dan B-5 justru tidak bisa menyentuh ini.
                Action::make('ubahHakAkses')
                    ->label('Hak akses')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->iconButton()
                    ->tooltip('Ubah hak akses')
                    ->visible(fn (Member $record): bool => auth()->user()?->can('ubahHakAkses', $record->user) ?? false)
                    ->modalHeading(fn (Member $record): string => 'Hak akses '.$record->user->nama)
                    ->modalSubmitActionLabel('Simpan')
                    ->fillForm(fn (Member $record): array => $record->user->only(
                        'is_editor', 'is_guru_besar', 'is_sekben', 'is_admin',
                    ))
                    ->schema([
                        Toggle::make('is_editor')->label('Editor'),
                        Toggle::make('is_guru_besar')->label('Guru Besar'),
                        Toggle::make('is_sekben')->label('Sekben Umum'),
                        Toggle::make('is_admin')
                            ->label('Admin')
                            ->helperText('B-14: hak admin tidak bisa dicabut sendiri, dan admin terakhir tidak bisa dicabut.'),
                    ])
                    ->action(function (Member $record, array $data): void {
                        $user = $record->user;

                        foreach (['is_editor', 'is_guru_besar', 'is_sekben', 'is_admin'] as $kolom) {
                            $user->{$kolom} = (bool) $data[$kolom];
                        }

                        try {
                            $user->save();
                        } catch (HakAdminException $e) {
                            // Pagar B-14 hidup di model dan melempar. Tanpa
                            // tangkapan ini pengurus melihat halaman galat.
                            Notification::make()
                                ->danger()
                                ->title('Hak akses tidak jadi diubah')
                                ->body($e->getMessage())
                                ->persistent()
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title('Hak akses diperbarui')
                            ->body($user->nama.': '.($user->daftarHakAkses() ?: 'tanpa hak akses'))
                            ->send();
                    }),

                // --- A-7: reset kata sandi -----------------------------------
                //
                // PERHATIKAN: A-7 menyebut Guru Besar, Sekben Umum, DAN Admin —
                // berbeda dari B-2 dan B-5 di atas yang mengecualikan Admin.
                // Policy-nya pun beda objek: resetSandi ada di UserPolicy karena
                // yang disentuh kolom di `users`, bukan di `members`.
                Action::make('resetSandi')
                    ->label('Reset sandi')
                    ->icon(Heroicon::OutlinedKey)
                    ->iconButton()
                    ->tooltip('Reset kata sandi')
                    ->color('danger')
                    ->visible(fn (Member $record): bool => auth()->user()?->can('resetSandi', $record->user) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Reset kata sandi anggota ini?')
                    ->modalDescription('Sandi lamanya langsung tidak berlaku. Sandi sementara ditampilkan SEKALI sesudah ini — salin dulu sebelum menutupnya, karena tidak bisa dilihat lagi.')
                    ->modalSubmitActionLabel('Reset')
                    ->action(function (Member $record): void {
                        $sandi = SandiSementara::buat();

                        // Model yang memasang dan meng-hash-nya; baris audit
                        // lahir sendiri dari perubahan harus_ganti_sandi, tanpa
                        // sandinya (B-10 lewat A-7).
                        $record->user->pasangSandiSementara($sandi);

                        // Satu-satunya tempat sandi ini pernah muncul. Ia tidak
                        // disimpan, tidak ditulis ke log, dan tidak ada di audit
                        // log — begitu notifikasi ini ditutup, ia hilang.
                        Notification::make()
                            ->warning()
                            ->title('Sandi sementara untuk '.$record->user->nama)
                            ->body($sandi.'

Salin sekarang dan kirim lewat WhatsApp. Dia akan dipaksa menggantinya saat masuk.')
                            ->persistent()
                            ->send();
                    }),

                // --- A-13: membantu yang kehilangan HP autentikatornya -----
                Action::make('matikanDuaLangkah')
                    ->label('Matikan kode dua langkah')
                    ->icon(Heroicon::OutlinedDevicePhoneMobile)
                    ->iconButton()
                    ->tooltip('Matikan kode dua langkah')
                    ->color('danger')
                    ->visible(fn (Member $record): bool => auth()->user()?->can('matikanDuaLangkah', $record->user) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Matikan kode dua langkah orang ini?')
                    ->modalDescription('Pastikan yang meminta memang orangnya, misalnya lewat telepon. Sesudah ini akunnya bisa dibuka dengan kata sandi saja sampai ia memasangnya lagi.')
                    ->modalSubmitActionLabel('Matikan')
                    ->action(function (Member $record): void {
                        DuaLangkah::matikan($record->user);
                        Notification::make()->success()->title('Kode dua langkah dimatikan')->send();
                    }),
            ])
            // Sesudah pendaftaran dibuka, yang menunggu bisa puluhan sekaligus.
            ->checkIfRecordIsSelectableUsing(fn (Member $record): bool => auth()->user()?->can('setujui', $record) ?? false)
            ->toolbarActions([
                BulkAction::make('setujuiTerpilih')
                    ->label('Setujui yang dipilih')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->can('ubahStatus', Member::class) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Setujui semua yang dipilih?')
                    ->modalDescription('Pastikan kamu mengenal setiap orangnya. Statusnya menjadi aktif dan NIA-nya terbit.')
                    ->modalSubmitActionLabel('Setujui')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        // Satu per satu lewat model, supaya nomor induk dan
                        // riwayat perubahannya lahir seperti persetujuan biasa.
                        $jumlah = $records->filter(function (Member $member): bool {
                            if (! (auth()->user()?->can('setujui', $member) ?? false)) {
                                return false;
                            }

                            $member->status = 'aktif';

                            return $member->save();
                        })->count();

                        Notification::make()->success()->title("{$jumlah} pendaftar disetujui")->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada anggota')
            ->emptyStateDescription('Anggota muncul di sini begitu ada yang mendaftar lewat halaman daftar.');
    }
}
