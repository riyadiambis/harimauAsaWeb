<?php

namespace App\Support;

use App\Models\User;
use chillerlan\QRCode\QRCode;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

/**
 * A-13: kode enam angka dari aplikasi autentikator, diminta sesudah kata sandi.
 *
 * Pilihan masing-masing orang, bukan kewajiban, supaya tidak ada pengurus yang
 * terkunci pada hari pertama. Yang HP-nya hilang dibantu Admin lain dari menu
 * Anggota, atau `akun:matikan-dua-langkah` di server.
 */
class DuaLangkah
{
    private const LULUS = 'dua_langkah_lulus';

    private const CALON = 'dua_langkah_calon';

    public function __construct(private Google2FA $mesin, private Session $sesi) {}

    /** Kunci yang sedang dipasang. Bertahan di sesi sampai kodenya terbukti cocok. */
    public function calon(): string
    {
        if (! $this->sesi->has(self::CALON)) {
            $this->sesi->put(self::CALON, encrypt($this->mesin->generateSecretKey(32)));
        }

        return decrypt($this->sesi->get(self::CALON));
    }

    /** Alamat otpauth://, dibuka langsung oleh aplikasi autentikator di HP. */
    public function tautanCalon(User $user): string
    {
        return $this->mesin->getQRCodeUrl('Harimau Asa', $user->username, $this->calon());
    }

    public function gambarCalon(User $user): string
    {
        return (new QRCode)->render($this->tautanCalon($user));
    }

    public function pasang(User $user, string $kode): bool
    {
        $waktu = $this->mesin->verifyKeyNewer($this->calon(), $kode, 0);

        if ($waktu === false) {
            return false;
        }

        $user->forceFill([
            'dua_langkah_kunci' => $this->calon(),
            'dua_langkah_sejak' => now(),
            'dua_langkah_terakhir' => $waktu,
        ])->save();

        $this->sesi->forget(self::CALON);
        $this->tandaiLulus($user);

        return true;
    }

    public function cocok(User $user, string $kode): bool
    {
        return DB::transaction(function () use ($user, $kode): bool {
            // Dikunci: dua permintaan bersamaan tidak boleh memakai satu kode.
            $kunci = User::query()->lockForUpdate()->findOrFail($user->getKey());

            if ($kunci->dua_langkah_kunci === null) {
                return false;
            }

            $waktu = $this->mesin->verifyKeyNewer($kunci->dua_langkah_kunci, $kode, (int) $kunci->dua_langkah_terakhir);

            if ($waktu === false) {
                return false;
            }

            $kunci->forceFill(['dua_langkah_terakhir' => $waktu])->save();

            return true;
        });
    }

    public static function matikan(User $user): void
    {
        $user->forceFill(['dua_langkah_kunci' => null, 'dua_langkah_sejak' => null, 'dua_langkah_terakhir' => null])->save();
    }

    public function tandaiLulus(User $user): void
    {
        $this->sesi->put(self::LULUS, $this->sidik($user));
    }

    public function perluKode(User $user): bool
    {
        return $user->dua_langkah_sejak !== null && $this->sesi->get(self::LULUS) !== $this->sidik($user);
    }

    /** Ikut berubah kalau kuncinya dipasang ulang, jadi sesi lama ditanya lagi. */
    private function sidik(User $user): string
    {
        return $user->getKey().'-'.$user->dua_langkah_sejak?->getTimestamp();
    }
}
