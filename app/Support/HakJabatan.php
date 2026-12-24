<?php

namespace App\Support;

use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * BR-50: hak akses yang ikut jabatan di masa kepengurusan yang aktif.
 *
 * Hasilnya disimpan di users.hak_dari_jabatan, terpisah dari users.hak yang
 * diberikan langsung ke orangnya.
 */
class HakJabatan
{
    /**
     * Aman dipanggil kapan saja: hasilnya selalu mengikuti susunan yang
     * tersimpan. Dijalankan juga tiap malam, untuk serah terima yang berakhir.
     */
    public static function sinkronkan(): void
    {
        DB::transaction(function (): void {
            $seharusnya = [];

            foreach (Jabatan::whereRelation('periode', 'aktif', true)->where(fn ($q) => $q->whereNotNull('hak')->orWhereNotNull('pucuk'))->get() as $j) {
                foreach ($j->idPemegangBerlaku() as $id) {
                    $seharusnya[$id] = [...($seharusnya[$id] ?? []), ...$j->hakBerlaku(), ...(isset(Pucuk::KOLOM[$j->pucuk]) ? [$j->pucuk] : [])];
                }
            }

            User::whereNotNull('hak_dari_jabatan')->orWhereIn('id', array_keys($seharusnya))->lockForUpdate()->get()
                // Admin baru dinyalakan dulu, supaya yang lama bisa dilepas.
                ->sortBy(fn (User $user): int => in_array('admin', $seharusnya[$user->id] ?? [], true) ? 0 : 1)
                ->each(function (User $user) use ($seharusnya): void {
                    $lama = $user->hak_dari_jabatan ?? [];
                    $isi = $seharusnya[$user->id] ?? [];
                    $baru = [...Hak::rapikan($isi), ...array_values(array_intersect(array_keys(Pucuk::KOLOM), $isi))];

                    if ($lama === $baru) {
                        return;
                    }

                    $user->hak_dari_jabatan = $baru ?: null;

                    if (in_array('guru_besar', [...$lama, ...$baru], true)) {
                        $user->is_guru_besar = in_array('guru_besar', $baru, true);
                    }

                    if (in_array('admin', $baru, true)) {
                        $user->is_admin = true;
                    } elseif (in_array('admin', $lama, true) && ! $user->adminTerakhir()) {
                        // B-14: kalau tidak ada penggantinya, haknya tetap.
                        $user->lepasAdminLewatJabatan();
                    }

                    $user->save();
                });
        });
    }
}
