<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-48. */
class SandiSementaraTest extends TestCase
{
    use RefreshDatabase;

    private function orang(bool $sementara, string $hak = ''): User
    {
        $user = User::factory()->create();
        $user->harus_ganti_sandi = $sementara;
        if ($hak !== '') {
            $user->{$hak} = true;
        }
        $user->save();
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);

        return $user->fresh();
    }

    public function test_yang_belum_ganti_sandi_kelihatan_dan_hilang_sesudah_diganti(): void
    {
        $belum = $this->orang(true);
        $sudah = $this->orang(false);
        $sekben = $this->orang(false, 'is_sekben');

        $this->actingAs($sekben)->get('/admin')->assertSee('anggota belum mengganti sandi sementara');
        Livewire::test(ListAnggota::class)->assertSee('Sandi masih sementara')
            ->filterTable('sandi_sementara')
            ->assertCanSeeTableRecords([$belum->member])->assertCanNotSeeTableRecords([$sudah->member]);

        $this->actingAs($belum)->get('/dashboard')->assertRedirect('/ganti-sandi');
        $this->put('/ganti-sandi', ['password' => 'Rahasia-Baru-88', 'password_confirmation' => 'Rahasia-Baru-88'])->assertSessionHasNoErrors();
        $this->assertFalse($belum->fresh()->harus_ganti_sandi);

        $this->actingAs($sekben)->get('/admin')->assertDontSee('anggota belum mengganti sandi sementara');
    }

    public function test_editor_tidak_melihat_penandanya(): void
    {
        $this->orang(true);
        $this->actingAs($this->orang(false, 'is_editor'))->get('/admin')->assertDontSee('belum mengganti sandi sementara');
        Livewire::test(ListAnggota::class)->assertTableColumnExists('user.nama', fn ($k): bool => $k->getDescriptionBelow() === null, Member::first());
    }
}
