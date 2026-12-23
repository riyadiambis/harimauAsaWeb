<?php

namespace App\Console\Commands;

use App\Support\Pengingat;
use Illuminate\Console\Command;

/**
 * Kuncinya ditulis langsung ke .env dan tidak ditampilkan. Kalau diganti, semua
 * perangkat harus menyalakan pengingatnya lagi, jadi yang sudah ada dibiarkan.
 */
class PasangKunciPengingat extends Command
{
    protected $signature = 'pengingat:pasang-kunci';

    protected $description = 'Buat kunci notifikasi di .env kalau belum ada';

    public function handle(): int
    {
        if (Pengingat::aktif()) {
            $this->info('Kuncinya sudah ada.');

            return self::SUCCESS;
        }

        $berkas = $this->laravel->environmentFilePath();
        $kunci = Pengingat::buatKunci();
        $isi = preg_replace('/^PENGINGAT_(PUBLIK|PRIVAT)=.*\R?/m', '', (string) file_get_contents($berkas));
        file_put_contents($berkas, rtrim($isi)."\n\nPENGINGAT_PUBLIK={$kunci['publik']}\nPENGINGAT_PRIVAT=\"{$kunci['privat']}\"\n");
        $this->info('Kunci pengingat dibuat.');

        return self::SUCCESS;
    }
}
