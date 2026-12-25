<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** BR-56. */
class LengkapiDataTest extends TestCase
{
    use RefreshDatabase;

    private function orang(array $isi = [], array $member = []): User
    {
        $user = User::factory()->create(['username' => 'fikri_r', 'password' => 'Sandi-kuat-91', 'no_hp' => null, ...$isi]);
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif', 'ranting_id' => null, ...$member]);

        return $user->fresh();
    }

    public function test_ditawari_sekali_sesudah_masuk_lalu_tersimpan(): void
    {
        $ranting = Ranting::factory()->create(['nama' => 'Melak Ulu']);
        $user = $this->orang([], ['tingkat_keanggotaan' => 'warga', 'no_warga' => '12345678']);
        $this->post('/masuk', ['username' => 'fikri_r', 'password' => 'Sandi-kuat-91'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/lengkapi-data');
        $this->get('/lengkapi-data')->assertOk()->assertSee('Melak Ulu')->assertSee('Nanti saja');
        $this->get('/dashboard')->assertOk();

        $this->put('/profil-saya', ['dari' => 'lengkapi', 'no_hp' => '081234567890', 'ranting_id' => $ranting->id])->assertRedirect('/dashboard');
        $user->refresh();
        $this->assertSame(['081234567890', $ranting->id, '12345678'], [$user->no_hp, $user->member->ranting_id, $user->member->no_warga]);
        $this->get('/lengkapi-data')->assertRedirect('/dashboard');
    }

    public function test_ditawarkan_sesudah_mengganti_sandi_sementara(): void
    {
        $this->orang(['harus_ganti_sandi' => true]);
        $this->post('/masuk', ['username' => 'fikri_r', 'password' => 'Sandi-kuat-91']);
        $this->get('/dashboard')->assertRedirect('/ganti-sandi');
        $this->put('/ganti-sandi', ['password' => 'Harimau-baru-77', 'password_confirmation' => 'Harimau-baru-77'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/lengkapi-data');
    }

    public function test_yang_sudah_lengkap_tidak_ditawari(): void
    {
        $this->orang(['no_hp' => '081234567890'], ['ranting_id' => Ranting::factory()->create()->id]);
        $this->post('/masuk', ['username' => 'fikri_r', 'password' => 'Sandi-kuat-91']);
        $this->get('/dashboard')->assertOk();
    }

    public function test_nomor_siswa_tampil_di_beranda_saya(): void
    {
        $this->actingAs($this->orang())->get('/dashboard')->assertOk()->assertSee('Siswa, belum Warga')->assertDontSee('Pasang foto di kartumu');
    }
}
