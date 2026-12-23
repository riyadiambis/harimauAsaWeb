<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mengganti sandi semua akun uji dengan sandi acak yang disimpan di .env.
 *
 * Dijalankan sebelum aplikasi dibuka ke luar jaringan sendiri. Sandinya tidak
 * dicetak, supaya tidak tertinggal di riwayat terminal atau log pemasangan.
 */
class AcakSandiUji extends Command
{
    protected $signature = 'akun-uji:acak-sandi';

    protected $description = 'Ganti sandi semua akun uji dengan sandi acak, simpan di .env';

    public function handle(): int
    {
        $berkas = $this->laravel->environmentFilePath();
        $isi = is_file($berkas) ? file_get_contents($berkas) : false;

        if ($isi === false || ! is_writable($berkas)) {
            $this->error('Berkas .env tidak bisa dibaca atau ditulis. Tidak ada yang diubah.');

            return self::FAILURE;
        }

        $sandi = array_map(
            fn (): string => Str::password(16, symbols: false),
            config('akun_uji.sandi'),
        );

        foreach ($sandi as $username => $nilai) {
            $kunci = 'SANDI_UJI_'.Str::upper($username);
            $pola = '/^'.$kunci.'=.*$/m';
            $isi = preg_match($pola, $isi) === 1
                ? preg_replace($pola, "{$kunci}={$nilai}", $isi)
                : rtrim($isi)."\n{$kunci}={$nilai}\n";
        }

        // .env ditulis sebelum database: kalau penulisannya gagal, transaksinya
        // batal dan sandi lama masih berlaku, jadi tidak ada yang terkunci.
        $jumlah = DB::transaction(function () use ($sandi, $berkas, $isi): int {
            $akun = User::withTrashed()->whereIn('username', array_keys($sandi))->get();

            foreach ($akun as $user) {
                $user->forceFill([
                    'password' => $sandi[$user->username],
                    'harus_ganti_sandi' => false,
                    'remember_token' => Str::random(60),
                ])->save();
            }

            // Yang sedang masuk dengan sandi lama ikut dikeluarkan.
            if (config('session.driver') === 'database' && Schema::hasTable('sessions')) {
                DB::table('sessions')->whereIn('user_id', $akun->modelKeys())->delete();
            }

            if (file_put_contents($berkas, $isi) === false) {
                throw new RuntimeException('Gagal menulis .env. Sandi lama tetap berlaku.');
            }

            return $akun->count();
        });

        $this->info("Sandi {$jumlah} akun uji diganti. Nilainya ada di {$berkas}, baris SANDI_UJI_*.");

        return self::SUCCESS;
    }
}
