<?php

namespace App\Console\Commands;

use App\Models\Qris;
use App\Support\Kas\PembayaranQris;
use App\Support\Midtrans;
use Illuminate\Console\Command;

/**
 * Jaring pengaman: anggota yang membayar lalu menutup halamannya tetap lunas,
 * juga saat kabar dari Midtrans tidak sampai. Midtrans tidak mengirim kabar ke
 * port tidak umum, sedangkan alamat sementara web ini di port 10000.
 */
class PeriksaQris extends Command
{
    protected $signature = 'kas:periksa-qris';

    protected $description = 'Tanyakan ke Midtrans apakah QRIS yang masih menunggu sudah dibayar';

    public function handle(PembayaranQris $layanan, Midtrans $midtrans): int
    {
        if (! $midtrans->aktif()) {
            return self::SUCCESS;
        }

        $lunas = 0;

        // Yang baru dibuat lebih dulu: itu yang orangnya sedang menunggu.
        foreach (Qris::where('status', 'menunggu')->where('uji', $midtrans->uji())->latest('id')->limit(40)->get() as $qris) {
            $lunas += $layanan->periksa($qris)->status === 'dibayar' ? 1 : 0;
        }

        $this->info("QRIS yang baru lunas: {$lunas}.");

        return self::SUCCESS;
    }
}
