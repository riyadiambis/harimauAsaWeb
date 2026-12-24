<?php

namespace App\Models;

use App\Exceptions\HakAdminException;
use App\Models\Concerns\MencatatAudit;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

// Kolom hak akses (is_editor, is_guru_besar, is_sekben, is_admin) dan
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
        'is_editor' => false,
        'is_guru_besar' => false,
        'is_sekben' => false,
        'is_admin' => false,
        'is_pelatih' => false,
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
        return ['nama', 'is_editor', 'is_guru_besar', 'is_sekben', 'is_admin', 'is_pelatih', 'harus_ganti_sandi', 'dua_langkah_sejak', 'google_sejak'];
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
            'password' => 'hashed',
            'is_editor' => 'boolean',
            'is_guru_besar' => 'boolean',
            'is_sekben' => 'boolean',
            'is_admin' => 'boolean',
            'is_pelatih' => 'boolean',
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

            if (auth()->id() === $user->getKey()) {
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
     * Yang boleh membuka /admin adalah pengguna dengan minimal satu dari empat
     * kolom hak akses bernilai true. Anggota biasa — yang tidak memegang satu
     * pun — ditolak di pintu.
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

    /**
     * Nama hak akses yang dipegang, untuk ditampilkan ke pengurus.
     */
    public function daftarHakAkses(): string
    {
        return collect([
            'is_pelatih' => 'Pelatih',
            'is_editor' => 'Editor',
            'is_guru_besar' => 'Guru Besar',
            'is_sekben' => 'Sekben Umum',
            'is_admin' => 'Admin',
        ])->filter(fn (string $label, string $kolom): bool => (bool) $this->{$kolom})
            ->values()
            ->implode(', ');
    }

    /**
     * BR-49: hak yang boleh diberikan orang ini. Admin semuanya. Guru Besar
     * tidak bisa mengangkat Admin atau Guru Besar lain.
     *
     * @return array<int, string>
     */
    public function hakYangBolehDiberi(): array
    {
        return match (true) {
            (bool) $this->is_admin => ['is_pelatih', 'is_editor', 'is_guru_besar', 'is_sekben', 'is_admin'],
            (bool) $this->is_guru_besar => ['is_pelatih', 'is_editor', 'is_sekben'],
            default => [],
        };
    }

    /**
     * Ranting yang absensinya boleh diisi. Null berarti semuanya.
     *
     * @return array<int, int>|null
     */
    public function rantingAbsensi(): ?array
    {
        if ($this->is_guru_besar || $this->is_sekben) {
            return null;
        }

        if (! $this->is_pelatih) {
            return [];
        }

        return $this->jabatan()->whereRelation('periode', 'aktif', true)->whereNotNull('ranting_id')->pluck('ranting_id')
            ->push($this->member?->ranting_id)->filter()->unique()->values()->all();
    }

    /**
     * Apakah dia memegang minimal satu dari empat bendera hak akses (B-15).
     *
     * Dipisah dari canAccessPanel() supaya tampilan bisa menanyakan hal yang
     * sama tanpa perlu memegang objek Panel — tautan "Panel pengelola" di
     * halaman depan memakai metode ini. Satu sumber kebenaran: tautan dan pintu
     * panel tidak mungkin berbeda pendapat.
     */
    public function punyaHakAkses(): bool
    {
        return $this->is_editor
            || $this->is_pelatih
            || $this->is_guru_besar
            || $this->is_sekben
            || $this->is_admin;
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
