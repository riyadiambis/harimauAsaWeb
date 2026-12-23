<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\PeriodeKepengurusan;
use App\Models\Ranting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Periode kepengurusan dan bagan jabatan awal sesuai
 * docs/fitur/02-anggota-struktur.md.
 *
 * Butuh AkunUjiSeeder dan WilayahRantingSeeder sudah jalan lebih dulu.
 */
class StrukturSeeder extends Seeder
{
    // Tanpa ini, menjalankan seeder ini sendirian meninggalkan baris audit
    // palsu seolah ada pengurus yang mengubah data.
    use WithoutModelEvents;

    /**
     * Isi lama seeder ini, semuanya akun uji dan bukan pengurus sungguhan.
     *
     * @var array<int, string>
     */
    private const LAMA = ['Ketua Wilayah Kutai Barat', 'Ketua Wilayah Samarinda', 'Sekben Umum'];

    public function run(): void
    {
        // AD Pasal 8: masa jabatan 5 tahun. Tanggal mulainya belum dipastikan
        // pengurus (P4), dihitung dari pengesahan pedoman 10 April 2026.
        PeriodeKepengurusan::where('nama', 'Kepengurusan 2026-2027')
            ->update(['nama' => 'Kepengurusan 2026-2031', 'tahun_selesai' => 2031]);

        $periode = PeriodeKepengurusan::firstOrCreate(
            ['nama' => 'Kepengurusan 2026-2031'],
            ['tahun_mulai' => 2026, 'tahun_selesai' => 2031, 'aktif' => ! PeriodeKepengurusan::where('aktif', true)->exists()],
        );

        // Bagan ini tampil untuk umum, jadi nama akun uji tidak boleh tersisa.
        // Jabatan yang sudah dipegang akun sungguhan tidak disentuh.
        $akunUji = User::withTrashed()->whereIn('username', array_keys(AkunUjiSeeder::DAFTAR))->pluck('id');
        Jabatan::where('periode_id', $periode->id)->whereIn('user_id', $akunUji)->whereIn('nama_jabatan', self::LAMA)->delete();
        Jabatan::where('periode_id', $periode->id)->whereIn('user_id', $akunUji)->update(['user_id' => null]);

        $ranting = Ranting::pluck('id', 'nama');

        // Tiga nama ini dari halaman pengesahan AD/ART. Ketua Cabang dan Ketua
        // Ranting belum ada di sumber mana pun, jadi dibiarkan kosong.
        $guruBesar = $this->jabatan($periode, 'Guru Besar', 'Ahmad Syifa Aqmal', null, 1);
        $ketua = $this->jabatan($periode, 'Ketua Perguruan', 'Akhmad Nur Afdan', $guruBesar, 1);
        $this->jabatan($periode, 'Sekretaris dan Bendahara', 'Nur Hidayatullah', $ketua, 1);

        foreach (['Kutai Barat' => 'Melak Ulu', 'Samarinda' => 'Samarinda Ulu'] as $cabang => $namaRanting) {
            $ketuaCabang = $this->jabatan($periode, "Ketua Cabang {$cabang}", null, $ketua, 2);
            $this->jabatan($periode, "Ketua Ranting {$namaRanting}", null, $ketuaCabang, 1, $ranting[$namaRanting] ?? null);
        }
    }

    /**
     * Baris yang sudah disunting pengurus dibiarkan. Yang dilengkapi hanya nama
     * yang masih kosong dan letaknya di bagan.
     */
    private function jabatan(PeriodeKepengurusan $periode, string $nama, ?string $pemegang, ?Jabatan $atasan, int $urutan, ?int $rantingId = null): Jabatan
    {
        $jabatan = Jabatan::firstOrNew(['periode_id' => $periode->id, 'nama_jabatan' => $nama]);
        $jabatan->urutan ??= $urutan;
        $jabatan->ranting_id ??= $rantingId;

        if ($jabatan->user_id === null) {
            $jabatan->nama_pemegang ??= $pemegang;
        }

        if (! $jabatan->exists || $jabatan->parent_id === null) {
            $jabatan->parent_id = $atasan?->id;
        }

        $jabatan->save();

        return $jabatan;
    }
}
