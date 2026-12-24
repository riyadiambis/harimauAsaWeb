<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Setting;

/**
 * BR-59: pedoman latihan per kenaikan sabuk. Isinya di database, bukan di kode,
 * karena repo web ini terbuka untuk umum.
 */
class Pedoman
{
    private const KUNCI = 'pedoman_latihan';

    /** Nomor sabuk asal (`tingkatan_urutan`) => nama jenjangnya. */
    public const JENJANG = [1 => 'Hitam ke kuning', 2 => 'Kuning ke oren', 3 => 'Oren ke merah'];

    public const BAGIAN = ['fisik' => 'Fisik', 'teknik' => 'Teknik', 'jurus' => 'Jurus', 'keasaan' => 'Ke-ASA-an'];

    /** @return array<string, string> kunci "1_fisik", isinya satu materi per baris */
    public static function isi(): array
    {
        return (array) Setting::ambil(self::KUNCI, []);
    }

    public static function ada(): bool
    {
        return self::isi() !== [];
    }

    /** @return array<int, array<string, list<string>>> */
    public static function semua(): array
    {
        $isi = self::isi();
        $hasil = [];

        foreach (self::JENJANG as $n => $_) {
            foreach (self::BAGIAN as $kunci => $nama) {
                $hasil[$n][$nama] = array_values(array_filter(array_map(trim(...), explode("\n", $isi["{$n}_{$kunci}"] ?? ''))));
            }
        }

        return $hasil;
    }

    /** @param  array<string, ?string>  $baru */
    public static function simpan(array $baru): bool
    {
        $baru = array_filter(array_map(fn (?string $t): string => trim(str_replace("\r", '', (string) $t)), $baru), filled(...));
        ksort($baru);
        $lama = self::isi();
        ksort($lama);

        if ($baru === $lama) {
            return false;
        }

        $baru === []
            ? Setting::where('setting_key', self::KUNCI)->delete()
            : Setting::updateOrCreate(['setting_key' => self::KUNCI], ['value' => $baru]);

        AuditLog::catat('pengaturan', Setting::class, 0, [self::KUNCI => count($lama).' bagian'], [self::KUNCI => 'Diperbarui, '.count($baru).' bagian']);

        return true;
    }
}
