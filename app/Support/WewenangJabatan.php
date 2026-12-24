<?php

namespace App\Support;

use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * BR-53: siapa boleh memberi hak apa, ke jabatan yang mana.
 *
 * Admin dan Guru Besar bebas. Pemegang jabatan pucuk diatur Pucuk (BR-55).
 * Selain itu, pemberi hak hanya mengurus kotak di bawah jabatannya sendiri,
 * hanya hak yang tercantum di "boleh diberikan", dan hanya di wilayahnya.
 */
class WewenangJabatan
{
    /**
     * Hak yang bisa dicentang orang ini untuk satu kotak.
     *
     * @return list<string>
     */
    public static function bisaDiberi(User $aktor, ?Jabatan $jabatan, ?int $atasan = null): array
    {
        return match (true) {
            $aktor->is_admin, $aktor->is_guru_besar => array_keys(Hak::RINCI),
            default => Hak::rapikan(self::pemberi($aktor, $jabatan?->exists ? $jabatan : Jabatan::find($atasan), $jabatan?->exists !== true)->flatMap(fn (Jabatan $j): array => $j->boleh_beri ?? [])),
        };
    }

    /** Boleh membuka dan mengubah kotak ini, dilihat dari isinya yang tersimpan. */
    public static function bolehUbah(User $aktor, Jabatan $jabatan): bool
    {
        $membawa = [...($jabatan->hak ?? []), ...($jabatan->boleh_beri ?? [])];

        if ($aktor->is_admin || $aktor->is_guru_besar) {
            return true;
        }

        // Ketua boleh membukanya untuk mengusulkan pergantian (BR-55).
        if ($jabatan->pucuk !== null) {
            return Pucuk::dipegang($aktor) !== null;
        }

        if ($membawa === [] && $aktor->punya('struktur')) {
            return true;
        }

        return self::pemberi($aktor, $jabatan)->contains(fn (Jabatan $j): bool => array_diff($membawa, $j->boleh_beri ?? []) === []);
    }

    /**
     * Memeriksa jabatan yang sudah diisi tapi belum disimpan. Null berarti boleh.
     */
    public static function alasanDitolak(User $aktor, Jabatan $jabatan): ?string
    {
        if ($aktor->is_admin) {
            return null;
        }

        $hak = $jabatan->hak ?? [];
        $beri = $jabatan->boleh_beri ?? [];

        if ($jabatan->exists && ! self::bolehUbah($aktor, $jabatan->tersimpan())) {
            return 'Jabatan ini hanya bisa diubah oleh yang memberi haknya.';
        }

        if ($jabatan->pucuk !== null && ! $aktor->is_guru_besar) {
            return $jabatan->isDirty() ? 'Untuk jabatan pucuk, kamu hanya bisa mengusulkan pemegangnya.' : null;
        }

        $mengangkat = ($hak !== [] || $beri !== []) && (! $jabatan->exists || $jabatan->isDirty(['hak', 'boleh_beri', 'user_id', 'ranting_id', 'wilayah_id', 'parent_id']));

        if ($mengangkat && (int) $jabatan->user_id === $aktor->id) {
            return 'Hak akses untuk dirimu sendiri hanya bisa diberikan Admin.';
        }

        if ($aktor->is_guru_besar) {
            return null;
        }

        $tujuan = $jabatan->parent_id === null ? null : Jabatan::find($jabatan->parent_id);
        $pemberi = $tujuan === null ? collect() : self::pemberi($aktor, $tujuan, termasuk: true);
        $pindah = ! $jabatan->exists || $jabatan->isDirty('parent_id');

        if ($pindah && $pemberi->isEmpty() && ! $aktor->punya('struktur')) {
            return 'Kamu hanya bisa menaruh jabatan di bawah jabatanmu sendiri.';
        }

        // Memindahkan kotak ikut membawa isinya ke wewenang orang lain.
        if ($pindah && $jabatan->exists && ! $jabatan->keturunan()->every(fn (Jabatan $anak): bool => self::bolehUbah($aktor, $anak))) {
            return 'Di bawah jabatan ini ada yang membawa hak akses di luar wewenangmu.';
        }

        if (! $mengangkat) {
            return null;
        }

        $cukup = $pemberi->filter(fn (Jabatan $j): bool => array_diff([...$hak, ...$beri], $j->boleh_beri ?? []) === []);

        if ($cukup->isEmpty()) {
            return 'Hak itu di luar yang boleh kamu berikan.';
        }

        return $cukup->contains(fn (Jabatan $j): bool => self::dalamWilayah($j, $jabatan))
            ? null
            : 'Pilih cabang atau ranting yang masih di wilayahmu.';
    }

    /**
     * Jabatan orang ini yang boleh memberi hak dan berada di atas kotak itu.
     *
     * @return Collection<int, Jabatan>
     */
    private static function pemberi(User $aktor, ?Jabatan $kotak, bool $termasuk = false): Collection
    {
        if ($kotak === null) {
            return collect();
        }

        $milik = $aktor->jabatanBerlaku()->filter(fn (Jabatan $j): bool => filled($j->boleh_beri));

        if ($milik->isEmpty()) {
            return $milik->toBase();
        }

        $atasan = collect($kotak->rantaiAtasan())->pluck('id')->when(! $termasuk, fn (Collection $id) => $id->skip(1));

        return $milik->whereIn('id', $atasan)->values()->toBase();
    }

    private static function dalamWilayah(Jabatan $pemberi, Jabatan $kotak): bool
    {
        $batas = $pemberi->cakupan();

        if ($batas === null) {
            return true;
        }

        $tujuan = $kotak->cakupan();

        return $tujuan !== null && $tujuan !== [] && array_diff($tujuan, $batas) === [];
    }
}
