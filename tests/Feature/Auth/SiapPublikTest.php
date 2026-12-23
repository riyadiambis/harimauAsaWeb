<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Tests\TestCase;

/**
 * Yang harus benar sebelum aplikasi dibuka untuk umum.
 */
class SiapPublikTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        TrustProxies::flushState();

        parent::tearDown();
    }

    private function cobaMasuk(string $alamat): string
    {
        return $this->from('/masuk')
            ->followingRedirects()
            ->withServerVariables(['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => $alamat])
            ->post('/masuk', ['username' => 'tidakada', 'password' => 'salah12345'])
            ->getContent();
    }

    /** Satu orang yang salah sandi tidak boleh mengunci orang lain. */
    public function test_pembatas_masuk_menghitung_tiap_pengunjung_sendiri(): void
    {
        TrustProxies::at(['10.0.0.1']);

        foreach (range(1, 6) as $i) {
            $pesan = $this->cobaMasuk('203.0.113.5');
        }

        $this->assertStringContainsString('Terlalu banyak', $pesan);
        $this->assertStringNotContainsString('Terlalu banyak', $this->cobaMasuk('203.0.113.9'));
    }

    /** Header dari yang bukan proxy tepercaya diabaikan, jadi tidak bisa dipalsukan. */
    public function test_alamat_palsu_tidak_meloloskan_dari_pembatas(): void
    {
        foreach (range(1, 6) as $i) {
            $pesan = $this->cobaMasuk("203.0.113.{$i}");
        }

        $this->assertStringContainsString('Terlalu banyak', $pesan);
    }

    public function test_pendaftaran_dibatasi_per_jam(): void
    {
        foreach (range(1, 21) as $i) {
            $jawaban = $this->from('/daftar')->post('/daftar', [
                'nama' => "Pendaftar {$i}",
                'username' => "pendaftar{$i}",
                'no_hp' => '081234567890',
                'persetujuan' => 'sendiri',
                'password' => 'perahu-hijau',
                'password_confirmation' => 'perahu-hijau',
            ]);
        }

        $jawaban->assertSessionHasErrors('username');
        $this->assertSame(20, User::count());
    }
}
