<?php

namespace App\Support;

use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** BR-66: mencatat hadir hari ini, dari kamera pelatih atau halaman pindai. */
class CatatHadir
{
    public static function boleh(User $user, ?int $ranting): bool
    {
        $pegang = $user->rantingAbsensi();

        return $ranting !== null && ($pegang === null || in_array($ranting, $pegang, true));
    }

    /** true kalau baru tercatat, false kalau sudah hadir sebelumnya. */
    public static function hadir(User $user, Member $member, int $ranting): bool
    {
        return DB::transaction(function () use ($user, $member, $ranting): bool {
            $latihan = Latihan::firstOrCreate(['ranting_id' => $ranting, 'tanggal' => today()->toDateString()], ['dicatat_oleh' => $user->id]);
            $catatan = Kehadiran::updateOrCreate(['latihan_id' => $latihan->id, 'member_id' => $member->id], ['status' => 'hadir']);

            return $catatan->wasRecentlyCreated || $catatan->wasChanged('status');
        });
    }

    /** Salah pindai. Hari yang akhirnya kosong tidak ditinggalkan di rekap. */
    public static function batalkan(int $member, int $ranting): void
    {
        DB::transaction(function () use ($member, $ranting): void {
            $latihan = Latihan::where('ranting_id', $ranting)->whereDate('tanggal', today())->first();
            $latihan?->kehadiran()->where('member_id', $member)->delete();

            if ($latihan !== null && $latihan->catatan === null && $latihan->kehadiran()->doesntExist()) {
                $latihan->delete();
            }
        });
    }

    /**
     * Isi QR menjadi orangnya, atau kalimat penolakannya.
     */
    public static function baca(string $isi): Member|string
    {
        if (preg_match('#/kartu/([A-Za-z0-9]{32})(?:\?l=([0-9a-f.]{1,40}))?$#', $isi, $cocok) !== 1) {
            return 'Ini bukan QR Harimau Asa';
        }

        $member = Member::with(['user', 'ranting'])->where('kode_kartu', $cocok[1])->first();

        if ($member === null || ! $member->bisaDiperiksa()) {
            return 'QR ini tidak berlaku';
        }

        $langsung = KodeLangsung::berlaku($member, $cocok[2] ?? null);

        // Tangkapan layar tidak bisa dititipkan. Kartu Warga yang dicetak tetap diterima.
        return $langsung === false || ($langsung === null && ! $member->berkartuWarga())
            ? 'QR sudah lewat waktunya. Minta dibuka lagi'
            : $member;
    }
}
