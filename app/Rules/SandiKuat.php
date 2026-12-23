<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;

/**
 * Menolak sandi yang ditebak orang pertama kali, tanpa mewajibkan simbol.
 */
class SandiKuat implements ValidationRule
{
    private const UMUM = [
        'password', 'passw0rd', 'qwertyui', 'qwertyuiop', 'asdfghjk', 'asdfghjkl', 'abcdefgh', 'iloveyou',
        'sayang', 'sayangku', 'bismillah', 'alhamdulillah', 'indonesia', 'kalimantan', 'rahasia', 'katasandi',
        'harimau', 'harimauasa', 'harimau_asa', 'pencaksilat', 'silat', 'kuntau', 'admin', 'administrator', 'qwerty', 'abc', 'abcd',
    ];

    public function __construct(private ?string $username = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $sandi = Str::lower((string) $value);
        // Angka di ujung kata umum tidak membuatnya sulit: harimau123.
        $inti = preg_replace('/^[\d\W_]+|[\d\W_]+$/', '', $sandi);

        if (ctype_digit($sandi) && strlen($sandi) < 12) {
            $fail('Kata sandi ini hanya angka, jadi mudah ditebak. Tambahkan beberapa huruf.');
        } elseif (count(array_unique(str_split($sandi))) < 4 || in_array($sandi, self::UMUM, true) || in_array($inti, self::UMUM, true)) {
            $fail('Kata sandi ini terlalu umum dan mudah ditebak. Coba gabungkan dua atau tiga kata.');
        } elseif ($this->username !== null && $this->username !== '' && str_contains($sandi, Str::lower($this->username))) {
            $fail('Kata sandi tidak boleh memuat username-mu.');
        }
    }
}
