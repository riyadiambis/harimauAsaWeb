<?php

namespace Tests\Feature\Auth;

use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use App\Support\DuaLangkah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * A-13: kode masuk dua langkah.
 */
class DuaLangkahTest extends TestCase
{
    use RefreshDatabase;

    private const KUNCI = 'ADUMJO5634NPDEKWADUMJO5634NPDEKW';

    private function admin(bool $menyala = true): User
    {
        $user = User::factory()->create(['password' => 'rahasia123', 'no_hp' => '081234567890']);
        $user->forceFill([
            'is_admin' => true,
            ...($menyala ? ['dua_langkah_kunci' => self::KUNCI, 'dua_langkah_sejak' => now(), 'dua_langkah_terakhir' => 0] : []),
        ])->save();
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif', 'ranting_id' => Ranting::factory()->create()->id]);

        return $user->fresh();
    }

    private function kode(string $kunci = self::KUNCI): string
    {
        return (new Google2FA)->getCurrentOtp($kunci);
    }

    private function masuk(User $user): void
    {
        $this->post(route('masuk'), ['username' => $user->username, 'password' => 'rahasia123'])->assertSessionHasNoErrors();
    }

    public function test_kata_sandi_saja_tidak_cukup(): void
    {
        $this->masuk($this->admin());

        foreach (['/dashboard', '/profil-saya', '/dua-langkah', '/ganti-sandi', '/admin', '/admin/anggota', '/laporan-kas/unduh'] as $alamat) {
            $this->get($alamat)->assertRedirect(route('kode-masuk'));
        }

        $this->get(route('kode-masuk'))->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_kode_yang_benar_membuka_semuanya(): void
    {
        $this->masuk($this->admin());
        $this->get('/admin/anggota')->assertRedirect(route('kode-masuk'));

        $kode = $this->kode();
        $this->post(route('kode-masuk.periksa'), ['kode' => substr($kode, 0, 3).' '.substr($kode, 3)])->assertRedirect(url('/admin/anggota'));
        $this->get('/admin/anggota')->assertOk();
        $this->get(route('kode-masuk'))->assertRedirect(url('/admin'));
    }

    public function test_kode_tidak_bisa_dipakai_dua_kali(): void
    {
        $user = $this->admin();
        $kode = $this->kode();
        $this->masuk($user);
        $this->post(route('kode-masuk.periksa'), ['kode' => $kode])->assertSessionHasNoErrors();
        $this->post(route('keluar'));

        $this->masuk($user);
        $this->post(route('kode-masuk.periksa'), ['kode' => $kode])->assertSessionHasErrors('kode');
        $this->get('/dashboard')->assertRedirect(route('kode-masuk'));
    }

    public function test_menebak_dibatasi_lima_kali_semenit(): void
    {
        $this->masuk($this->admin());

        foreach (range(1, 5) as $_) {
            $this->post(route('kode-masuk.periksa'), ['kode' => '000000'])->assertSessionHasErrors('kode');
        }

        $this->post(route('kode-masuk.periksa'), ['kode' => $this->kode()])->assertSessionHasErrors('kode');
        $this->get('/admin')->assertRedirect(route('kode-masuk'));
    }

    public function test_memasang_lalu_mematikan(): void
    {
        $user = $this->admin(menyala: false);
        $this->actingAs($user)->get(route('dua-langkah'))->assertOk()->assertSee('Pindai kode ini');
        $kunci = decrypt(session('dua_langkah_calon'));

        $this->post(route('dua-langkah.pasang'), ['kode' => '000000'])->assertSessionHasErrors('kode');
        $this->assertNull($user->fresh()->dua_langkah_sejak);

        $this->post(route('dua-langkah.pasang'), ['kode' => $this->kode($kunci)])->assertSessionHasNoErrors();
        $this->assertSame($kunci, $user->fresh()->dua_langkah_kunci);
        $this->assertStringNotContainsString($kunci, DB::table('users')->where('id', $user->id)->value('dua_langkah_kunci'));
        $this->assertStringNotContainsString($kunci, AuditLog::all()->toJson());

        // Yang memasang tidak langsung terusir dari sesinya sendiri.
        $this->actingAs($user->fresh())->get(route('dua-langkah'))->assertOk()->assertSee('Sedang menyala');

        $this->delete(route('dua-langkah.matikan'), ['kode' => '000000'])->assertSessionHasErrors('kode');
        $user->fresh()->forceFill(['dua_langkah_terakhir' => 0])->save();
        $this->delete(route('dua-langkah.matikan'), ['kode' => $this->kode($kunci)])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->dua_langkah_kunci);
    }

    public function test_admin_lain_bisa_membantu_yang_hp_nya_hilang(): void
    {
        $korban = $this->admin();
        $penolong = $this->admin(menyala: false);

        $this->actingAs($penolong);
        Livewire::test(ListAnggota::class)
            ->assertTableActionHidden('matikanDuaLangkah', $penolong->member)
            ->callTableAction('matikanDuaLangkah', $korban->member);
        $this->assertNull($korban->fresh()->dua_langkah_sejak);

        $sekben = User::factory()->create();
        $sekben->forceFill(['is_sekben' => true])->save();
        $this->assertFalse($sekben->can('matikanDuaLangkah', $this->admin()));
    }

    public function test_jalan_terakhir_lewat_server(): void
    {
        $user = $this->admin();
        $this->artisan('akun:matikan-dua-langkah', ['username' => $user->username])->assertSuccessful();
        $this->assertFalse(app(DuaLangkah::class)->perluKode($user->fresh()));
        $this->artisan('akun:matikan-dua-langkah', ['username' => 'tidakada'])->assertFailed();
    }

    public function test_yang_tidak_memasang_tidak_terganggu(): void
    {
        $this->masuk($this->admin(menyala: false));
        $this->get('/dashboard')->assertOk();
        $this->get('/admin')->assertOk()->assertSee('Akunmu baru dijaga kata sandi saja');
    }
}
