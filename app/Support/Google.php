<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Masuk dengan Google (OpenID Connect, alur server dengan PKCE).
 *
 * Yang diminta hanya nomor akun dan alamat emailnya. Tidak ada token Google
 * yang disimpan, jadi web ini tidak bisa membuka apa pun di akun orangnya.
 */
class Google
{
    private const SESI = 'google';

    public static function aktif(): bool
    {
        return filled(config('services.google.id')) && filled(config('services.google.rahasia'));
    }

    /** @param 'masuk'|'tautkan' $tujuan */
    public static function mulai(string $tujuan, ?int $userId = null): string
    {
        $sesi = ['tujuan' => $tujuan, 'user' => $userId, 'state' => Str::random(40), 'nonce' => Str::random(40), 'pkce' => Str::random(64), 'sampai' => now()->addMinutes(10)->timestamp];
        session([self::SESI => $sesi]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.id'),
            'redirect_uri' => route('google.kembali'),
            'response_type' => 'code',
            'scope' => 'openid email',
            'state' => $sesi['state'],
            'nonce' => $sesi['nonce'],
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $sesi['pkce'], true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            // HP pinjaman sering memegang beberapa akun.
            'prompt' => 'select_account',
        ]);
    }

    /**
     * Permintaan yang sedang berjalan, sekali pakai. Null kalau bukan browser
     * ini yang memulainya atau sudah lewat sepuluh menit.
     *
     * @return array{tujuan: string, user: ?int, nonce: string, pkce: string}|null
     */
    public static function ambilSesi(string $state): ?array
    {
        $sesi = session()->pull(self::SESI);

        return is_array($sesi) && $state !== '' && hash_equals($sesi['state'], $state) && $sesi['sampai'] >= now()->timestamp ? $sesi : null;
    }

    /**
     * Menukar kode dengan identitas orangnya. Tokennya datang langsung dari
     * Google lewat https, jadi yang diperiksa penerbit, tujuan, umur, dan nonce.
     *
     * @param  array{nonce: string, pkce: string}  $sesi
     * @return array{id: string, email: ?string}|null
     */
    public static function identitas(string $kode, array $sesi): ?array
    {
        try {
            $jawaban = Http::asForm()->connectTimeout(5)->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'code' => $kode,
                'client_id' => config('services.google.id'),
                'client_secret' => config('services.google.rahasia'),
                'redirect_uri' => route('google.kembali'),
                'grant_type' => 'authorization_code',
                'code_verifier' => $sesi['pkce'],
            ]);
        } catch (ConnectionException) {
            Log::warning('Google tidak bisa dihubungi');

            return null;
        }

        if ($jawaban->failed()) {
            Log::warning('Google menolak kode masuk', ['kode' => $jawaban->status(), 'galat' => $jawaban->json('error')]);

            return null;
        }

        $bagian = explode('.', (string) $jawaban->json('id_token'));
        $klaim = count($bagian) === 3 ? json_decode((string) base64_decode(strtr($bagian[1], '-_', '+/')), true) : null;

        $sah = is_array($klaim)
            && in_array($klaim['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
            && ($klaim['aud'] ?? null) === config('services.google.id')
            && (int) ($klaim['exp'] ?? 0) > now()->timestamp
            && is_string($klaim['nonce'] ?? null) && hash_equals($sesi['nonce'], $klaim['nonce'])
            && is_string($klaim['sub'] ?? null) && $klaim['sub'] !== '';

        return $sah ? ['id' => $klaim['sub'], 'email' => is_string($klaim['email'] ?? null) ? $klaim['email'] : null] : null;
    }
}
