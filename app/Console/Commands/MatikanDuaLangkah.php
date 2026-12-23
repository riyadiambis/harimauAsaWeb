<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\DuaLangkah;
use Illuminate\Console\Command;

/** Jalan terakhir kalau satu-satunya Admin kehilangan HP-nya. */
class MatikanDuaLangkah extends Command
{
    protected $signature = 'akun:matikan-dua-langkah {username}';

    protected $description = 'Matikan kode masuk dua langkah satu akun';

    public function handle(): int
    {
        $user = User::firstWhere('username', $this->argument('username'));

        if ($user?->dua_langkah_sejak === null) {
            $this->error('Akun itu tidak ada, atau kode dua langkahnya memang tidak menyala.');

            return self::FAILURE;
        }

        DuaLangkah::matikan($user);
        $this->info("Kode masuk {$user->nama} dimatikan. Ia bisa masuk dengan kata sandi saja.");

        return self::SUCCESS;
    }
}
