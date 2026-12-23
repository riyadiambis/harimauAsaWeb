<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AkunUjiSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Keadaan awal akun uji — satu sumber kebenaran, dibaca juga oleh
     * KeanggotaanUjiSeeder supaya daftarnya tidak diketik dua kali.
     *
     * TODO: ganti dengan data pengurus resmi.
     *
     * @var array<string, array<string, mixed>>
     */
    public const DAFTAR = [
        'adminmin' => [
            'nama' => 'Bayu Prasetyo',
            'hak_akses' => ['is_admin' => true],
            'status' => 'aktif',
            'umur_bulan' => 48,
            'tingkat_keanggotaan' => 'anggota',
            'tingkatan' => 'kuning',
            'ranting' => 'Melak Ulu',
        ],
        'gurubesar' => [
            'nama' => 'Suryadi Hasan',
            'hak_akses' => ['is_guru_besar' => true],
            'status' => 'aktif',
            'umur_bulan' => 96,
            'tingkat_keanggotaan' => 'warga',
            'tingkatan' => 'putih_warga_3',
            'ranting' => 'Melak Ulu',
        ],
        'sekbenuang' => [
            'nama' => 'Nurhaliza Putri',
            'hak_akses' => ['is_sekben' => true],
            'status' => 'aktif',
            'umur_bulan' => 60,
            'tingkat_keanggotaan' => 'warga',
            'tingkatan' => 'merah_warga_2',
            'ranting' => 'Samarinda Ulu',
        ],
        'editorcoba1' => [
            'nama' => 'Dimas Anggara',
            'hak_akses' => ['is_editor' => true],
            'status' => 'aktif',
            'umur_bulan' => 30,
            'tingkat_keanggotaan' => 'anggota',
            'tingkatan' => 'oren',
            'ranting' => 'Melak Ulu',
        ],
        'wargacoba1' => [
            'nama' => 'Fikri Ramadhan',
            'hak_akses' => [],
            'status' => 'aktif',
            'umur_bulan' => 36,
            'tingkat_keanggotaan' => 'warga',
            'tingkatan' => 'merah_warga_1',
            'ranting' => 'Melak Ulu',
        ],
        'anggotacoba1' => [
            'nama' => 'Alif Nugroho',
            'hak_akses' => [],
            'status' => 'aktif',
            'umur_bulan' => 8,
            'tingkat_keanggotaan' => 'anggota',
            'tingkatan' => 'hitam_polos',
            'ranting' => 'Samarinda Ulu',
        ],
        // Sengaja dibiarkan pending untuk menguji A-6. Jangan disetujui.
        'pendingcoba1' => [
            'nama' => 'Rangga Saputra',
            'hak_akses' => [],
            'status' => 'pending',
            'umur_bulan' => 0,
            'tingkat_keanggotaan' => 'anggota',
            'tingkatan' => 'hitam_polos',
            'ranting' => null,
        ],
    ];

    /**
     * Akun uji sesuai docs/fitur/01-auth.md. Sandinya dari .env, lewat
     * config/akun_uji.php. Repo ini publik, jangan pernah menulisnya di sini.
     */
    public function run(): void
    {
        foreach (self::DAFTAR as $username => $awal) {
            $this->pulihkan($username, $awal);
        }
    }

    /**
     * @param  array<string, mixed>  $awal
     */
    private function pulihkan(string $username, array $awal): void
    {
        // forceFill: kolom hak akses sengaja di luar #[Fillable] di model, dan
        // firstOrNew bikin seeder ini aman dijalankan ulang tanpa migrate:fresh.
        $user = User::withTrashed()->firstOrNew(['username' => $username]);

        // Sandi yang belum diisi di .env tidak menghentikan seeder: akun lama
        // tetap memegang sandinya, akun baru mendapat sandi acak yang tidak
        // diketahui siapa pun sampai `akun-uji:acak-sandi` dijalankan.
        $sandi = config("akun_uji.sandi.{$username}")
            ?: ($user->exists ? null : Str::password(32));

        if ($sandi !== null) {
            $user->password = $sandi;
        }

        $user->forceFill([
            'nama' => $awal['nama'],
            'is_editor' => false,
            'is_guru_besar' => false,
            'is_sekben' => false,
            'is_admin' => false,
            // A-7: tanpa ini, akun uji yang sandinya sempat direset terkunci
            // di halaman ganti sandi selamanya.
            'harus_ganti_sandi' => false,
            'deleted_at' => null,
            ...$awal['hak_akses'],
        ])->save();

        $user->member()->updateOrCreate([], [
            'status' => $awal['status'],
            'tanggal_gabung' => now()->subMonths($awal['umur_bulan'])->startOfMonth(),
        ]);
    }
}
