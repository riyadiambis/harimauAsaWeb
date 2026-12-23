<?php

namespace Database\Seeders;

use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Data CONTOH untuk melihat format absensi dan riwayat sabuk. Hanya menyentuh
 * akun uji, dan ikut terhapus oleh `akun-uji:hapus`.
 *
 * Dijalankan sendiri: php artisan db:seed --class=ContohLatihanSeeder --force
 */
class ContohLatihanSeeder extends Seeder
{
    use WithoutModelEvents;

    private const MATERI = ['Kuda-kuda dasar', 'Pukulan dan tangkisan', 'Jurus satu', 'Langkah dan elakan', 'Latihan napas', 'Sambung ringan'];

    public function run(): void
    {
        $pencatat = User::where('username', 'sekbenuang')->value('id');
        $anggota = Member::with('user')->where('status', 'aktif')->whereNotNull('ranting_id')
            ->whereHas('user', fn ($q) => $q->whereIn('username', array_keys(AkunUjiSeeder::DAFTAR)))->get();

        if ($pencatat === null) {
            return;
        }

        foreach ($anggota->groupBy('ranting_id') as $ranting => $orang) {
            // Dua kali seminggu, delapan minggu ke belakang.
            for ($i = 0; $i < 16; $i++) {
                $hari = today()->startOfWeek()->subWeeks(intdiv($i, 2) + 1)->addDays($i % 2 === 0 ? 5 : 2);

                if (Latihan::where('ranting_id', $ranting)->whereDate('tanggal', $hari)->exists()) {
                    continue;
                }

                $latihan = Latihan::create(['ranting_id' => $ranting, 'tanggal' => $hari, 'catatan' => self::MATERI[$i % 6], 'dicatat_oleh' => $pencatat]);

                foreach ($orang as $urut => $m) {
                    // Tetap, bukan acak, supaya dijalankan ulang hasilnya sama.
                    $status = match (true) {
                        ($i * 3 + $urut * 5) % 11 === 0 => 'tidak',
                        ($i * 3 + $urut * 5) % 7 === 0 => 'izin',
                        default => 'hadir',
                    };
                    Kehadiran::create(['latihan_id' => $latihan->id, 'member_id' => $m->id, 'status' => $status]);
                }
            }
        }

        foreach ($anggota as $m) {
            $jarak = max(1, (int) floor($m->tanggal_gabung->diffInDays(today()) / $m->tingkatan_urutan));

            foreach (array_slice(array_keys(Member::URUTAN_TINGKATAN), 0, $m->tingkatan_urutan) as $n => $sabuk) {
                $m->riwayatSabuk()->firstOrCreate(['tingkatan' => $sabuk], ['tanggal' => $m->tanggal_gabung->copy()->addDays($n * $jarak)]);
            }
        }
    }
}
