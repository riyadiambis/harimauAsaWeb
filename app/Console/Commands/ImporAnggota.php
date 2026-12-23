<?php

namespace App\Console\Commands;

use App\Models\Member;
use App\Models\User;
use App\Support\SandiSementara;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * BR-46: memasukkan anggota lama sekaligus dari CSV berkolom
 * nama,username,no_warga,tanggal_pengesahan,sabuk.
 *
 * Berkasnya memuat data orang, jadi jangan pernah ditaruh di repo. Semua masuk
 * atau tidak sama sekali. Username yang sudah ada dan namanya sama hanya
 * dilengkapi datanya, kata sandinya tidak disentuh.
 */
class ImporAnggota extends Command
{
    protected $signature = 'anggota:impor {berkas : CSV} {hasil : Berkas untuk menulis sandi sementaranya}';

    protected $description = 'Masukkan Warga yang sudah disahkan dari CSV';

    public function handle(): int
    {
        $baris = $this->baca($this->argument('berkas'));
        $galat = $this->periksa($baris);

        if ($baris === [] || $galat !== []) {
            collect($galat ?: ['Berkasnya kosong atau tidak terbaca.'])->each(fn (string $g) => $this->error($g));

            return self::FAILURE;
        }

        // NIA diterbitkan berurutan menurut pengesahannya.
        usort($baris, fn (array $a, array $b): int => [$a['tanggal_pengesahan'], $a['no_warga']] <=> [$b['tanggal_pengesahan'], $b['no_warga']]);

        umask(077);
        $hasil = DB::transaction(function () use ($baris): string {
            $isi = "Nama;Username;Kata sandi sementara;NIW;Nomor induk\n";

            foreach ($baris as $b) {
                [$user, $sandi] = $this->akun($b);
                $member = $user->member ?? $user->member()->make();
                $member->fill([
                    'status' => 'aktif',
                    'tingkat_keanggotaan' => 'warga',
                    'tingkatan' => $b['sabuk'],
                    'no_warga' => $b['no_warga'],
                    'tanggal_gabung' => $b['tanggal_pengesahan'],
                    'tanggal_naik_warga' => $b['tanggal_pengesahan'],
                ])->save();
                $member->riwayatSabuk()->updateOrCreate(['tingkatan' => $b['sabuk']], ['tanggal' => $b['tanggal_pengesahan']]);

                $isi .= implode(';', [$user->nama, $user->username, $sandi ?? '(pakai sandi yang sudah dibuat sendiri)', $b['no_warga'], $member->nia])."\n";
            }

            return $isi;
        });

        file_put_contents($this->argument('hasil'), $hasil);
        $this->info(count($baris).' anggota dimasukkan. Sandinya di berkas hasil, hapus sesudah dibagikan.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, string>  $b
     * @return array{0: User, 1: ?string}
     */
    private function akun(array $b): array
    {
        $lama = User::with('member')->where('username', $b['username'])->first();

        if ($lama !== null) {
            return [$lama, null];
        }

        $sandi = SandiSementara::buat();
        $user = new User(['nama' => $b['nama'], 'username' => $b['username'], 'password' => $sandi]);
        $user->forceFill(['harus_ganti_sandi' => true])->save();

        return [$user, $sandi];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function baca(string $berkas): array
    {
        $isi = is_file($berkas) ? array_map(fn (string $s): array => str_getcsv($s, escape: ''), file($berkas, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)) : [];
        $kepala = array_map('trim', array_shift($isi) ?? []);

        return array_values(array_map(fn (array $b): array => array_combine($kepala, array_map('trim', array_pad(array_slice($b, 0, count($kepala)), count($kepala), ''))), $isi));
    }

    /**
     * @param  array<int, array<string, string>>  $baris
     * @return array<int, string>
     */
    private function periksa(array $baris): array
    {
        $galat = [];

        foreach ($baris as $i => $b) {
            $lama = User::withTrashed()->with('member')->where('username', $b['username'] ?? '')->first();
            $periksa = Validator::make($b, [
                'nama' => ['required', 'string', 'max:100'],
                'username' => User::aturanUsername(),
                'no_warga' => ['required', ...Member::aturanNoWarga($lama?->member?->id)],
                'tanggal_pengesahan' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'sabuk' => ['required', Rule::in(array_keys(Member::URUTAN_TINGKATAN))],
            ]);
            $pesan = $periksa->errors()->all();

            if ($lama !== null && ($lama->trashed() || strcasecmp($lama->nama, $b['nama'] ?? '') !== 0)) {
                $pesan[] = 'username sudah dipakai orang lain';
            }

            foreach ($pesan as $p) {
                $galat[] = 'Baris '.($i + 2).' ('.($b['nama'] ?? '?').'): '.$p;
            }
        }

        foreach (['username', 'no_warga'] as $kolom) {
            foreach (array_keys(array_filter(array_count_values(array_column($baris, $kolom)), fn (int $n): bool => $n > 1)) as $dobel) {
                $galat[] = "{$kolom} {$dobel} muncul lebih dari sekali.";
            }
        }

        return $galat;
    }
}
