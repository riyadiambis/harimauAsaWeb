<?php

namespace App\Support;

/**
 * Enam tingkat sabuk beserta harimaunya, dari ART Pasal 2. Nomornya sama dengan
 * `members.tingkatan_urutan`.
 */
class Sabuk
{
    /** @var array<int, array{nama: string, warna: string, arti: string, alt: string}> */
    private const DAFTAR = [
        1 => ['nama' => 'Hitam atau polos', 'warna' => 'bg-sabuk-hitam', 'arti' => 'Murid baru. Seperti harimau yang baru tumbuh kuku.', 'alt' => 'Anak harimau, kuku mulai tumbuh'],
        2 => ['nama' => 'Kuning', 'warna' => 'bg-sabuk-kuning', 'arti' => 'Mulai berkembang. Harimau mulai tumbuh ekor.', 'alt' => 'Anak harimau dengan ekor panjang'],
        3 => ['nama' => 'Oren', 'warna' => 'bg-sabuk-oren', 'arti' => 'Kemampuan mulai terbentuk. Harimau mulai punya loreng.', 'alt' => 'Harimau remaja dengan loreng pertama'],
        4 => ['nama' => 'Merah, warga tingkat 1', 'warna' => 'bg-sabuk-merah1', 'arti' => 'Harimau muda yang mulai punya kekuatan dan tanggung jawab.', 'alt' => 'Harimau muda dengan loreng lengkap'],
        5 => ['nama' => 'Merah, warga tingkat 2', 'warna' => 'bg-sabuk-merah2', 'arti' => 'Harimau dewasa yang matang dalam kemampuan.', 'alt' => 'Harimau dewasa'],
        6 => ['nama' => 'Putih, warga tingkat 3', 'warna' => 'bg-sabuk-putih', 'arti' => 'Harimau putih. Ilmunya matang, bijaksana, dan mampu mengendalikan diri.', 'alt' => 'Harimau putih'],
    ];

    /**
     * @return array{nama: string, warna: string, arti: string, alt: string, gambar: string}
     */
    public static function ke(int $urutan): array
    {
        $urutan = max(1, min(6, $urutan));

        return [...self::DAFTAR[$urutan], 'gambar' => asset("gambar/harimau{$urutan}.webp")];
    }

    /**
     * @return array<int, array{nama: string, warna: string, arti: string, alt: string, gambar: string}>
     */
    public static function semua(): array
    {
        return array_map(self::ke(...), range(1, 6));
    }
}
