<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

/**
 * Membebaskan kode bayar yang lewat masa berlakunya.
 *
 * BR-26: tagihan yang sudah punya bukti berstatus `menunggu_verifikasi`, jadi
 * tidak ikut tersapu dan nominalnya tetap ada saat Sekben memeriksa.
 */
class LepasKode extends Command
{
    protected $signature = 'kas:lepas-kode';

    protected $description = 'Bebaskan kode bayar yang sudah kedaluwarsa';

    public function handle(): int
    {
        $jumlah = Invoice::query()
            ->where('status', 'pending')
            ->whereNotNull('kode_expired_at')
            ->where('kode_expired_at', '<=', now())
            ->update(['kode_unik' => null, 'kode_expired_at' => null, 'nominal_bayar' => null]);

        $this->info("Kode dilepas: {$jumlah}.");

        return self::SUCCESS;
    }
}
