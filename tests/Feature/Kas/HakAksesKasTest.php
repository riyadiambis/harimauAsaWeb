<?php

namespace Tests\Feature\Kas;

use App\Filament\Resources\PeriodKas\PeriodKasResource;
use App\Models\Period;
use App\Models\User;
use Database\Seeders\AkunUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * C-12: yang berhak mengelola periode kas `is_sekben` SAJA.
 *
 * Tes ini sengaja menguji PERBEDAANNYA dari policy tetangga, bukan sekadar
 * "yang berhak bisa". B-2, B-4, B-5, dan B-16 semuanya memberi wewenang ke Guru
 * Besar dan Sekben bersama; C-12 tidak. Kalau suatu saat ada yang menyamakan
 * polanya karena bentuk kelasnya mirip, tes inilah yang merah.
 */
class HakAksesKasTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>  $bendera
     */
    private function penggunaDengan(array $bendera): User
    {
        $user = User::factory()->create();

        foreach ($bendera as $b) {
            $user->{$b} = true;
        }

        $user->save();

        return $user->fresh();
    }

    // --- C-12: per bendera hak akses -----------------------------------------

    #[TestWith(['is_sekben', true])]
    #[TestWith(['is_guru_besar', false])]
    #[TestWith(['is_admin', false])]
    #[TestWith(['is_editor', false])]
    public function test_hanya_sekben_yang_boleh_mengelola_periode_kas(string $bendera, bool $boleh): void
    {
        $pengguna = $this->penggunaDengan([$bendera]);
        $periode = Period::factory()->create();

        $this->assertSame($boleh, $pengguna->can('viewAny', Period::class), "viewAny / {$bendera}");
        $this->assertSame($boleh, $pengguna->can('create', Period::class), "create / {$bendera}");
        $this->assertSame($boleh, $pengguna->can('update', $periode), "update / {$bendera}");
        $this->assertSame($boleh, $pengguna->can('delete', $periode), "delete / {$bendera}");
    }

    /**
     * C-12 menyebutnya eksplisit: Guru Besar lolos hanya kalau ia juga memegang
     * `is_sekben` — lewat bendera itu, bukan lewat status Guru Besar-nya.
     */
    public function test_guru_besar_yang_juga_sekben_diterima(): void
    {
        $pengguna = $this->penggunaDengan(['is_guru_besar', 'is_sekben']);

        $this->assertTrue($pengguna->can('viewAny', Period::class));
    }

    // --- C-12 di pintu halaman, bukan hanya di policy -------------------------

    /**
     * Skenario uji 12, dengan akun uji yang disebut spek. Menembak URL-nya
     * langsung, jadi yang terbukti gerbang HTTP-nya — bukan cuma policy-nya.
     *
     * Satu akun per jalankan: AuthenticateSession mengakhiri sesi begitu
     * penggunanya berganti di tengah tes, dan permintaan kedua akan terbaca
     * sebagai tamu, bukan sebagai orang yang ditolak.
     */
    #[TestWith(['sekbenuang', 200])]
    #[TestWith(['gurubesar', 403])]
    #[TestWith(['adminmin', 403])]
    public function test_akun_uji_di_halaman_periode_kas(string $username, int $status): void
    {
        $this->seed(AkunUjiSeeder::class);

        $pengguna = User::where('username', $username)->firstOrFail();

        $this->actingAs($pengguna)
            ->get(PeriodKasResource::getUrl('index'))
            ->assertStatus($status);
    }

    /**
     * Penjaga bagi tes di atas: kalau suatu saat akun uji gurubesar diberi
     * `is_sekben`, penolakannya berhenti membuktikan C-12 dan tes ini yang
     * memberi tahu, bukan tes di atas yang diam-diam berubah arti.
     */
    public function test_akun_uji_guru_besar_tidak_memegang_is_sekben(): void
    {
        $this->seed(AkunUjiSeeder::class);

        $this->assertFalse((bool) User::where('username', 'gurubesar')->firstOrFail()->is_sekben);
    }

    /**
     * Menu di sisi kiri panel ikut aturan yang sama — pengurus yang tidak berhak
     * tidak boleh melihat pintunya, bukan menemukannya lalu ditolak.
     */
    #[TestWith(['is_sekben', true])]
    #[TestWith(['is_guru_besar', false])]
    #[TestWith(['is_admin', false])]
    #[TestWith(['is_editor', false])]
    public function test_menu_periode_kas_hanya_terlihat_oleh_sekben(string $bendera, bool $terlihat): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]));

        $this->assertSame($terlihat, PeriodKasResource::canViewAny(), "menu / {$bendera}");
    }
}
