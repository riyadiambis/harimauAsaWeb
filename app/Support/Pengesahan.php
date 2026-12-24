<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BR-60: Guru Besar mengesahkan tiap Warga. Parafnya tidak dicetak di kartu,
 * melainkan terbaca saat QR-nya dipindai.
 *
 * Paraf dihitung dari isi kartunya dengan kunci server. Kalau nama, NIW,
 * tingkat, atau tanggalnya berubah lewat jalan mana pun, parafnya tidak cocok
 * lagi dan orangnya kembali menunggu pengesahan.
 */
class Pengesahan
{
    /** Data kartunya sudah lengkap untuk disahkan? */
    public static function siap(Member $member): bool
    {
        return $member->berhakKartu() && $member->berkartuWarga() && $member->tingkatan_urutan >= 4
            && $member->no_warga !== null && $member->tanggal_naik_warga !== null;
    }

    public static function sah(Member $member): bool
    {
        return $member->paraf !== null && $member->disahkan_pada !== null && self::siap($member)
            && hash_equals($member->paraf, self::hitung($member));
    }

    public static function sahkan(Member $member, User $guruBesar): bool
    {
        if (! $guruBesar->can('sahkan', $member) || self::sah($member)) {
            return false;
        }

        return DB::transaction(function () use ($member, $guruBesar): bool {
            $member->disahkan_oleh = $guruBesar->nama;
            $member->disahkan_pada = now()->startOfSecond();
            $member->paraf = self::hitung($member);
            $member->save();

            AuditLog::catat('disahkan', Member::class, $member->id, null, [
                'no_warga' => $member->no_warga,
                'tingkatan' => $member->tingkatan,
                'paraf' => self::kode($member),
            ]);

            return true;
        });
    }

    /** Kode pendek yang bisa dibacakan, misalnya 3F9A-01C2-77BE. */
    public static function kode(Member $member): string
    {
        return implode('-', str_split(strtoupper(substr((string) $member->paraf, 0, 12)), 4));
    }

    /** @return Collection<int, Member> */
    public static function menunggu(): Collection
    {
        return Member::with('user')->where('status', 'aktif')->where('tingkat_keanggotaan', 'warga')->get()
            ->filter(fn (Member $m): bool => self::siap($m) && ! self::sah($m))->values()->toBase();
    }

    private static function hitung(Member $member): string
    {
        return hash_hmac('sha256', implode('|', [
            $member->id,
            $member->user->nama,
            $member->no_warga,
            $member->tingkatan,
            $member->tanggal_naik_warga?->toDateString(),
            $member->disahkan_oleh,
            $member->disahkan_pada?->format('Y-m-d H:i:s'),
        ]), 'paraf-kartu|'.config('app.key'));
    }
}
