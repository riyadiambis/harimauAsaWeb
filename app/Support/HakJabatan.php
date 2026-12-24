<?php

namespace App\Support;

use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * BR-50: hak akses yang ikut jabatan di masa kepengurusan yang aktif.
 *
 * Admin dan Guru Besar sengaja tidak bisa dititipkan ke jabatan. Keduanya
 * diberikan Admin ke orangnya langsung.
 */
class HakJabatan
{
    public const PILIHAN = [
        'is_pelatih' => 'Pelatih, mengisi absensi rantingnya',
        'is_editor' => 'Editor, mengurus kabar dan galeri',
        'is_sekben' => 'Sekben, mengurus anggota dan kas',
    ];

    /** Aman dipanggil kapan saja: hasilnya selalu mengikuti susunan yang tersimpan. */
    public static function sinkronkan(): void
    {
        DB::transaction(function (): void {
            $seharusnya = Jabatan::whereRelation('periode', 'aktif', true)->whereNotNull('user_id')->whereNotNull('hak')->get()
                ->groupBy('user_id')
                ->map(fn ($jabatan): array => $jabatan->flatMap(fn (Jabatan $j): array => $j->hak ?? [])->intersect(array_keys(self::PILIHAN))->unique()->values()->all());

            User::whereNotNull('hak_dari_jabatan')->orWhereIn('id', $seharusnya->keys())->lockForUpdate()->get()
                ->each(function (User $user) use ($seharusnya): void {
                    $lama = $user->hak_dari_jabatan ?? [];
                    $baru = $seharusnya->get($user->id, []);

                    foreach (array_diff($lama, $baru) as $kolom) {
                        $user->{$kolom} = false;
                    }

                    // Yang sudah dipegang langsung tidak dicatat, jadi tidak
                    // ikut hilang saat jabatannya selesai.
                    $menyala = array_filter(array_diff($baru, $lama), fn (string $kolom): bool => ! $user->{$kolom});

                    foreach ($menyala as $kolom) {
                        $user->{$kolom} = true;
                    }

                    $user->hak_dari_jabatan = array_values([...array_intersect($lama, $baru), ...$menyala]) ?: null;
                    $user->save();
                });
        });
    }
}
