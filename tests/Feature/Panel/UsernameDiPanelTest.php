<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\Anggota\AnggotaResource;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * A-7 menyampaikan sandi sementara lewat WhatsApp, dan sandi tanpa username
 * tidak bisa dipakai masuk. A-11 melarang username di halaman PUBLIK; panel
 * berada di balik gerbang B-15 dan bukan halaman publik.
 *
 * Tempatnya rincian saja, bukan kolom di daftar — supaya tidak terbaca sekali
 * pandang oleh setiap pemegang hak akses (B-17).
 */
class UsernameDiPanelTest extends TestCase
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

    public function test_username_terbaca_di_halaman_rincian(): void
    {
        $anggota = Member::factory()->aktif()->create();
        $anggota->user->forceFill(['username' => 'kandidatuji'])->save();

        $this->actingAs($this->penggunaDengan(['is_sekben']))
            ->get(AnggotaResource::getUrl('view', ['record' => $anggota]))
            ->assertSuccessful()
            ->assertSee('kandidatuji');
    }

    /** B-17: Editor pun boleh membaca rincian, jadi ia ikut melihatnya. */
    #[TestWith(['is_guru_besar'])]
    #[TestWith(['is_admin'])]
    #[TestWith(['is_editor'])]
    public function test_semua_pemegang_hak_akses_melihatnya_di_rincian(string $bendera): void
    {
        $anggota = Member::factory()->aktif()->create();
        $anggota->user->forceFill(['username' => 'kandidatuji'])->save();

        $this->actingAs($this->penggunaDengan([$bendera]))
            ->get(AnggotaResource::getUrl('view', ['record' => $anggota]))
            ->assertSee('kandidatuji');
    }

    /** Bukan kolom di daftar — itu batas yang ditegaskan A-11. */
    public function test_username_bukan_kolom_di_daftar(): void
    {
        $anggota = Member::factory()->aktif()->create();
        $anggota->user->forceFill(['username' => 'kandidatuji'])->save();

        $this->actingAs($this->penggunaDengan(['is_sekben']))
            ->get(AnggotaResource::getUrl('index'))
            ->assertSuccessful()
            ->assertDontSee('kandidatuji');
    }
}
