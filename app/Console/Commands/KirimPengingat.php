<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\LanggananPengingat;
use App\Models\Setting;
use App\Support\Pengingat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * BR-40: tanggal 3, hari terakhir, dan sehari sesudahnya.
 */
class KirimPengingat extends Command
{
    protected $signature = 'kas:pengingat';

    protected $description = 'Ingatkan yang kasnya belum dibayar, ke perangkat yang menyalakan pengingat';

    public function handle(Pengingat $pengingat): int
    {
        $tutup = (int) Setting::nilai('tanggal_tutup');

        if (! Pengingat::aktif() || ! in_array(today()->day, [3, $tutup, $tutup + 1], true)) {
            $this->info('Bukan hari pengingat.');

            return self::SUCCESS;
        }

        $terkirim = 0;
        $menunggak = Invoice::where('status', 'pending')->where('tipe', 'kas')->select('user_id');

        LanggananPengingat::whereIn('user_id', $menunggak)
            ->whereHas('user.member', fn ($q) => $q->where('status', 'aktif'))
            ->each(function (LanggananPengingat $langganan) use ($pengingat, &$terkirim): void {
                // Aman dijalankan berulang (BR-4): satu ketukan per perangkat per hari.
                if (Cache::add("pengingat:{$langganan->id}:".today()->toDateString(), true, now()->addDays(2)) && $pengingat->ketuk($langganan)) {
                    $terkirim++;
                }
            });

        $this->info("Pengingat terkirim ke {$terkirim} perangkat.");

        return self::SUCCESS;
    }
}
