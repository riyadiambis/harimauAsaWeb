<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\SandiSementara;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Akun pengurus sungguhan yang pertama. Sesudah ada satu Admin, akun lainnya
 * lewat /daftar dan panel seperti biasa.
 */
class BuatPengurus extends Command
{
    protected $signature = 'akun:buat-pengurus {username} {nama} {--admin} {--sekben} {--guru-besar} {--editor} {--warga : Sudah disahkan sebagai Warga}';

    protected $description = 'Buat akun pengurus dengan sandi sementara';

    public function handle(): int
    {
        $hak = [
            'is_admin' => (bool) $this->option('admin'),
            'is_sekben' => (bool) $this->option('sekben'),
            'is_guru_besar' => (bool) $this->option('guru-besar'),
            'is_editor' => (bool) $this->option('editor'),
        ];

        $periksa = Validator::make($this->arguments(), [
            'username' => [...User::aturanUsername(), 'unique:users,username'],
            'nama' => ['required', 'string', 'max:100'],
        ]);

        if ($periksa->fails() || ! in_array(true, $hak, true)) {
            foreach ($periksa->errors()->all() as $pesan) {
                $this->error($pesan);
            }

            if (! in_array(true, $hak, true)) {
                $this->error('Pilih minimal satu hak: --admin, --sekben, --guru-besar, atau --editor.');
            }

            return self::FAILURE;
        }

        $sandi = SandiSementara::buat();

        DB::transaction(function () use ($hak, $sandi): void {
            $user = new User(['nama' => $this->argument('nama'), 'username' => $this->argument('username'), 'password' => $sandi]);
            $user->forceFill([...$hak, 'harus_ganti_sandi' => true])->save();

            $user->member()->create([
                'tingkat_keanggotaan' => $this->option('warga') ? 'warga' : 'anggota',
                'tingkatan' => $this->option('warga') ? 'merah_warga_1' : 'hitam_polos',
                'tanggal_gabung' => today(),
                'status' => 'aktif',
            ]);
        });

        $this->info('Akun dibuat. Sandi sementaranya di bawah ini, hanya ditampilkan sekali dan wajib diganti saat masuk.');
        $this->line($sandi);

        return self::SUCCESS;
    }
}
