<?php

namespace Tests\Feature\Auth;

use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/** BR-45. */
class GoogleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google' => ['id' => 'id-uji', 'rahasia' => 'rahasia-uji']]);
        Http::preventStrayRequests();
    }

    private function orang(array $isi = [], string $status = 'aktif'): User
    {
        $user = User::factory()->create(['password' => 'Kuntau-Melak-77']);
        $user->forceFill($isi)->save();
        Member::factory()->create(['user_id' => $user->id, 'status' => $status]);

        return $user->fresh();
    }

    /** @param array<string, mixed> $ganti */
    private function jawab(string $sub, array $ganti = []): void
    {
        $klaim = ['iss' => 'https://accounts.google.com', 'aud' => 'id-uji', 'sub' => $sub, 'email' => 'orang@gmail.com', 'exp' => now()->addHour()->timestamp, 'nonce' => session('google.nonce'), ...$ganti];
        // Jawaban palsu yang lama dibuang, supaya nonce-nya selalu yang terbaru.
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['oauth2.googleapis.com/token' => Http::response(['id_token' => 'a.'.rtrim(strtr(base64_encode(json_encode($klaim)), '+/', '-_'), '=').'.b'])]);
    }

    private function kembali(): string
    {
        return '/masuk/google/kembali?code=abc&state='.session('google.state');
    }

    public function test_menautkan_lalu_masuk_lewat_google(): void
    {
        $user = $this->orang();
        $this->actingAs($user)->post('/google', ['sandi' => 'salah'])->assertSessionHasErrors('sandi');

        $tujuan = $this->post('/google', ['sandi' => 'Kuntau-Melak-77'])->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/', $tujuan);
        $this->assertStringContainsString('scope=openid+email', $tujuan);
        $this->assertStringNotContainsString('rahasia-uji', $tujuan);

        $this->jawab('sub-1');
        $alamat = $this->kembali();
        $this->get($alamat)->assertRedirect('/google');
        $this->assertSame('sub-1', $user->fresh()->google_id);
        Http::assertSent(fn ($r): bool => strlen($r['code_verifier']) === 64);

        $this->post('/keluar');
        $this->get('/masuk/google');
        $this->jawab('sub-1');
        $this->get($this->kembali())->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Alamat kembali hanya sekali pakai.
        $this->post('/keluar');
        $this->get($alamat)->assertRedirect('/masuk')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akun_google_yang_belum_ditautkan_tidak_membuat_akun(): void
    {
        $this->orang(['email' => 'orang@gmail.com']);
        $this->get('/masuk/google');
        $this->jawab('sub-asing');
        $this->get($this->kembali())->assertRedirect('/masuk')->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    #[TestWith([['aud' => 'web-lain']])]
    #[TestWith([['iss' => 'https://jahat.example']])]
    #[TestWith([['nonce' => 'lain']])]
    #[TestWith([['exp' => 1]])]
    public function test_jawaban_yang_tidak_sah_ditolak(array $ganti): void
    {
        $this->orang(['google_id' => 'sub-1', 'google_sejak' => now()]);
        $this->get('/masuk/google');
        $this->jawab('sub-1', $ganti);
        $this->get($this->kembali())->assertRedirect('/masuk')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_state_palsu_dan_pembatalan_ditolak_tanpa_menghubungi_google(): void
    {
        $this->get('/masuk/google');
        $this->get('/masuk/google/kembali?code=abc&state=palsu')->assertSessionHasErrors('username');
        $this->get('/masuk/google');
        $this->get('/masuk/google/kembali?error=access_denied&state='.session('google.state'))->assertSessionHasErrors('username');
        Http::assertNothingSent();
    }

    public function test_yang_tidak_aktif_ditolak(): void
    {
        $this->orang(['google_id' => 'sub-a', 'google_sejak' => now()], 'alumni');
        $this->get('/masuk/google');
        $this->jawab('sub-a');
        $this->get($this->kembali())->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_dua_langkah_tetap_diminta(): void
    {
        $this->orang(['google_id' => 'sub-2', 'google_sejak' => now(), 'dua_langkah_kunci' => 'JBSWY3DPEHPK3PXP', 'dua_langkah_sejak' => now()]);
        $this->get('/masuk/google');
        $this->jawab('sub-2');
        $this->get($this->kembali());
        $this->get('/dashboard')->assertRedirect('/kode-masuk');
    }

    public function test_satu_akun_google_untuk_satu_orang_dan_reset_sandi_melepasnya(): void
    {
        $lama = $this->orang(['google_id' => 'sub-1', 'google_sejak' => now()]);
        $user = $this->orang();
        $this->actingAs($user)->post('/google', ['sandi' => 'Kuntau-Melak-77']);
        $this->jawab('sub-1');
        $this->get($this->kembali())->assertRedirect('/google')->assertSessionHasErrors('sandi');
        $this->assertNull($user->fresh()->google_id);

        $lama->pasangSandiSementara('Sementara-Asa-91');
        $this->assertNull($lama->fresh()->google_id);
    }

    public function test_lepas_dan_mati_selama_kuncinya_kosong(): void
    {
        $user = $this->orang(['google_id' => 'sub-1', 'google_sejak' => now()]);
        $this->get('/masuk')->assertSee('Masuk dengan Google');
        $this->actingAs($user)->delete('/google', ['sandi' => 'Kuntau-Melak-77'])->assertRedirect('/google');
        $this->assertNull($user->fresh()->google_id);

        config(['services.google' => ['id' => null, 'rahasia' => null]]);
        $this->get('/google')->assertNotFound();
        $this->get('/profil-saya')->assertOk()->assertDontSee('Masuk dengan Google');
        $this->post('/keluar');
        $this->get('/masuk/google')->assertNotFound();
        $this->get('/masuk')->assertDontSee('Masuk dengan Google');
    }
}
