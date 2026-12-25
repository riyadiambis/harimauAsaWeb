<?php

namespace App\Models;

use App\Exceptions\HakAdminException;
use App\Models\Concerns\MencatatAudit;
use App\Support\Hak;
use App\Support\Pucuk;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

// Kolom hak akses (is_guru_besar, is_admin, hak, hak_dari_jabatan) dan
// harus_ganti_sandi sengaja tidak fillable — hanya Admin yang boleh mengubahnya
// (B-6), jadi jangan sampai tertembus mass-assignment dari form pendaftaran.
#[Fillable(['nama', 'username', 'email', 'no_hp', 'password'])]
#[Hidden(['password', 'remember_token', 'dua_langkah_kunci', 'google_id', 'google_email'])]
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, MencatatAudit, Notifiable, SoftDeletes;

    /**
     * Menyamakan nilai awal instance baru dengan default kolom di database.
     * Tanpa ini, model yang baru dibuat mengembalikan null untuk kolom yang
     * tidak ikut di INSERT — dan pemeriksaan hak akses jadi null, bukan false.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_guru_besar' => false,
        'is_admin' => false,
        'harus_ganti_sandi' => false,
    ];

    /**
     * B-6: pemberian dan pencabutan hak akses, plus A-7: reset kata sandi.
     *
     * `harus_ganti_sandi` ikut diawasi supaya reset kata sandi meninggalkan
     * jejak — pelaku, target, waktu — tanpa pernah menyentuh sandinya. Kolom
     * `password` sengaja TIDAK ada di daftar ini: apa pun yang masuk sini ikut
     * tersalin ke `before`/`after` di audit_logs.
     *
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['nama', 'is_guru_besar', 'is_admin', 'hak', 'hak_dari_jabatan', 'harus_ganti_sandi', 'dua_langkah_sejak', 'google_sejak'];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dua_langkah_kunci' => 'encrypted',
            'dua_langkah_sejak' => 'datetime',
            'google_sejak' => 'datetime',
            'sandi_direset_pada' => 'datetime',
            'password' => 'hashed',
            'is_guru_besar' => 'boolean',
            'is_admin' => 'boolean',
            'hak' => 'array',
            'hak_dari_jabatan' => 'array',
            'harus_ganti_sandi' => 'boolean',
        ];
    }

    /**
     * B-14: sistem harus selalu punya minimal satu Admin.
     *
     * Dijaga di level model, bukan hanya di policy, karena ini invarian — sekali
     * dilanggar tidak ada lagi yang bisa mengatur hak akses, dan pemulihannya
     * harus lewat database langsung. Penghapusan akun ikut dijaga karena
     * menghapus Admin terakhir merusak invarian yang sama dengan mencabut
     * benderanya.
     */
    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            // Hanya pencabutan yang dijaga — pemberian hak admin selalu boleh.
            if (! $user->exists || ! $user->isDirty('is_admin') || $user->is_admin) {
                return;
            }

            if (auth()->id() === $user->getKey() && ! $user->adminLewatJabatan) {
                throw HakAdminException::cabutSendiri();
            }

            if ($user->adminTerakhir()) {
                throw HakAdminException::adminTerakhir();
            }
        });

        static::deleting(function (self $user): void {
            // Sengaja membaca nilai tersimpan, bukan nilai di memori: instance
            // bisa saja sudah dikotori percobaan pencabutan yang gagal, dan
            // is_admin = false di memori akan membuat pagar ini terlewat.
            if ((bool) $user->getOriginal('is_admin') && $user->adminTerakhir()) {
                throw HakAdminException::hapusAdminTerakhir();
            }
        });
    }

    /**
     * Filament menampilkan nama pengguna lewat kontrak ini. Tanpa itu ia mencari
     * kolom `name`, sedangkan kolom di aplikasi ini bernama `nama` — dan panel
     * gagal dengan TypeError saat menyusun avatar bawaannya.
     */
    public function getFilamentName(): string
    {
        return $this->nama;
    }

    /**
     * B-15: gerbang masuk panel pengelola.
     *
     * Yang boleh membuka /admin adalah pengguna dengan minimal satu hak akses.
     * Anggota biasa, yang tidak memegang satu pun, ditolak di pintu.
     *
     * Ini gerbang masuk saja. Apa yang boleh dilakukan di dalamnya tetap
     * ditentukan policy B-2, B-4, B-5, dan B-6; seorang Editor yang lolos ke
     * sini tetap tidak bisa mengubah sabuk atau hak akses siapa pun.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->punyaHakAkses();
    }

    /**
     * A-7: memasang sandi sementara dan memaksa penggantiannya.
     *
     * Sandinya diterima sebagai teks biasa lalu di-hash oleh cast `hashed`.
     * Ia TIDAK disimpan, dikembalikan, maupun dicatat di mana pun oleh metode
     * ini — pemanggilnya yang menampilkannya sekali di layar, lalu melupakannya.
     *
     * `harus_ganti_sandi` di luar #[Fillable] karena kolom sensitif tidak boleh
     * tertembus mass-assignment, jadi diset langsung. Perubahannya diawasi
     * kolomDiaudit(), sehingga baris audit lahir sendiri dari save() di bawah
     * (B-10) — berisi fakta bahwa reset terjadi, pelakunya, dan targetnya,
     * tanpa sandinya.
     */
    public function pasangSandiSementara(string $sandiSementara): void
    {
        $this->password = $sandiSementara;
        $this->harus_ganti_sandi = true;
        $this->sandi_direset_pada = now();
        // Kalau akunnya sempat dikuasai orang, pintu Google-nya ikut ditutup.
        $this->forceFill(['google_id' => null, 'google_email' => null, 'google_sejak' => null]);
        // "Ingat saya" di perangkat lama ikut mati. Sesinya diakhiri AuthenticateSession.
        $this->setRememberToken(Str::random(60));
        $this->save();
    }

    /** BR-45. Null berarti tautannya dilepas. */
    public function tautkanGoogle(?string $id, ?string $email = null): void
    {
        $this->forceFill(['google_id' => $id, 'google_email' => $id === null ? null : $email, 'google_sejak' => $id === null ? null : now()])->save();
    }

    /** Diisi HakJabatan: pergantian Admin lewat jabatannya boleh melepas milik sendiri. */
    private bool $adminLewatJabatan = false;

    /** @var EloquentCollection<int, Jabatan>|null */
    private ?EloquentCollection $jabatanBerlaku = null;

    public function lepasAdminLewatJabatan(): void
    {
        $this->adminLewatJabatan = true;
        $this->is_admin = false;
    }

    /**
     * BR-52: semua hak rinci yang sedang dipegang, langsung maupun dari jabatan.
     *
     * @return list<string>
     */
    public function semuaHak(): array
    {
        return Hak::rapikan([...($this->hak ?? []), ...($this->hak_dari_jabatan ?? [])]);
    }

    /**
     * Memegang satu hak. Kalau anggotanya disebut, wilayahnya ikut diperiksa.
     */
    public function punya(string $hak, ?Member $anggota = null): bool
    {
        if (! in_array($hak, $this->semuaHak(), true)) {
            return false;
        }

        if ($anggota === null) {
            return true;
        }

        $wilayah = $this->cakupan($hak);

        return $wilayah === null || in_array($anggota->ranting_id, $wilayah, true);
    }

    /**
     * Ranting yang dicakup satu hak. Null berarti semuanya. Hak yang diberikan
     * langsung ke orangnya tidak dibatasi wilayah.
     *
     * @return list<int>|null
     */
    public function cakupan(string $hak): ?array
    {
        if (in_array($hak, $this->hak ?? [], true)) {
            return null;
        }

        $ranting = [];

        foreach ($this->jabatanBerlaku() as $jabatan) {
            if (! in_array($hak, $jabatan->hakBerlaku(), true)) {
                continue;
            }

            if (($isi = $jabatan->cakupan()) === null) {
                return null;
            }

            $ranting = [...$ranting, ...$isi];
        }

        return array_values(array_unique($ranting));
    }

    /** Jabatan yang dipakainya menerima siswa ini. Yang paling dekat dengan rantingnya didahulukan. */
    public function jabatanPenerima(Member $siswa): ?string
    {
        return $this->jabatanBerlaku()
            ->filter(fn (Jabatan $j): bool => in_array('anggota', $j->hakBerlaku(), true) && (($isi = $j->cakupan()) === null || in_array($siswa->ranting_id, $isi, true)))
            ->sortBy(fn (Jabatan $j): int => match (true) {
                $j->pucuk !== null => 0, $j->ranting_id !== null => 1, $j->wilayah_id !== null => 2, default => 3
            })
            ->first()?->nama_jabatan;
    }

    /**
     * Jabatan di masa yang aktif, termasuk yang sedang diserahterimakan.
     *
     * @return EloquentCollection<int, Jabatan>
     */
    public function jabatanBerlaku(): EloquentCollection
    {
        return $this->jabatanBerlaku ??= Jabatan::whereRelation('periode', 'aktif', true)
            ->where(fn ($q) => $q->where('user_id', $this->id)->orWhere(fn ($q) => $q->where('serah_user_id', $this->id)->whereDate('serah_sampai', '>=', today())))
            ->orderBy('id')->get();
    }

    /**
     * Untuk ditampilkan ke pengurus: nama jabatannya, lalu hak yang diberikan
     * langsung.
     */
    public function daftarHakAkses(): string
    {
        return collect($this->hak_dari_jabatan ? $this->jabatanBerlaku()->filter(fn (Jabatan $j): bool => filled($j->hak) || $j->pucuk !== null)->pluck('nama_jabatan') : [])
            // Yang dari jabatan sudah tertulis nama jabatannya.
            ->when($this->is_guru_besar && ! in_array('guru_besar', $this->hak_dari_jabatan ?? [], true), fn (Collection $c) => $c->push('Guru Besar'))
            ->when($this->is_admin && ! in_array('admin', $this->hak_dari_jabatan ?? [], true), fn (Collection $c) => $c->push('Admin'))
            ->push(...Hak::ringkas(array_values(array_diff($this->hak ?? [], $this->hak_dari_jabatan ?? []))))
            ->unique()->implode(', ');
    }

    /** BR-55: Guru Besar, Ketua Perguruan, atau Wakil Ketua. */
    public function pucuk(): bool
    {
        return $this->is_admin || $this->is_guru_besar || Pucuk::dipegang($this) !== null;
    }

    /**
     * BR-49: hak yang boleh diberikan langsung ke orang. Pemberi hak lain
     * melakukannya lewat jabatan (BR-53).
     *
     * @return list<string>
     */
    public function hakYangBolehDiberi(): array
    {
        return $this->pucuk() ? array_keys(Hak::RINCI) : [];
    }

    /**
     * Ranting yang absensinya boleh diisi. Null berarti semuanya.
     *
     * @return list<int>|null
     */
    public function rantingAbsensi(): ?array
    {
        if ($this->is_guru_besar) {
            return null;
        }

        if (! $this->punya('absensi')) {
            return [];
        }

        // Yang mengurus semua anggota juga mengisi semua absensi.
        if ($this->punya('anggota') && $this->cakupan('anggota') === null) {
            return null;
        }

        // Pelatih tanpa wilayah di jabatannya: rantingnya sendiri saja.
        return $this->jabatanBerlaku()->flatMap(fn (Jabatan $j): array => $j->cakupan() ?? [])
            ->push($this->member?->ranting_id)->filter()->unique()->values()->all();
    }

    /**
     * Memegang minimal satu hak akses (B-15).
     *
     * Dipisah dari canAccessPanel() supaya tampilan bisa menanyakan hal yang
     * sama tanpa perlu memegang objek Panel. Satu sumber: tautan dan pintu
     * panel tidak mungkin berbeda pendapat.
     */
    public function punyaHakAkses(): bool
    {
        return $this->is_guru_besar || $this->is_admin || $this->semuaHak() !== [];
    }

    /**
     * Nama lama untuk sekumpulan hak, dipakai perintah pembuat akun dan akun
     * uji. Aturan di aplikasi memeriksa punya(), bukan ini.
     */
    protected function isSekben(): Attribute
    {
        return Hak::atributPaket($this, 'is_sekben');
    }

    protected function isEditor(): Attribute
    {
        return Hak::atributPaket($this, 'is_editor');
    }

    protected function isPelatih(): Attribute
    {
        return Hak::atributPaket($this, 'is_pelatih');
    }

    /**
     * Apakah dia satu-satunya Admin yang tersisa. Akun yang sudah di-soft-delete
     * tidak dihitung — scope bawaan SoftDeletes yang menyaringnya.
     */
    public function adminTerakhir(): bool
    {
        return static::query()
            ->where('is_admin', true)
            ->whereKeyNot($this->getKey())
            ->doesntExist();
    }

    /**
     * Aturan validasi username (A-1): 4–20 karakter, hanya a-z, 0-9, dan _.
     *
     * Dipakai bersama oleh form pendaftaran dan endpoint cek ketersediaan supaya
     * keduanya tidak pernah berbeda pendapat soal username mana yang sah.
     *
     * @return array<int, string>
     */
    public static function aturanUsername(): array
    {
        return ['required', 'string', 'min:4', 'max:20', 'regex:/^[a-z0-9_]+$/'];
    }

    /**
     * Username selalu disimpan lowercase supaya "Riyadi" dan "riyadi" tidak
     * jadi dua akun berbeda (A-10).
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => Str::lower($value),
        );
    }

    /** BR-56. */
    public function perluMelengkapi(): bool
    {
        return $this->member?->status === 'aktif' && (blank($this->no_hp) || $this->member->ranting_id === null);
    }

    /** Halaman pertama sesudah masuk. Pengurus langsung ke tempat kerjanya. */
    public function halamanAwal(): string
    {
        return $this->punyaHakAkses() ? url('/admin') : route('dasbor');
    }

    /** BR-36: siapa yang boleh melihat ringkasan kas tanpa nama. */
    public function bolehLihatLaporan(): bool
    {
        return $this->can('viewAny', Invoice::class) || Setting::nilai('laporan_untuk_anggota');
    }

    /** BR-30: apakah tingkatnya termasuk yang wajib iuran bulanan. */
    public function wajibIuran(): bool
    {
        return in_array($this->member?->tingkat_keanggotaan, Setting::nilai('tingkat_wajib_iuran'), true);
    }

    /**
     * Data keanggotaan: tingkat, sabuk, ranting, dan status (pending/aktif).
     *
     * @return HasOne<Member, $this>
     */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    /**
     * Jabatan struktural yang dipegang, bisa lebih dari satu dan terikat periode.
     *
     * @return HasMany<Jabatan, $this>
     */
    public function jabatan(): HasMany
    {
        return $this->hasMany(Jabatan::class);
    }
}
