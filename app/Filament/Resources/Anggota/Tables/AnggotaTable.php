<?php

namespace App\Filament\Resources\Anggota\Tables;

use App\Exceptions\HakAdminException;
use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use App\Support\DuaLangkah;
use App\Support\Hak;
use App\Support\Pengesahan;
use App\Support\Pucuk;
use App\Support\SandiSementara;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Js;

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

    /** Tanpa baris: apakah ia mengurus hal ini sama sekali. Dengan baris: untuk orang itu. */
    private static function boleh(string $aturan, ?Member $record = null): bool
    {
        return auth()->user()?->can($aturan, $record ?? Member::class) ?? false;
    }

    private static function pucukBisaDiubah(string $pucuk, User $target): bool
    {
        if (! auth()->user()?->is_admin) {
            return false;
        }

        $kotak = Pucuk::kotak()->get($pucuk);

        return $kotak === null || ($target->{Pucuk::KOLOM[$pucuk]} && $kotak->user_id !== $target->id);
    }

    /** BR-41: yang berhak mengubah memilih langsung di barisnya, yang lain hanya membaca. */
    private static function kolomSabuk(): Column
    {
        if (self::boleh('ubahTingkatDanSabuk')) {
            return self::pilihan('tingkatan', 'Sabuk')
                ->options(Member::LABEL_TINGKATAN)
                ->selectablePlaceholder(false)
                ->rules(['required'])
                ->disabled(fn (Member $record): bool => ! self::boleh('ubahTingkatDanSabuk', $record))
                ->updateStateUsing(function (Member $record, string $state): string {
                    $record->pasangSabuk($state);
                    $record->save();

                    return $state;
                })
                ->extraInputAttributes(fn (Member $record): array => self::tanya($record, 'Sabuk', collect(Member::LABEL_TINGKATAN)
                    ->filter(fn (string $label, string $sabuk): bool => Member::sabukWarga($sabuk) !== $record->berkartuWarga())
                    ->map(fn (): string => $record->berkartuWarga()
                        ? "Turunkan {$record->user->nama} dari Warga? Nomor warga dan tanggal pengesahannya ikut dikosongkan."
                        : "Naikkan {$record->user->nama} ke Warga? Sesudah ini ia ikut membayar kas.")
                    ->all()))
                ->afterStateUpdated(fn (Member $record) => self::kabari($record, 'Sabuk', $record->labelTingkatan()))
                ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('tingkatan_urutan', $direction));
        }

        return TextColumn::make('tingkatan')
            ->label('Sabuk')
            // Peta label diambil dari model, yang isinya persis tabel
            // "Peta tingkatan sabuk" di spek.
            ->formatStateUsing(fn (string $state): string => Member::LABEL_TINGKATAN[$state] ?? $state)
            // Diurutkan lewat kolom turunannya, bukan enumnya.
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('tingkatan_urutan', $direction));
    }

    private static function kolomStatus(): Column
    {
        if (self::boleh('ubahStatus')) {
            return self::pilihan('status', 'Status')
                // Menunggu dan Ditolak tidak bisa dipilih kembali (B-5, B-18).
                ->options(fn (Member $record): array => match ($record->status) {
                    'pending' => ['pending' => 'Menunggu', 'aktif' => 'Aktif'],
                    'ditolak' => ['ditolak' => 'Ditolak'],
                    default => self::pilihanStatus(),
                })
                ->selectablePlaceholder(false)
                ->rules(['required'])
                ->disabled(fn (Member $record): bool => $record->status === 'ditolak' || ! (auth()->user()?->can('ubahStatus', $record) ?? false))
                ->extraInputAttributes(fn (Member $record): array => self::tanya($record, 'Status', match ($record->status) {
                    'pending' => ['aktif' => "Setujui {$record->user->nama}? NIA-nya terbit dan tidak berubah lagi."],
                    'aktif' => [
                        'non_aktif' => "Jadikan {$record->user->nama} Non-aktif? Ia tidak bisa masuk lagi.",
                        'alumni' => "Jadikan {$record->user->nama} Alumni? Ia tidak bisa masuk lagi.",
                    ],
                    default => [],
                }))
                ->afterStateUpdated(fn (Member $record) => self::kabari($record, 'Status', $record->labelStatus()
                    .($record->wasChanged('nia') ? ', NIA '.$record->nia : '')))
                ->sortable();
        }

        return TextColumn::make('status')
            ->label('Status')
            ->badge()
            ->formatStateUsing(fn (string $state): string => $state === 'pending' ? 'Menunggu' : (Member::LABEL_STATUS[$state] ?? $state))
            ->color(fn (string $state): string => match ($state) {
                'aktif' => 'success',
                'pending' => 'warning',
                'non_aktif', 'ditolak' => 'danger',
                'alumni' => 'gray',
                default => 'gray',
            })
            ->sortable();
    }

    private static function kolomRanting(): Column
    {
        if (self::boleh('ubahStatus')) {
            // Sekali baca untuk semua baris.
            $ranting = once(fn (): array => Ranting::orderBy('nama')->pluck('nama', 'id')->all());

            return self::pilihan('ranting_id', 'Ranting')
                ->options($ranting)
                ->disabled(fn (Member $record): bool => ! self::boleh('ubahRanting', $record))
                ->placeholder('Belum ditentukan')
                ->extraInputAttributes(fn (Member $record): array => self::tanya($record, 'Ranting', []))
                ->afterStateUpdated(fn (Member $record) => self::kabari($record, 'Ranting', $ranting[$record->ranting_id] ?? 'belum ditentukan'))
                ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('ranting', fn (Builder $q) => $q->where('nama', 'like', "%{$search}%")))
                ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy(Ranting::select('nama')->whereColumn('ranting.id', 'members.ranting_id'), $direction));
        }

        return TextColumn::make('ranting.nama')
            ->label('Ranting')
            ->searchable()
            ->sortable()
            ->placeholder('Belum ditentukan');
    }

    private static function pilihan(string $kolom, string $label): SelectColumn
    {
        return SelectColumn::make($kolom)->label($label)->extraCellAttributes(['class' => 'sel-pilihan sel-'.$kolom]);
    }

    /**
     * Pilihan yang akibatnya besar ditanya dulu di browser, sebab dropdown mudah
     * tersentuh tidak sengaja. Kalau batal, pilihannya kembali seperti semula.
     *
     * @param  array<string, string>  $pertanyaan
     * @return array<string, string>
     */
    private static function tanya(Member $record, string $label, array $pertanyaan): array
    {
        // Warnanya ikut pilihan yang sedang tampil.
        $atribut = ['aria-label' => e("{$label} {$record->user->nama}"), 'x-bind:data-nilai' => 'state'];

        if ($pertanyaan !== []) {
            $daftar = Js::from($pertanyaan);
            $atribut['x-on:change.capture'] = "if (({$daftar})[\$el.value] && ! window.confirm(({$daftar})[\$el.value])) { \$el.value = state ?? ''; \$event.stopImmediatePropagation() }";
        }

        return $atribut;
    }

    private static function kabari(Member $record, string $apa, string $menjadi): void
    {
        Notification::make()->success()->title("{$apa} {$record->user->nama}: {$menjadi}")->send();
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->stackedOnMobile()
            ->description(fn (): ?string => ! self::boleh('ubahStatus') && auth()->user()?->is_admin ? 'Sabuk, status, dan ranting diubah oleh Guru Besar atau Sekretaris.' : null)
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
                    // BR-48: supaya kelihatan siapa yang sandinya masih dari pengurus.
                    ->description(fn (Member $record): ?string => $record->user?->harus_ganti_sandi && (auth()->user()?->can('resetSandi', $record->user) ?? false) ? 'Sandi masih sementara' : null)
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

                self::kolomSabuk(),

                // Terbaca dari sabuknya (BR-61), jadi disembunyikan secara bawaan.
                TextColumn::make('tingkat_keanggotaan')
                    ->label('Tingkat')
                    ->formatStateUsing(fn (string $state): string => Member::LABEL_TINGKAT_KEANGGOTAAN[$state] ?? $state)
                    ->toggleable(isToggledHiddenByDefault: true),

                self::kolomStatus(),

                self::kolomRanting(),
            ])
            ->filters([

                SelectFilter::make('tingkat_keanggotaan')
                    ->label('Siswa atau Warga')
                    ->options(Member::LABEL_TINGKAT_KEANGGOTAAN),

                SelectFilter::make('tingkatan')
                    ->label('Tingkatan sabuk')
                    ->options(Member::LABEL_TINGKATAN),

                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Member::LABEL_STATUS),

                Filter::make('belum_disahkan')
                    ->label('Warga belum disahkan')
                    ->query(fn (Builder $query): Builder => $query->whereKey(Pengesahan::menunggu()->pluck('id'))),

                Filter::make('sandi_sementara')
                    ->label('Sandi masih sementara')
                    ->query(fn (Builder $query): Builder => $query->whereRelation('user', 'harus_ganti_sandi', true)),

                SelectFilter::make('ranting_id')
                    ->label('Ranting')
                    ->relationship('ranting', 'nama')
                    ->searchable()
                    ->preload(),
            ])
            // Satu tombol "Ubah" berisi pilihan bertulisan. Deretan ikon tanpa nama
            // dulu memenuhi tabel dan ujungnya terpotong. Yang tidak boleh atau
            // tidak cocok untuk baris itu tidak ikut tampil.
            ->recordActions([
                ActionGroup::make([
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

                    ViewAction::make()->label('Lihat rincian'),

                    // BR-60: parafnya terbaca saat QR kartunya dipindai.
                    Action::make('sahkan')
                        ->label('Sahkan Warga')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('success')
                        ->visible(fn (Member $record): bool => ! Pengesahan::sah($record) && (auth()->user()?->can('sahkan', $record) ?? false))
                        ->requiresConfirmation()
                        ->modalHeading(fn (Member $record): string => "Sahkan {$record->user->nama}?")
                        ->modalDescription(fn (Member $record): string => "{$record->kedudukan()}, NIW {$record->no_warga}, disahkan {$record->tanggal_naik_warga->translatedFormat('j F Y')}. Namamu menjadi paraf di QR kartunya.")
                        ->modalSubmitActionLabel('Sahkan')
                        ->action(function (Member $record): void {
                            Pengesahan::sahkan($record, auth()->user());

                            Notification::make()->success()->title($record->user->nama.' disahkan')->send();
                        }),

                    // BR-57: kartunya bisa dilihat, dipasangi foto, dan diunduh.
                    Action::make('kartu')
                        ->label('Kartu')
                        ->icon(Heroicon::OutlinedIdentification)
                        ->visible(fn (Member $record): bool => $record->berhakKartu() && (auth()->user()?->can('kelolaKartu', $record) ?? false))
                        ->url(fn (Member $record): string => route('kartu.lihat', $record)),

                    // --- B-18: menolak pendaftar -----------------------------
                    Action::make('tolak')
                        ->label('Tolak pendaftar')
                        ->icon(Heroicon::OutlinedXCircle)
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

                    // BR-61: semua data orangnya di satu formulir. Yang tidak
                    // berhak diubah tidak ikut tampil, dan tidak ikut disimpan.
                    Action::make('ubahData')
                        ->label('Ubah data')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->color('gray')
                        ->visible(fn (Member $record): bool => self::boleh('ubahData', $record) || self::boleh('ubahTingkatDanSabuk', $record))
                        ->modalHeading(fn (Member $record): string => 'Ubah data '.$record->user->nama)
                        ->modalSubmitActionLabel('Simpan')
                        ->fillForm(fn (Member $record): array => [
                            ...$record->user->only(['nama', 'no_hp']),
                            ...$record->only(['tingkatan', 'no_warga']),
                            'tanggal_naik_warga' => $record->tanggal_naik_warga?->toDateString(),
                        ])
                        ->schema([
                            TextInput::make('nama')->label('Nama lengkap')->required()->maxLength(100)
                                ->visible(fn (Member $record): bool => self::boleh('ubahData', $record)),
                            TextInput::make('no_hp')->label('Nomor WhatsApp')->helperText('Contoh 081234567890. Boleh kosong.')->tel()->regex('/^(\+?62|0)8[0-9]{7,12}$/')
                                ->visible(fn (Member $record): bool => self::boleh('ubahData', $record)),
                            Select::make('tingkatan')
                                ->label('Sabuk')
                                ->options(Member::LABEL_TINGKATAN)
                                ->required()
                                ->native()
                                ->selectablePlaceholder(false)
                                ->live()
                                ->helperText(fn (Member $record, ?string $state): ?string => match (true) {
                                    Member::sabukWarga($state) === $record->berkartuWarga() => null,
                                    $record->berkartuWarga() => 'Turun dari Warga. Nomor warga dan tanggal pengesahannya dikosongkan.',
                                    default => 'Naik menjadi Warga. Sesudah ini ia ikut membayar kas.',
                                })
                                ->visible(fn (Member $record): bool => self::boleh('ubahTingkatDanSabuk', $record)),
                            TextInput::make('no_warga')
                                ->label('Nomor warga (NIW)')
                                ->helperText('Tepat 8 angka.')
                                // Sumbernya model, sama dengan halaman profil anggota.
                                ->rules(fn (Member $record): array => Member::aturanNoWarga($record->id))
                                ->visible(fn (Member $record, Get $get): bool => self::boleh('ubahTingkatDanSabuk', $record) && Member::sabukWarga($get('tingkatan'))),
                            DatePicker::make('tanggal_naik_warga')
                                ->label('Tanggal pengesahan')
                                ->helperText('Kosong berarti hari ini.')
                                ->maxDate(today())
                                ->visible(fn (Member $record, Get $get): bool => self::boleh('ubahTingkatDanSabuk', $record) && Member::sabukWarga($get('tingkatan'))),
                        ])
                        ->action(function (Member $record, array $data): void {
                            DB::transaction(function () use ($record, $data): void {
                                if (array_key_exists('nama', $data)) {
                                    $record->user->update(['nama' => trim($data['nama']), 'no_hp' => $data['no_hp'] ?: null]);
                                }

                                if (array_key_exists('tingkatan', $data)) {
                                    $record->pasangSabuk($data['tingkatan']);

                                    if ($record->berkartuWarga()) {
                                        $record->no_warga = $data['no_warga'] ?? null ?: null;
                                        $record->tanggal_naik_warga = $data['tanggal_naik_warga'] ?? null ?: $record->tanggal_naik_warga;
                                    }

                                    $record->save();
                                }
                            });

                            Notification::make()->success()->title('Data '.$record->user->nama.' disimpan')->send();
                        }),

                    ActionGroup::make([
                        // --- BR-43: tanggal kenaikan sabuk ---------------------------
                        Action::make('riwayatSabuk')
                            ->label('Riwayat sabuk')
                            ->icon(Heroicon::OutlinedCalendarDays)
                            ->visible(fn (Member $record): bool => self::boleh('ubahTingkatDanSabuk', $record))
                            ->modalHeading(fn (Member $record): string => 'Riwayat sabuk '.$record->user->nama)
                            ->modalDescription('Kenaikan berikutnya tercatat sendiri saat sabuknya diubah. Di sini untuk mengisi yang lama atau membetulkan tanggal.')
                            ->modalSubmitActionLabel('Simpan')
                            ->fillForm(fn (Member $record): array => ['riwayat' => $record->riwayatSabuk()->orderBy('tanggal')->get(['tingkatan', 'tanggal'])->map(fn ($r): array => ['tingkatan' => $r->tingkatan, 'tanggal' => $r->tanggal->toDateString()])->all()])
                            ->schema([
                                Repeater::make('riwayat')
                                    ->hiddenLabel()
                                    ->addActionLabel('Tambah sabuk')
                                    ->reorderable(false)
                                    ->defaultItems(0)
                                    ->maxItems(count(Member::LABEL_TINGKATAN))
                                    ->columns(2)
                                    ->schema([
                                        Select::make('tingkatan')->label('Sabuk')->options(Member::LABEL_TINGKATAN)->required()->distinct()->native(),
                                        DatePicker::make('tanggal')->label('Sejak tanggal')->required()->maxDate(today()),
                                    ]),
                            ])
                            ->action(function (Member $record, array $data): void {
                                DB::transaction(function () use ($record, $data): void {
                                    $record->riwayatSabuk()->delete();
                                    $record->riwayatSabuk()->createMany($data['riwayat'] ?? []);
                                });

                                Notification::make()->success()->title('Riwayat sabuk disimpan')->send();
                            }),

                        // --- B-6: hak akses ------------------------------------------
                        //
                        // Admin semuanya, Guru Besar sebagian (BR-49). Sekben tidak.
                        Action::make('ubahHakAkses')
                            ->label('Hak akses')
                            ->icon(Heroicon::OutlinedShieldCheck)
                            ->visible(fn (Member $record): bool => auth()->user()?->can('ubahHakAkses', $record->user) ?? false)
                            ->modalHeading(fn (Member $record): string => 'Hak akses '.$record->user->nama)
                            ->modalSubmitActionLabel('Simpan')
                            ->modalDescription(fn (Member $record): ?string => $record->user->hak_dari_jabatan
                                ? 'Dari jabatannya sudah: '.implode(', ', Hak::ringkas($record->user->hak_dari_jabatan)).'. Yang itu diubah di Susunan pengurus.'
                                : 'Untuk pengurus, sebaiknya haknya dititipkan ke jabatannya di Susunan pengurus.')
                            ->fillForm(fn (Member $record): array => $record->user->only('hak', 'is_guru_besar', 'is_admin'))
                            ->schema([
                                CheckboxList::make('hak')
                                    ->label('Hak yang diberikan langsung')
                                    ->options(Hak::pilihan())
                                    ->descriptions(Hak::keterangan())
                                    ->columns(['sm' => 2]),
                                // Sesudah jabatannya ada, pucuk hanya berganti lewat persetujuan
                                // (BR-55). Di sini tinggal melepas yang menyala tanpa jabatan.
                                Toggle::make('is_guru_besar')->label('Guru Besar')->helperText('Mengurus anggota, jabatan, dan mengangkat pengurus.')
                                    ->visible(fn (Member $record): bool => self::pucukBisaDiubah('guru_besar', $record->user)),
                                Toggle::make('is_admin')
                                    ->label('Admin')
                                    ->visible(fn (Member $record): bool => self::pucukBisaDiubah('admin', $record->user))
                                    ->helperText('Hak admin tidak bisa dicabut sendiri, dan admin terakhir tidak bisa dicabut.'),
                            ])
                            ->action(function (Member $record, array $data): void {
                                $user = $record->user;
                                $user->hak = Hak::rapikan(array_intersect($data['hak'] ?? [], auth()->user()->hakYangBolehDiberi())) ?: null;

                                // Dua ini hanya milik Admin, apa pun yang dikirim browser.
                                foreach (Pucuk::KOLOM as $pucuk => $kolom) {
                                    if (self::pucukBisaDiubah($pucuk, $user)) {
                                        $user->{$kolom} = (bool) ($data[$kolom] ?? $user->{$kolom});
                                    }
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
                    ])->dropdown(false),
                ])
                    ->label('Ubah')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->color('gray')
                    ->dropdownPlacement('bottom-end'),
            ])
            // Sesudah pendaftaran dibuka, yang menunggu bisa puluhan sekaligus.
            ->checkIfRecordIsSelectableUsing(fn (Member $record): bool => (auth()->user()?->can('setujui', $record) ?? false)
                || (! Pengesahan::sah($record) && (auth()->user()?->can('sahkan', $record) ?? false)))
            ->toolbarActions([
                BulkAction::make('sahkanTerpilih')
                    ->label('Sahkan Warga yang dipilih')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->can('sahkan', Member::class) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading('Sahkan semua yang dipilih?')
                    ->modalDescription('Periksa dulu datanya. Namamu menjadi paraf di QR kartu mereka.')
                    ->modalContent(fn (Collection $records): View => view('filament.daftar-pengesahan', ['warga' => $records->filter(fn (Member $m): bool => Pengesahan::siap($m) && ! Pengesahan::sah($m))]))
                    ->modalSubmitActionLabel('Sahkan')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $jumlah = $records->filter(fn (Member $member): bool => Pengesahan::sahkan($member, auth()->user()))->count();

                        Notification::make()->success()->title("{$jumlah} Warga disahkan")->send();
                    }),

                BulkAction::make('setujuiTerpilih')
                    ->label('Setujui pendaftar yang dipilih')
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
