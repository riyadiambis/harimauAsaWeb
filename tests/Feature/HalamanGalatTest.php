<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** Tanpa RefreshDatabase: halaman galat harus tampil walau databasenya mati. */
class HalamanGalatTest extends TestCase
{
    #[TestWith([403, 'Halaman ini bukan untukmu'])]
    #[TestWith([404, 'Jejaknya hilang di sini'])]
    #[TestWith([419, 'Halamannya terlalu lama terbuka'])]
    #[TestWith([429, 'Pelan-pelan dulu'])]
    #[TestWith([500, 'Ada yang rusak di sisi kami'])]
    #[TestWith([503, 'Sedang diperbarui'])]
    public function test_halaman_galat_tampil_tanpa_database(int $kode, string $judul): void
    {
        config(['database.connections.mysql.port' => 1, 'app.debug' => false]);
        Route::get('/uji-galat', fn () => abort($kode));

        $this->get('/uji-galat')->assertStatus($kode)->assertSee($judul)->assertSee('Kembali ke beranda');
    }
}
