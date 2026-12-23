<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SandiSementara;
use Illuminate\Console\Command;

/**
 * Jalan keluar kalau Admin terakhir lupa sandinya. Panel sengaja tidak
 * mengizinkan Sekben atau Guru Besar melakukannya (A-7).
 */
class ResetSandi extends Command
{
    protected $signature = 'akun:reset-sandi {username}';

    protected $description = 'Pasang sandi sementara untuk satu akun';

    public function handle(): int
    {
        $user = User::firstWhere('username', strtolower($this->argument('username')));

        if ($user === null) {
            $this->error('Username itu tidak ada.');

            return self::FAILURE;
        }

        $user->pasangSandiSementara($sandi = SandiSementara::buat());
        $this->info('Sandi sementara untuk '.$user->nama.', hanya ditampilkan sekali dan wajib diganti saat masuk:');
        $this->line($sandi);

        return self::SUCCESS;
    }
}
