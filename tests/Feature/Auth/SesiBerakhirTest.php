<?php

namespace Tests\Feature\Auth;

use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * A-14: pencabutan akses berlaku bagi yang sedang masuk, bukan hanya di pintu.
 */
class SesiBerakhirTest extends TestCase
{
    use RefreshDatabase;

    private function masuk(array $hak = []): User
    {
        $user = User::factory()->create(['password' => 'rahasia123', 'no_hp' => '081234567890']);
        $user->forceFill($hak)->save();
        Member::factory()->warga()->create(['user_id' => $user->id, 'status' => 'aktif', 'ranting_id' => Ranting::factory()->create()->id]);
        $this->post(route('masuk'), ['username' => $user->username, 'password' => 'rahasia123'])->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertOk();

        return $user->fresh();
    }

    /** Permintaan berikutnya memuat orangnya lagi dari sesi, seperti di browser. */
    private function permintaanBaru(): void
    {
        $this->app['auth']->forgetGuards();
    }

    #[DataProvider('statusBerhenti')]
    public function test_yang_dinonaktifkan_langsung_keluar(string $status): void
    {
        $user = $this->masuk();
        $user->member->update(['status' => $status]);
        $this->permintaanBaru();

        $this->get('/kas')->assertRedirect(route('masuk'))->assertSessionHasErrors('username');
        $this->permintaanBaru();
        $this->assertGuest();
    }

    /** @return array<string, array<int, string>> */
    public static function statusBerhenti(): array
    {
        return ['non-aktif' => ['non_aktif'], 'alumni' => ['alumni']];
    }

    public function test_pengurus_yang_dinonaktifkan_keluar_dari_panel(): void
    {
        $user = $this->masuk(['is_sekben' => true]);
        $this->get('/admin/verifikasi')->assertOk();
        $user->member->update(['status' => 'non_aktif']);
        $this->permintaanBaru();

        $this->get('/admin/verifikasi')->assertRedirect(route('masuk'));
        $this->assertGuest();
    }

    public function test_halaman_umum_pun_tidak_menganggapnya_anggota(): void
    {
        $user = $this->masuk();
        $user->member->update(['status' => 'non_aktif']);
        $this->permintaanBaru();

        $this->get('/artikel')->assertRedirect(route('masuk'));
        $this->permintaanBaru();
        $this->get('/artikel')->assertOk();
    }

    public function test_reset_sandi_mengeluarkan_perangkat_lama(): void
    {
        $user = $this->masuk();
        $ingat = $user->remember_token;
        $user->pasangSandiSementara('sementara12');
        $this->permintaanBaru();

        // Tanpa ini, perangkat lama bisa membuat sandi baru di /ganti-sandi.
        $this->put(route('ganti-sandi.update'), ['password' => 'punyapencuri1', 'password_confirmation' => 'punyapencuri1'])->assertRedirect(route('masuk'));
        $this->assertGuest();
        $this->assertTrue($user->fresh()->harus_ganti_sandi);
        $this->assertNotSame($ingat, $user->fresh()->remember_token);
    }

    public function test_mengganti_sandi_sendiri_tidak_mengeluarkan_diri(): void
    {
        $user = $this->masuk();
        $this->put(route('ganti-sandi.update'), ['sandi_lama' => 'rahasia123', 'password' => 'sandibaru123', 'password_confirmation' => 'sandibaru123'])->assertSessionHasNoErrors();
        $this->permintaanBaru();

        $this->get('/dashboard')->assertOk();
        $this->assertAuthenticatedAs($user);
    }
}
