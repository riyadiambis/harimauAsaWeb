<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * BR-52: hak akses yang bisa dicentang satu per satu.
 *
 * Guru Besar dan Admin bukan bagian daftar ini. Keduanya pucuk, dan tetap
 * tersimpan di kolomnya sendiri di `users`.
 */
class Hak
{
    /** @var array<string, array{0: string, 1: string}> label, lalu isinya */
    public const RINCI = [
        'anggota' => ['Data anggota', 'Setujui pendaftar, ubah status, ranting, dan nomor WhatsApp'],
        'tingkat' => ['Tingkat dan sabuk', 'Naikkan tingkat, sabuk, dan nomor warga'],
        'absensi' => ['Absensi latihan', 'Tandai yang hadir'],
        'materi' => ['Materi jurus', 'Tambah dan ubah video'],
        'kabar' => ['Kabar', 'Tulis artikel dan pengumuman'],
        'galeri' => ['Galeri', 'Unggah dan urutkan foto'],
        'tagihan' => ['Tagihan dan pembayaran', 'Periksa bukti bayar, tagihan, dan kumpulan dana'],
        'kas' => ['Buku kas', 'Catat uang masuk dan keluar'],
        'lihat_kas' => ['Melihat kas', 'Hanya membaca, tidak bisa mengubah'],
        'struktur' => ['Susunan pengurus', 'Atur bagan, masa jabatan, cabang, dan ranting'],
    ];

    /** Hak yang bisa dibatasi ke satu cabang atau ranting. */
    public const BERWILAYAH = ['anggota', 'tingkat', 'absensi'];

    /** Dibawa jabatan Admin. Hanya Admin yang bisa menitipkannya. */
    public const ADMIN = 'admin';

    /** @var array<string, list<string>> kumpulan hak yang dulu satu kolom */
    public const PAKET = [
        'is_sekben' => ['anggota', 'tingkat', 'absensi', 'materi', 'tagihan', 'kas', 'struktur'],
        'is_editor' => ['kabar', 'galeri'],
        'is_pelatih' => ['absensi'],
    ];

    private const NAMA_PAKET = ['is_sekben' => 'Sekben Umum', 'is_editor' => 'Editor', 'is_pelatih' => 'Pelatih'];

    /**
     * @param  list<string>|null  $hanya
     * @return array<string, string>
     */
    public static function pilihan(?array $hanya = null): array
    {
        $semua = array_map(fn (array $h): string => $h[0], self::RINCI);

        return $hanya === null ? $semua : array_intersect_key($semua, array_flip($hanya));
    }

    /** @return array<string, string> */
    public static function keterangan(): array
    {
        return [...array_map(fn (array $h): string => $h[1], self::RINCI), self::ADMIN => 'Akun, pengaturan web, dan riwayat perubahan. Harus selalu ada orangnya'];
    }

    public static function label(string $hak): string
    {
        return $hak === self::ADMIN ? 'Admin' : (self::RINCI[$hak][0] ?? $hak);
    }

    /**
     * Membuang yang tidak dikenal dan menyamakan urutannya.
     *
     * @param  iterable<mixed>|null  $hak
     * @return list<string>
     */
    public static function rapikan(?iterable $hak): array
    {
        return array_values(array_intersect([...array_keys(self::RINCI), self::ADMIN], collect($hak)->all()));
    }

    /**
     * Diringkas memakai nama paketnya kalau lengkap: "Sekben Umum", bukan
     * tujuh label berderet.
     *
     * @param  list<string>  $hak
     * @return list<string>
     */
    public static function ringkas(array $hak): array
    {
        $nama = [];

        foreach (self::PAKET as $paket => $isi) {
            if (array_diff($isi, $hak) === []) {
                $nama[] = self::NAMA_PAKET[$paket];
                $hak = array_diff($hak, $isi);
            }
        }

        return [...$nama, ...array_map(self::label(...), array_values($hak))];
    }

    /** Untuk User::is_sekben dan sejenisnya. Tempatnya di sini karena Eloquent menganggap semua metode Attribute di model sebagai kolom. */
    public static function atributPaket(User $user, string $nama): Attribute
    {
        $isi = self::PAKET[$nama];

        return Attribute::make(
            get: fn (): bool => array_diff($isi, $user->semuaHak()) === [],
            set: function (mixed $nyala, array $kolom) use ($isi): array {
                $hak = json_decode($kolom['hak'] ?? '[]', true) ?? [];
                $hak = self::rapikan($nyala ? [...$hak, ...$isi] : array_diff($hak, $isi));

                return ['hak' => $hak === [] ? null : json_encode($hak)];
            },
        )->withoutObjectCaching();
    }
}
