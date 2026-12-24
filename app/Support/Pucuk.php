<?php

namespace App\Support;

use App\Exceptions\PucukException;
use App\Models\Jabatan;
use App\Models\User;
use App\Models\UsulanJabatan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * BR-55: Guru Besar, Ketua Perguruan, dan Wakil Ketua sejajar. Mengganti salah
 * satunya perlu persetujuan dua lainnya. Wakil Ketua yang memegang urusan Admin
 * web, jadi kuncinya tetap `admin`.
 */
class Pucuk
{
    public const NAMA = ['guru_besar' => 'Guru Besar', 'ketua' => 'Ketua Perguruan', 'admin' => 'Wakil Ketua'];

    /** Kolom di users yang dinyalakan jabatannya. Ketua memakai hak rinci. */
    public const KOLOM = ['admin' => 'is_admin', 'guru_besar' => 'is_guru_besar'];

    /** Suara minimal. Kurang dari ini usulannya menunggu, tidak pernah lolos sendiri. */
    public const SUARA_MINIMAL = 2;

    /** Sesudah sandinya direset orang lain, suaranya dibekukan selama ini. */
    public const HARI_BEKU = 3;

    public const HARI_USULAN = 14;

    public const HARI_SERAH = 7;

    /** @return Collection<string, Jabatan> */
    public static function kotak(): Collection
    {
        return Jabatan::whereRelation('periode', 'aktif', true)->whereNotNull('pucuk')->with('user.member')->get()->keyBy('pucuk')->toBase();
    }

    public static function dipegang(User $user): ?Jabatan
    {
        return $user->jabatanBerlaku()->first(fn (Jabatan $j): bool => $j->pucuk !== null && $j->user_id === $user->id);
    }

    /** Bisa memberi suara. */
    public static function siap(?User $user): bool
    {
        return self::halangan($user) === null;
    }

    /** Alasan belum bisa memberi suara, untuk ditampilkan. Null berarti bisa. */
    public static function halangan(?User $user): ?string
    {
        return match (true) {
            $user === null => 'Belum ditautkan ke akun',
            $user->member?->status !== 'aktif' => 'Akunnya tidak aktif',
            $user->harus_ganti_sandi => 'Belum masuk dan mengganti sandi sementaranya',
            // Yang mereset tahu sandi sementaranya, jadi bisa menyamar.
            $user->sandi_direset_pada?->gt(now()->subDays(self::HARI_BEKU)) ?? false => 'Sandinya baru direset, suaranya dibekukan sampai '.$user->sandi_direset_pada->addDays(self::HARI_BEKU)->translatedFormat('j F'),
            default => null,
        };
    }

    /**
     * Yang harus setuju untuk satu jabatan pucuk.
     *
     * Kalau salah satu pucuk belum ada orangnya, pemegang yang sekarang ikut
     * ditanya, supaya satu orang tidak bisa mengganti pucuk lain sendirian.
     *
     * @return Collection<int, User>
     */
    public static function penyetuju(Jabatan $jabatan): Collection
    {
        $kotak = self::kotak();
        $lain = $kotak->except($jabatan->pucuk)->map(fn (Jabatan $j): ?User => $j->user)->filter(self::siap(...))->unique('id')->values();

        return $lain->count() < self::SUARA_MINIMAL && self::siap($jabatan->user) ? $lain->push($jabatan->user)->unique('id')->values() : $lain;
    }

    /**
     * Mengusulkan pemegang baru. Suara pengusulnya langsung dihitung setuju.
     *
     * Null berarti tidak perlu usulan: hanya menautkan akun ke orang yang
     * namanya memang sudah tercantum di jabatan itu.
     */
    public static function usulkan(User $pengusul, Jabatan $jabatan, User $calon, bool $serahTerima = false): ?UsulanJabatan
    {
        if (! $pengusul->pucuk()) {
            throw new PucukException('Yang bisa mengusulkan hanya Guru Besar, Ketua Perguruan, dan Wakil Ketua.');
        }

        if ($calon->member?->status !== 'aktif') {
            throw new PucukException("Akun {$calon->nama} belum aktif.");
        }

        if (self::kotak()->except($jabatan->pucuk)->contains('user_id', $calon->id)) {
            throw new PucukException("{$calon->nama} sudah memegang jabatan pusat lain. Satu orang satu jabatan pusat, supaya tetap seimbang.");
        }

        if ($jabatan->pucuk === 'admin' && ! self::siap($calon)) {
            throw new PucukException("{$calon->nama} harus masuk dan mengganti sandi sementaranya dulu sebelum menjadi {$jabatan->nama_jabatan}.");
        }

        if ($jabatan->user_id === null && $jabatan->pucuk !== 'admin' && self::sama($jabatan->nama_pemegang, $calon->nama)) {
            self::terapkan($jabatan, $calon, false);

            return null;
        }

        return DB::transaction(function () use ($pengusul, $jabatan, $calon, $serahTerima): UsulanJabatan {
            Jabatan::whereKey($jabatan->id)->lockForUpdate()->first();

            if (UsulanJabatan::menunggu()->where('jabatan_id', $jabatan->id)->exists()) {
                throw new PucukException("Masih ada usulan {$jabatan->nama_jabatan} yang menunggu. Selesaikan atau batalkan dulu di menu Jabatan pusat.");
            }

            $usulan = UsulanJabatan::create([
                'jabatan_id' => $jabatan->id,
                'user_id' => $calon->id,
                'diusulkan_oleh' => $pengusul->id,
                'serah_terima' => $serahTerima,
                'berlaku_sampai' => today()->addDays(self::HARI_USULAN),
            ]);

            return self::penyetuju($jabatan)->contains('id', $pengusul->id) ? self::putuskan($pengusul, $usulan, true) : $usulan;
        });
    }

    public static function putuskan(User $user, UsulanJabatan $usulan, bool $setuju, ?string $alasan = null): UsulanJabatan
    {
        return DB::transaction(function () use ($user, $usulan, $setuju, $alasan): UsulanJabatan {
            $usulan = UsulanJabatan::whereKey($usulan->id)->lockForUpdate()->firstOrFail();
            $jabatan = Jabatan::with(['user.member', 'periode'])->findOrFail($usulan->jabatan_id);

            if ($usulan->keadaan() !== 'menunggu' || ! $jabatan->periode->aktif) {
                throw new PucukException('Usulan ini sudah selesai.');
            }

            $penyetuju = self::penyetuju($jabatan);

            if (! $penyetuju->contains('id', $user->id)) {
                throw new PucukException('Usulan ini bukan bagianmu untuk diputuskan.');
            }

            if (! $setuju) {
                $usulan->update(['status' => 'ditolak', 'alasan' => $alasan, 'selesai_pada' => now()]);

                return $usulan;
            }

            $usulan->suara = array_values(array_unique([...($usulan->suara ?? []), $user->id]));

            if ($penyetuju->count() >= self::SUARA_MINIMAL && $penyetuju->pluck('id')->diff($usulan->suara)->isEmpty()) {
                $usulan->fill(['status' => 'disetujui', 'selesai_pada' => now()]);
                self::terapkan($jabatan, User::with('member')->findOrFail($usulan->user_id), $usulan->serah_terima);
            }

            $usulan->save();

            return $usulan;
        });
    }

    public static function batalkan(User $user, UsulanJabatan $usulan): void
    {
        if ($usulan->diusulkan_oleh !== $user->id || $usulan->keadaan() !== 'menunggu') {
            throw new PucukException('Usulan ini hanya bisa dibatalkan pengusulnya selama masih menunggu.');
        }

        $usulan->update(['status' => 'dibatalkan', 'selesai_pada' => now()]);
    }

    /** Yang belum memberi suara. @return Collection<int, User> */
    public static function belumSetuju(UsulanJabatan $usulan): Collection
    {
        return self::penyetuju($usulan->jabatan)->reject(fn (User $u): bool => in_array($u->id, $usulan->suara ?? [], true))->values();
    }

    /** @return Collection<int, UsulanJabatan> */
    public static function menungguSuara(User $user): Collection
    {
        return UsulanJabatan::menunggu()->with(['jabatan.user.member', 'calon', 'pengusul'])->get()
            ->filter(fn (UsulanJabatan $u): bool => self::belumSetuju($u)->contains('id', $user->id))->values()->toBase();
    }

    private static function terapkan(Jabatan $jabatan, User $calon, bool $serahTerima): void
    {
        $lama = $jabatan->user_id;
        $jabatan->lewatPersetujuan = true;
        $jabatan->fill([
            'user_id' => $calon->id,
            'nama_pemegang' => null,
            'diangkat_pada' => today(),
            'serah_user_id' => $serahTerima ? $lama : null,
            'serah_sampai' => $serahTerima && $lama !== null ? today()->addDays(self::HARI_SERAH) : null,
        ])->save();
        $jabatan->lewatPersetujuan = false;
    }

    private static function sama(?string $a, string $b): bool
    {
        return filled($a) && Str::lower(Str::squish($a)) === Str::lower(Str::squish($b));
    }
}
