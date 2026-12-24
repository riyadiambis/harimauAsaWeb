<?php

namespace App\Support;

use App\Models\Jabatan;
use Illuminate\Support\Collection;

/**
 * BR-51: letak kotak di bagan pengurus, dalam piksel dari pojok kiri atas.
 *
 * Yang sudah digeser orang memakai letak tersimpannya. Sisanya dihitung.
 */
class TataBagan
{
    public const LEBAR = 230;

    public const TINGGI = 130;

    private const SELA_X = 30;

    private const SELA_Y = 70;

    /**
     * @param  Collection<int, Jabatan>  $akar  hasil Jabatan::pohon()
     * @return array<int, array{x: int, y: int, induk: ?int, dampingi: bool}>
     */
    public static function letak(Collection $akar): array
    {
        $semua = self::ratakan($akar);

        if ($semua->every(fn (Jabatan $j): bool => $j->pos_x === null)) {
            $hasil = [];
            $kiri = 0;

            foreach ($akar as $satu) {
                $kiri = self::susun($satu, $kiri, 0, $hasil) + self::SELA_X;
            }
        } else {
            $hasil = $semua->filter(fn (Jabatan $j): bool => $j->pos_x !== null)
                ->mapWithKeys(fn (Jabatan $j): array => [$j->id => ['x' => $j->pos_x, 'y' => (int) $j->pos_y]])->all();

            // Yang baru ditambah dicarikan tempat kosong di bawah atasannya.
            // Urutannya dari atas, jadi letak atasannya selalu sudah ada.
            foreach ($semua as $j) {
                $hasil[$j->id] ??= self::tempatKosong($hasil, $hasil[$j->parent_id] ?? null, $j->pendamping);
            }
        }

        // Pojok kirinya selalu nol, walau kotaknya digeser melewati tepi.
        $x = min(array_column($hasil, 'x') ?: [0]);
        $y = min(array_column($hasil, 'y') ?: [0]);

        return $semua->mapWithKeys(fn (Jabatan $j): array => [$j->id => [
            'x' => $hasil[$j->id]['x'] - $x,
            'y' => $hasil[$j->id]['y'] - $y,
            'induk' => $j->parent_id,
            'dampingi' => $j->pendamping,
        ]])->all();
    }

    /**
     * Garis dari tiap atasan ke bawahannya, sebagai isi `d` pada SVG.
     *
     * @param  array<int, array{x: int, y: int, induk: ?int, dampingi: bool}>  $letak
     */
    public static function garis(array $letak): string
    {
        $d = '';

        foreach ($letak as $k) {
            $a = $letak[$k['induk']] ?? null;

            if ($a !== null) {
                $d .= self::jalur($a, $k);
            }
        }

        return $d;
    }

    /**
     * Pendamping, dan kotak yang ditaruh sejajar atasannya, disambung dari
     * samping. Sisanya dari bawah atasan. Pasangannya ada di susun-jabatan.blade.php.
     *
     * @param  array{x: int, y: int, dampingi: bool}  $a
     * @param  array{x: int, y: int, dampingi: bool}  $k
     */
    private static function jalur(array $a, array $k): string
    {
        $kanan = $k['x'] >= $a['x'] + self::LEBAR;

        if (($k['dampingi'] || $k['y'] < $a['y'] + self::TINGGI) && ($kanan || $a['x'] >= $k['x'] + self::LEBAR)) {
            $dari = $a['x'] + ($kanan ? self::LEBAR : 0);
            $ke = $k['x'] + ($kanan ? 0 : self::LEBAR);

            return "M{$dari} ".($a['y'] + self::TINGGI / 2).'H'.(($dari + $ke) / 2).'V'.($k['y'] + self::TINGGI / 2)."H{$ke}";
        }

        $bawah = $a['y'] + self::TINGGI;

        return 'M'.($a['x'] + self::LEBAR / 2)." {$bawah}V".(($bawah + $k['y']) / 2).'H'.($k['x'] + self::LEBAR / 2)."V{$k['y']}";
    }

    /**
     * Satu kotak beserta semua yang ada di bawahnya.
     *
     * @param  array<int, array{x: int, y: int, induk: ?int, dampingi: bool}>  $letak
     * @return list<int>
     */
    public static function keturunan(array $letak, int $id): array
    {
        $hasil = [$id];

        foreach ($letak as $anak => $k) {
            if ($k['induk'] === $id) {
                array_push($hasil, ...self::keturunan($letak, $anak));
            }
        }

        return $hasil;
    }

    /**
     * @param  Collection<int, Jabatan>  $akar
     * @return Collection<int, Jabatan>
     */
    private static function ratakan(Collection $akar): Collection
    {
        return $akar->toBase()->flatMap(fn (Jabatan $j): array => [$j, ...self::ratakan($j->children)->all()])->values();
    }

    /**
     * Bawahannya dijajarkan dulu, lalu atasannya di tengah-tengah mereka.
     *
     * @param  array<int, array{x: int, y: int}>  $hasil
     * @return int tepi kanan yang sudah terpakai
     */
    private static function susun(Jabatan $j, int $kiri, int $tingkat, array &$hasil): int
    {
        [$samping, $bawahan] = $j->children->partition('pendamping');
        $kanan = $kiri;

        foreach ($bawahan as $anak) {
            $kanan = self::susun($anak, $kanan, $tingkat + 1, $hasil) + self::SELA_X;
        }

        $x = $bawahan->isEmpty()
            ? $kiri
            : intdiv($hasil[$bawahan->first()->id]['x'] + $hasil[$bawahan->last()->id]['x'], 2);
        $hasil[$j->id] = ['x' => $x, 'y' => $tingkat * (self::TINGGI + self::SELA_Y)];
        $tepi = max($kiri + self::LEBAR, $kanan - self::SELA_X);
        $jarak = self::LEBAR + self::SELA_X;

        // Pendamping setinggi atasannya, dibagi ke kiri dan kanan supaya
        // seimbang. Yang punya bawahan sendiri selalu di luar sebelah kanan.
        [$berbawahan, $lepas] = $samping->partition(fn (Jabatan $s): bool => $s->children->isNotEmpty());
        $diKiri = intdiv($lepas->count(), 2);

        // Sisi kirinya melewati batas: semua yang sudah tersusun digeser.
        if (($kurang = $kiri - ($x - $diKiri * $jarak)) > 0) {
            foreach (self::idBawahan($j) as $id) {
                $hasil[$id]['x'] += $kurang;
            }

            $x += $kurang;
            $tepi += $kurang;
        }

        foreach ($lepas->values() as $n => $satu) {
            $hasil[$satu->id] = ['x' => $x + ($n < $diKiri ? $n - $diKiri : $n - $diKiri + 1) * $jarak, 'y' => $hasil[$j->id]['y']];
        }

        $tepi = max($tepi, $x + ($lepas->count() - $diKiri) * $jarak + self::LEBAR);

        foreach ($berbawahan as $satu) {
            $tepi = self::susun($satu, $tepi + self::SELA_X, $tingkat, $hasil);
        }

        return $tepi;
    }

    /**
     * Kotak ini dan bawahannya yang sudah tersusun, tanpa pendampingnya sendiri.
     *
     * @return list<int>
     */
    private static function idBawahan(Jabatan $j): array
    {
        return [$j->id, ...$j->children->where('pendamping', false)->flatMap(fn (Jabatan $anak): array => self::ratakan(collect([$anak]))->pluck('id')->all())];
    }

    /**
     * @param  array<int, array{x: int, y: int}>  $terpakai
     * @param  array{x: int, y: int}|null  $atasan
     * @return array{x: int, y: int}
     */
    private static function tempatKosong(array $terpakai, ?array $atasan, bool $dampingi): array
    {
        $x = $atasan['x'] ?? 0;
        $y = $atasan === null ? 0 : $atasan['y'] + ($dampingi ? 0 : self::TINGGI + self::SELA_Y);

        while (collect($terpakai)->contains(fn (array $k): bool => abs($k['x'] - $x) < self::LEBAR + 10 && abs($k['y'] - $y) < self::TINGGI + 10)) {
            $x += self::LEBAR + self::SELA_X;
        }

        return ['x' => $x, 'y' => $y];
    }
}
