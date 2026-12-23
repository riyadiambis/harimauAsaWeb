<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Webnya sering dibuka dari jaringan lambat, jadi beratnya dijaga.
 */
class RinganTest extends TestCase
{
    use RefreshDatabase;

    public function test_gambar_yang_dipasang_di_setiap_halaman_tetap_kecil(): void
    {
        $this->assertLessThan(10_000, filesize(public_path('gambar/logo-kecil.webp')));
        $this->assertLessThan(3_000, filesize(public_path('gambar/ikon-48.png')));

        foreach (glob(public_path('gambar/*.webp')) as $berkas) {
            $this->assertLessThan(60_000, filesize($berkas), basename($berkas));
        }
    }

    public function test_semua_gambar_di_halaman_umum_ada_berkasnya(): void
    {
        foreach (['/', '/profil', '/struktur', '/galeri', '/artikel', '/masuk', '/daftar'] as $alamat) {
            preg_match_all('#/(gambar/[\w.-]+)#', $this->get($alamat)->assertOk()->getContent(), $cocok);

            foreach (array_unique($cocok[1]) as $berkas) {
                $this->assertFileExists(public_path($berkas), $alamat);
            }
        }
    }

    /** Data orang tidak boleh ikut tersimpan di perangkat. */
    public function test_penyimpan_hanya_menyentuh_berkas_tampilan(): void
    {
        $isi = file_get_contents(public_path('sw.js'));

        foreach (['/kas', '/storage', '/dashboard', '/admin', '/buku-kas'] as $alamat) {
            $this->assertStringNotContainsString($alamat, $isi);
        }
    }
}
