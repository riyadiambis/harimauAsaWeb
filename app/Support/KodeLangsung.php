<?php

namespace App\Support;

use App\Models\Member;

/**
 * BR-64: QR yang hanya berlaku sebentar, dibuka dari akun pemiliknya. Gambar
 * atau tangkapan layarnya cepat basi, jadi orang lain tidak bisa memakainya.
 */
class KodeLangsung
{
    /** QR di layar pemiliknya diganti tiap sekian detik. */
    public const GANTI = 25;

    /** Lebih panjang dari jeda gantinya, untuk sinyal yang lambat. */
    private const BERLAKU = 60;

    public static function alamat(Member $member): string
    {
        $kini = now()->getTimestamp();

        return route('kartu.periksa', ['kode' => $member->kodeKartu(), 'l' => $kini.'.'.self::tanda($member, $kini)]);
    }

    /** true masih berlaku, false sudah lewat atau palsu, null bukan QR langsung. */
    public static function berlaku(Member $member, mixed $kode): ?bool
    {
        if (! is_string($kode) || $kode === '') {
            return null;
        }

        [$saat, $tanda] = [...explode('.', $kode, 2), ''];
        $umur = now()->getTimestamp() - (int) $saat;

        return ctype_digit($saat) && $umur >= 0 && $umur <= self::BERLAKU && hash_equals(self::tanda($member, (int) $saat), $tanda);
    }

    private static function tanda(Member $member, int $saat): string
    {
        return substr(hash_hmac('sha256', "{$member->kode_kartu}|{$saat}", 'kartu-langsung|'.config('app.key')), 0, 16);
    }
}
