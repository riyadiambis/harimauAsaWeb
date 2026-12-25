<?php

namespace App\Models;

use App\Exceptions\KasException;
use App\Models\Concerns\MencatatAudit;
use App\Support\PenomoranNia;
use App\Support\Sabuk;
use Carbon\CarbonInterface;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// tingkatan_urutan sengaja TIDAK fillable — nilainya diturunkan dari `tingkatan`
// lewat mutator di bawah, tidak pernah diketik manual.
#[Fillable([
    'user_id',
    'nia',
    'no_warga',
    'tingkat_keanggotaan',
    'tingkatan',
    'ranting_id',
    'tanggal_gabung',
    'tanggal_naik_warga',
    'status',
    'persetujuan',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, MencatatAudit;

    /**
     * Sejalan dengan default kolom di database, supaya instance baru tidak
     * mengembalikan null sebelum di-reload. tingkatan_urutan dipasang menyertai
     * tingkatan karena default di sini tidak melewati mutator.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'tingkat_keanggotaan' => 'anggota',
        'tingkatan' => 'hitam_polos',
        'tingkatan_urutan' => 1,
    ];

    /**
     * Aturan validasi `no_warga` (B-13): tepat 8 digit angka dan unik.
     *
     * Berbeda dari `nia` yang digenerate sistem, nomor ini disalin manual dari
     * kartu tanda warga fisik yang sudah ada — jadi validasilah yang menjaga
     * bentuknya, bukan generator.
     *
     * `digits:8` menolak karakter non-angka apa pun, termasuk tanda plus dan
     * titik desimal, jadi "0012 3456" maupun "+1234567" tidak lolos.
     *
     * @return array<int, mixed>
     */
    public static function aturanNoWarga(?int $abaikanId = null): array
    {
        return [
            'nullable',
            'digits:8',
            Rule::unique('members', 'no_warga')->ignore($abaikanId),
        ];
    }

    /**
     * B-2 (tingkat, sabuk, no_warga) dan B-5 (status).
     *
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['tingkat_keanggotaan', 'tingkatan', 'no_warga', 'status', 'ranting_id'];
    }

    /**
     * Peta tingkatan sabuk → urutan. Sumbernya tabel di
     * docs/fitur/02-anggota-struktur.md.
     */
    public const URUTAN_TINGKATAN = [
        'hitam_polos' => 1,
        'kuning' => 2,
        'oren' => 3,
        'merah_warga_1' => 4,
        'merah_warga_2' => 5,
        'putih_warga_3' => 6,
    ];

    /**
     * Nama tampilan tiap tingkatan.
     */
    public const LABEL_TINGKATAN = [
        'hitam_polos' => 'Hitam polos',
        'kuning' => 'Kuning',
        'oren' => 'Oren',
        'merah_warga_1' => 'Merah (Warga 1)',
        'merah_warga_2' => 'Merah (Warga 2)',
        'putih_warga_3' => 'Putih (Warga 3)',
    ];

    /**
     * Nama tampilan tingkat keanggotaan. Dua sumbu terpisah — ini yang
     * menentukan kewajiban kas, bukan sabuk maupun hak akses.
     */
    public const LABEL_TINGKAT_KEANGGOTAAN = [
        'anggota' => 'Anggota',
        'warga' => 'Warga',
    ];

    /**
     * Nama tampilan status. "Menunggu persetujuan" mengikuti kalimat yang sudah
     * dipakai A-6 di halaman masuk, supaya pengurus dan pendaftar membaca istilah
     * yang sama.
     */
    public const LABEL_STATUS = [
        'pending' => 'Menunggu persetujuan',
        'aktif' => 'Aktif',
        'non_aktif' => 'Non-aktif',
        'alumni' => 'Alumni',
        'ditolak' => 'Ditolak',
    ];

    /** Siapa yang menyetujui pendaftarannya. */
    public const LABEL_PERSETUJUAN = [
        'sendiri' => 'Sendiri, sudah 18 tahun ke atas',
        'wali' => 'Orang tua atau wali, belum 18 tahun',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_gabung' => 'date',
            'tanggal_naik_warga' => 'date',
            'disahkan_pada' => 'datetime',
            'dipindai_terakhir' => 'datetime',
            'diterima_pada' => 'datetime',
            'tingkatan_urutan' => 'integer',
        ];
    }

    /**
     * B-1: nomor induk diberikan begitu pendaftaran disetujui — yaitu saat
     * status beranjak dari `pending`. Dipasang di event `saving` supaya berlaku
     * lewat jalur mana pun, dan supaya nomornya ikut tertulis di query yang
     * sama, bukan lewat UPDATE kedua.
     *
     * Unique index pada `nia` yang menjadi penjamin akhir: kalau dua persetujuan
     * terjadi bersamaan dan menghitung nomor yang sama, yang kedua gagal dan
     * perlu diulang — bukan menghasilkan nomor kembar.
     */
    protected static function booted(): void
    {
        static::saving(function (self $member): void {
            // B-18: yang ditolak ikut keluar dari `pending`, tapi tidak pernah
            // disetujui, jadi tidak boleh mendapat nomor.
            if ($member->nia !== null || in_array($member->status, ['pending', 'ditolak'], true)) {
                return;
            }

            $member->nia = PenomoranNia::berikutnya(
                ($member->tanggal_gabung ?? now())->year
            );
        });

        // BR-65: siapa yang menerima pendaftarnya, untuk ditunjukkan saat QR siswa dipindai.
        static::updating(function (self $member): void {
            $penerima = auth()->user();

            if ($penerima instanceof User && $member->getOriginal('status') === 'pending' && $member->status === 'aktif') {
                $member->diterima_oleh = $penerima->nama;
                $member->diterima_sebagai = $penerima->jabatanPenerima($member);
                $member->diterima_pada = now();
            }
        });

        // B-7: naik ke tingkat `warga` mengisi `tanggal_naik_warga`.
        //
        // Dipasang di model dan bukan di aksi panel, dengan alasan yang sama
        // seperti penomoran nia di atas: supaya jalur mana pun — panel, tinker,
        // perintah artisan — berperilaku sama. Aksi yang menuliskannya sendiri
        // akan menyimpang diam-diam begitu aturannya berubah.
        //
        // TIDAK ada logika penagihan di sini. Kapan tagihan pertama terbit
        // dihitung fitur 03 dari tanggal ini; yang jadi tanggung jawab model
        // hanyalah memastikan tanggalnya terisi benar.
        static::saving(function (self $member): void {
            // Hanya perpindahan tingkat pada baris yang sudah ada. Baris baru
            // tidak sedang "naik" dari mana pun.
            if (! $member->exists || ! $member->isDirty('tingkat_keanggotaan')) {
                return;
            }

            if ($member->tingkat_keanggotaan === 'warga') {
                $member->tanggal_naik_warga ??= now()->toDateString();

                return;
            }

            // Turun kembali ke `anggota`: keduanya dikosongkan.
            //
            // `no_warga` karena B-13 menyebutnya hanya berlaku untuk tingkat
            // warga. `tanggal_naik_warga` karena tanggal basi berbahaya — kalau
            // orangnya naik warga lagi nanti, fitur 03 akan membaca tanggal
            // lama dan penagihannya mundur. Nomor kartu fisiknya tetap ada di
            // tangan yang bersangkutan, jadi bisa diketik ulang saat naik lagi.
            $member->no_warga = null;
            $member->tanggal_naik_warga = null;
        });

        // BR-43: ganti sabuk lewat jalur mana pun mencatat tanggalnya. Yang baru
        // dinaikkan hari ini lalu dibetulkan di hari yang sama dianggap salah
        // tekan, jadi tidak ditinggalkan di riwayat.
        static::updated(function (self $member): void {
            if (! $member->wasChanged('tingkatan')) {
                return;
            }

            $member->riwayatSabuk()->whereDate('tanggal', today())
                ->whereIn('tingkatan', array_keys(array_filter(self::URUTAN_TINGKATAN, fn (int $u): bool => $u > $member->tingkatan_urutan)))
                ->delete();
            $member->riwayatSabuk()->firstOrCreate(['tingkatan' => $member->tingkatan], ['tanggal' => today()]);
        });
    }

    /**
     * B-18: menolak pendaftar. Alasannya wajib dan disimpan di audit log, yang
     * barisnya tidak pernah diubah.
     */
    public function tolak(string $alasan): void
    {
        if (trim($alasan) === '') {
            throw KasException::alasanKosong();
        }

        $this->status = 'ditolak';
        $this->denganAlasan(trim($alasan))->save();
    }

    /**
     * Menetapkan `tingkatan` sekaligus mengisi `tingkatan_urutan`, supaya
     * pengurutan "tertinggi ke terendah" tidak bergantung pada urutan enum MySQL.
     */
    protected function tingkatan(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => [
                'tingkatan' => $value,
                'tingkatan_urutan' => self::URUTAN_TINGKATAN[$value] ?? 1,
            ],
        );
    }

    public function labelTingkatan(): string
    {
        return self::LABEL_TINGKATAN[$this->tingkatan] ?? $this->tingkatan;
    }

    public function labelTingkatKeanggotaan(): string
    {
        return self::LABEL_TINGKAT_KEANGGOTAAN[$this->tingkat_keanggotaan]
            ?? $this->tingkat_keanggotaan;
    }

    public function labelStatus(): string
    {
        return self::LABEL_STATUS[$this->status] ?? $this->status;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<RiwayatSabuk, $this>
     */
    public function riwayatSabuk(): HasMany
    {
        return $this->hasMany(RiwayatSabuk::class);
    }

    /**
     * Perjalanan sabuknya dari awal sampai yang dipakai sekarang. Yang belum
     * dicatat tanggalnya tetap tampil kalau itu sabuknya sekarang.
     *
     * @return Collection<int, array{sabuk: array<string, string>, tanggal: ?CarbonInterface, sekarang: bool}>
     */
    public function perjalananSabuk(): Collection
    {
        $tanggal = $this->riwayatSabuk->pluck('tanggal', 'tingkatan');

        return collect(self::URUTAN_TINGKATAN)
            ->filter(fn (int $urutan, string $sabuk): bool => $urutan === $this->tingkatan_urutan || ($urutan < $this->tingkatan_urutan && $tanggal->has($sabuk)))
            ->map(fn (int $urutan, string $sabuk): array => [
                'sabuk' => Sabuk::ke($urutan),
                'tanggal' => $tanggal->get($sabuk),
                'sekarang' => $urutan === $this->tingkatan_urutan,
            ])->values()->toBase();
    }

    /** BR-65: datanya boleh diperiksa lewat QR. Siswa hanya lewat QR yang masih hidup. */
    public function bisaDiperiksa(): bool
    {
        return $this->status === 'aktif' && $this->nia !== null && $this->user !== null;
    }

    /** BR-63: hanya Warga aktif. Siswa cukup bernomor, supaya tidak dikira Warga. */
    public function berhakKartu(): bool
    {
        return $this->berkartuWarga() && $this->bisaDiperiksa();
    }

    /** BR-61: sabuk merah ke atas berarti Warga, jadi tingkatnya tidak dipilih terpisah. */
    public function pasangSabuk(string $tingkatan): void
    {
        $this->tingkatan = $tingkatan;
        $this->tingkat_keanggotaan = self::sabukWarga($tingkatan) ? 'warga' : 'anggota';
    }

    public static function sabukWarga(?string $tingkatan): bool
    {
        return (self::URUTAN_TINGKATAN[$tingkatan] ?? 0) >= 4;
    }

    /** Sudah disahkan sabuknya sebagai Warga, jadi berhak atas Kartu Tanda Warga. */
    public function berkartuWarga(): bool
    {
        return $this->tingkat_keanggotaan === 'warga';
    }

    /** Tulisan di baris Kedudukan pada Kartu Tanda Warga. */
    public function kedudukan(): string
    {
        return [4 => 'Warga Tingkat I', 5 => 'Warga Tingkat II', 6 => 'Warga Tingkat III'][$this->tingkatan_urutan] ?? 'Warga';
    }

    /** Kode acak di QR kartunya, dibuat saat pertama dibutuhkan. */
    public function kodeKartu(bool $baru = false): string
    {
        if ($this->kode_kartu === null || $baru) {
            $this->kode_kartu = Str::random(32);
            $this->save();
        }

        return $this->kode_kartu;
    }

    /**
     * @return BelongsTo<Ranting, $this>
     */
    public function ranting(): BelongsTo
    {
        return $this->belongsTo(Ranting::class);
    }

    /**
     * A-6, A-12, dan B-18: kenapa akun ini tidak boleh masuk, atau null kalau
     * boleh. Dipakai pintu masuk dan pemeriksaan di tiap halaman.
     */
    public function alasanTidakBolehMasuk(): ?string
    {
        return match ($this->status) {
            'pending' => 'Akun kamu masih menunggu persetujuan pengurus.',
            'non_aktif', 'alumni' => 'Akun kamu sedang tidak aktif. Hubungi pengurus kalau ini keliru.',
            // Ia tidak pernah aktif, jadi pesannya tidak boleh berbunyi
            // "sedang tidak aktif".
            'ditolak' => 'Pendaftaranmu belum bisa disetujui. Hubungi pengurus untuk menanyakan alasannya.',
            default => null,
        };
    }
}
