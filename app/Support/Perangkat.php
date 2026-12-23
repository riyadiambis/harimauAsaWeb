<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sesi yang masih berlaku, dibaca dari tabel sesi.
 */
class Perangkat
{
    /**
     * @return Collection<int, array{nama: string, terakhir: Carbon, ini: bool}>
     */
    public static function milik(User $user, string $sesiIni): Collection
    {
        return DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '>=', now()->subMinutes((int) config('session.lifetime'))->timestamp)
            ->orderByDesc('last_activity')
            ->limit(20)
            ->get(['id', 'user_agent', 'last_activity'])
            ->map(fn (object $s): array => [
                'nama' => self::nama((string) $s->user_agent),
                'terakhir' => Carbon::createFromTimestamp($s->last_activity, config('app.timezone')),
                'ini' => $s->id === $sesiIni,
            ])
            ->sortByDesc('ini')
            ->values();
    }

    /**
     * Token "Ingat saya" ikut diganti. Kalau tidak, perangkat yang dikeluarkan
     * masuk lagi sendiri begitu halamannya dibuka.
     */
    public static function keluarkanYangLain(User $user, string $sesiIni): void
    {
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $sesiIni)->delete();
        self::gantiTokenIngat($user);
    }

    public static function gantiTokenIngat(User $user): void
    {
        $user->setRememberToken(Str::random(60));
        $user->timestamps = false;
        $user->saveQuietly();
        $user->timestamps = true;

        // Perangkat ini tetap diingat kalau tadinya memang diingat.
        $kue = Auth::guard('web')->getRecallerName();

        if (request()->hasCookie($kue)) {
            cookie()->queue(cookie()->make($kue, $user->id.'|'.$user->getRememberToken().'|'.$user->getAuthPassword(), 576000));
        }
    }

    public static function nama(string $ua): string
    {
        $cocok = fn (array $peta): ?string => collect($peta)->first(fn (string $nama, string $pola): bool => str_contains($ua, $pola));

        // Urutannya penting: Edge dan Chrome sama-sama menyebut dirinya Safari.
        $browser = $cocok(['Edg' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
        $alat = $cocok(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Macintosh' => 'Mac', 'Linux' => 'Linux']);

        return $browser && $alat ? "{$browser} di {$alat}" : ($browser ?? $alat ?? 'Perangkat tidak dikenal');
    }
}
