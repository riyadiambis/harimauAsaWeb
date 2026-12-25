<?php

namespace App\Support;

use App\Models\AuditLog;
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

    /**
     * true kalau baru tercatat, false kalau sudah hadir sebelumnya.
     *
     * @param  key-of<Kehadiran::CARA>  $cara
     */
    public static function hadir(User $user, Member $member, int $ranting, string $cara): bool
    {
        return DB::transaction(function () use ($user, $member, $ranting, $cara): bool {
            $latihan = Latihan::firstOrCreate(['ranting_id' => $ranting, 'tanggal' => today()->toDateString()], ['dicatat_oleh' => $user->id]);
            $lama = $latihan->kehadiran()->where('member_id', $member->id)->lockForUpdate()->first();

            if ($lama?->status === 'hadir') {
                // Pindaian lebih kuat daripada ketukan, tidak sebaliknya.
                if ($cara === 'qr' && $lama->cara !== 'qr') {
                    $lama->update(self::jejak($user, $cara));
                }

                return false;
            }

            if ($lama !== null) {
                self::catatUbah($latihan, [$member->user->nama => $lama->status], [$member->user->nama => 'hadir']);
            }

            Kehadiran::updateOrCreate(['latihan_id' => $latihan->id, 'member_id' => $member->id], ['status' => 'hadir', ...self::jejak($user, $cara), ...self::selesai($lama)]);

            return true;
        });
    }

    /** @return array<string, mixed> */
    public static function jejak(User $user, string $cara): array
    {
        return ['cara' => $cara, 'dicatat_oleh' => $user->id, 'dicatat_pada' => now()];
    }

    /** Mengubah catatan yang dibantah berarti bantahannya sudah ditanggapi. @return array<string, mixed> */
    public static function selesai(?Kehadiran $catatan): array
    {
        return $catatan?->dibantah() ? ['keberatan_selesai' => now()] : [];
    }

    /**
     * @param  array<string, string>  $sebelum  nama orang ke statusnya
     * @param  array<string, string>|null  $sesudah
     */
    public static function catatUbah(Latihan $latihan, array $sebelum, ?array $sesudah, ?string $alasan = null): void
    {
        AuditLog::catat($sesudah === null ? 'hadir_dihapus' : 'hadir_diubah', Latihan::class, $latihan->id,
            $sesudah === null ? ['tanggal' => $latihan->tanggal->format('Y-m-d 00:00:00'), ...$sebelum] : $sebelum, $sesudah, $alasan);
    }

    /** Salah pindai. Hari yang akhirnya kosong tidak ditinggalkan di rekap. */
    public static function batalkan(int $member, int $ranting): void
    {
        DB::transaction(function () use ($member, $ranting): void {
            $latihan = Latihan::where('ranting_id', $ranting)->whereDate('tanggal', today())->first();
            $catatan = $latihan?->kehadiran()->with('member.user')->where('member_id', $member)->first();

            if ($catatan !== null) {
                self::catatUbah($latihan, [$catatan->member->user->nama => $catatan->status], null, 'Dibatalkan di hari yang sama');
                $catatan->delete();
            }

            if ($latihan !== null && $latihan->catatan === null && $latihan->kehadiran()->doesntExist()) {
                $latihan->delete();
            }
        });
    }

    /**
     * Isi QR menjadi orang dan cara bacanya, atau kalimat penolakannya.
     *
     * @return array{0: Member, 1: string}|string
     */
    public static function baca(string $isi): array|string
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
            : [$member, $langsung === true ? 'qr' : 'kartu'];
    }
}
