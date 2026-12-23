<?php

namespace Tests\Feature\Auth;

use App\Models\Member;
use App\Models\User;
use App\Rules\SandiKuat;
use App\Support\Perangkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Serangan yang dicoba saat pemeriksaan keamanan 23 Desember 2026.
 */
class KeamananAkunTest extends TestCase
{
    use RefreshDatabase;

    private function orang(array $hak = [], array $isi = []): User
    {
        $user = User::factory()->create(['password' => 'sungai-lama-7', ...$isi]);
        $user->forceFill($hak)->save();
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);

        return $user->fresh();
    }

    public function test_ganti_sandi_meminta_sandi_yang_sekarang(): void
    {
        $user = $this->orang();
        $baru = ['password' => 'perahu-baru-9', 'password_confirmation' => 'perahu-baru-9'];

        $this->actingAs($user)->put('/ganti-sandi', $baru)->assertSessionHasErrors('sandi_lama');
        $this->put('/ganti-sandi', [...$baru, 'sandi_lama' => 'salah-tebak'])->assertSessionHasErrors('sandi_lama');
        $this->assertTrue(Hash::check('sungai-lama-7', $user->fresh()->password));

        $this->put('/ganti-sandi', [...$baru, 'sandi_lama' => 'sungai-lama-7'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('perahu-baru-9', $user->fresh()->password));
        $this->get('/profil-saya')->assertOk();
    }

    public function test_menebak_sandi_lama_dibatasi(): void
    {
        $this->actingAs($this->orang());

        for ($i = 0; $i < 5; $i++) {
            $this->put('/ganti-sandi', ['sandi_lama' => "tebak-{$i}"]);
        }

        $this->put('/ganti-sandi', ['sandi_lama' => 'sungai-lama-7', 'password' => 'perahu-baru-9', 'password_confirmation' => 'perahu-baru-9']);
        $this->assertTrue(Hash::check('sungai-lama-7', User::first()->password));
    }

    public function test_menebak_satu_akun_dari_banyak_jaringan_ditahan(): void
    {
        $this->orang(isi: ['username' => 'sasaran']);

        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.1.0.{$i}"])->post('/masuk', ['username' => 'sasaran', 'password' => "tebak-{$i}"]);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.2.0.1'])->post('/masuk', ['username' => 'sasaran', 'password' => 'sungai-lama-7'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_satu_ranting_bisa_masuk_bersamaan_dari_satu_wifi(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->orang(isi: ['username' => "anggota_{$i}"]);
            $this->post('/masuk', ['username' => "anggota_{$i}", 'password' => 'sungai-lama-7'])->assertRedirect('/dashboard');
            Auth::logout();
        }
    }

    public function test_sandi_pengurus_hanya_bisa_direset_admin(): void
    {
        $sekben = $this->orang(['is_sekben' => true]);
        $guru = $this->orang(['is_guru_besar' => true]);
        $admin = $this->orang(['is_admin' => true]);
        $biasa = $this->orang();

        $this->assertFalse($sekben->can('resetSandi', $admin));
        $this->assertFalse($sekben->can('resetSandi', $guru));
        $this->assertFalse($guru->can('resetSandi', $admin));
        $this->assertTrue($sekben->can('resetSandi', $biasa));
        $this->assertTrue($admin->can('resetSandi', $sekben));

        // Admin tidak bisa dikunci keluar dengan mengubah statusnya.
        $this->assertFalse($sekben->can('ubahStatus', $admin->member));
        $this->assertTrue($sekben->can('ubahStatus', $biasa->member));
    }

    /** @return array<string, array{string, bool}> */
    public static function sandi(): array
    {
        return [
            'angka saja' => ['12345678', false],
            'tanggal lahir' => ['17082005', false],
            'kata umum' => ['password', false],
            'kata umum ditambah angka' => ['harimau123', false],
            'satu huruf diulang' => ['aaaaaaaa', false],
            'memuat username' => ['budi_silat99x', false],
            'dua kata' => ['perahu-hijau', true],
            'angka panjang' => ['839201746152', true],
        ];
    }

    #[DataProvider('sandi')]
    public function test_sandi_mudah_ditebak_ditolak(string $sandi, bool $boleh): void
    {
        $this->assertSame($boleh, validator(['s' => $sandi], ['s' => [new SandiKuat('budi_silat')]])->passes());
    }

    public function test_perangkat_lain_dikeluarkan_dengan_kata_sandi(): void
    {
        $user = $this->orang();
        $lain = $this->orang();
        $token = $user->getRememberToken();
        $sesi = fn (string $id, User $u, string $ua): array => ['id' => $id, 'user_id' => $u->id, 'ip_address' => '10.0.0.1', 'user_agent' => $ua, 'payload' => '', 'last_activity' => now()->timestamp];
        DB::table('sessions')->insert([
            $sesi('hp-lama', $user, 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/143.0 Mobile Safari/537.36'),
            $sesi('punya-orang', $lain, 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Version/18.0 Safari/604.1'),
        ]);

        $this->actingAs($user)->get('/perangkat')->assertOk()->assertSee('Chrome di Android')->assertDontSee('iPhone');
        $this->delete('/perangkat', ['sandi' => 'salah'])->assertSessionHasErrors('sandi');
        $this->assertDatabaseHas('sessions', ['id' => 'hp-lama']);

        $this->delete('/perangkat', ['sandi' => 'sungai-lama-7'])->assertRedirect('/perangkat');
        $this->assertDatabaseMissing('sessions', ['id' => 'hp-lama']);
        $this->assertDatabaseHas('sessions', ['id' => 'punya-orang']);
        $this->assertNotSame($token, $user->fresh()->getRememberToken());
        $this->get('/profil-saya')->assertOk();
    }

    public function test_nama_perangkat(): void
    {
        $this->assertSame('Edge di Windows', Perangkat::nama('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/143.0 Safari/537.36 Edg/143.0'));
        $this->assertSame('Safari di iPhone', Perangkat::nama('Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Version/18.0 Mobile Safari/604.1'));
        $this->assertSame('Perangkat tidak dikenal', Perangkat::nama('<script>'));
    }

    public function test_header_pengaman_di_semua_halaman(): void
    {
        foreach (['/', '/masuk', '/tidak-ada'] as $alamat) {
            $csp = $this->get($alamat)->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self' 'unsafe-eval' 'inline-speculation-rules';", $csp, $alamat);
            $this->assertStringContainsString("frame-ancestors 'self'", $csp, $alamat);
        }

        $jawab = $this->actingAs($this->orang())->get('/dashboard')->assertOk();
        $this->assertStringContainsString('no-store', $jawab->headers->get('Cache-Control'));
    }

    public function test_pendaftaran_dari_mesin_dibuang_diam_diam(): void
    {
        $this->post('/daftar', ['nama' => 'Mesin', 'username' => 'mesin_satu', 'no_hp' => '081234567890', 'persetujuan' => 'sendiri',
            'password' => 'perahu-hijau', 'password_confirmation' => 'perahu-hijau', 'situs' => 'https://spam.example'])->assertRedirect(route('daftar.selesai'));

        $this->assertDatabaseCount('users', 0);
    }

    public function test_reset_sandi_lewat_server(): void
    {
        $user = $this->orang(isi: ['username' => 'admin_satu']);

        $this->artisan('akun:reset-sandi', ['username' => 'admin_satu'])->assertSuccessful();
        $this->artisan('akun:reset-sandi', ['username' => 'tidak_ada'])->assertFailed();
        $this->assertTrue($user->fresh()->harus_ganti_sandi);
        $this->assertFalse(Hash::check('sungai-lama-7', $user->fresh()->password));
    }
}
