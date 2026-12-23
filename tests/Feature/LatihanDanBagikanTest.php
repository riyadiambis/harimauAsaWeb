<?php

namespace Tests\Feature;

use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\Member;
use App\Models\Post;
use App\Models\Ranting;
use App\Models\User;
use App\Models\Wilayah;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LatihanDanBagikanTest extends TestCase
{
    use RefreshDatabase;

    public function test_jadwal_latihan_tampil_hanya_kalau_diisi(): void
    {
        $ranting = Ranting::create(['wilayah_id' => Wilayah::create(['nama' => 'Kutai Barat', 'urutan' => 1])->id, 'nama' => 'Melak Uji', 'urutan' => 1]);
        $this->get('/')->assertOk()->assertDontSee('Ranting Melak Uji');
        $this->get('/struktur')->assertOk()->assertDontSee('Latihan:');

        $ranting->update(['jadwal_latihan' => 'Selasa dan Jumat', 'tempat_latihan' => 'Balai kampung']);
        $this->get('/')->assertSee('Ranting Melak Uji')->assertSee('Balai kampung');
        $this->get('/struktur')->assertSee('Latihan: Selasa dan Jumat. Balai kampung');
    }

    public function test_hanya_kabar_umum_yang_bisa_dibagikan(): void
    {
        $user = User::factory()->create();
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);
        $umum = Post::factory()->create(['tipe' => 'artikel', 'status' => 'terbit', 'visibilitas' => 'publik', 'published_at' => now()->subDay()]);
        $dalam = Post::factory()->create(['tipe' => 'pengumuman', 'status' => 'terbit', 'visibilitas' => 'anggota', 'published_at' => now()->subDay()]);

        $this->actingAs($user)->get("/artikel/{$umum->slug}")->assertOk()->assertSee('https://wa.me/?text=', false);
        $this->get("/pengumuman/{$dalam->slug}")->assertOk()->assertDontSee('https://wa.me/?text=', false);
    }

    public function test_banyak_pendaftar_disetujui_sekaligus(): void
    {
        $sekben = User::factory()->create();
        $sekben->forceFill(['is_sekben' => true])->save();
        Member::factory()->create(['user_id' => $sekben->id, 'status' => 'aktif']);
        $baru = Member::factory()->count(3)->create(['status' => 'pending', 'nia' => null]);

        $this->actingAs($sekben);
        Livewire::test(ListAnggota::class)
            ->selectTableRecords($baru->pluck('id')->all())
            ->callAction(TestAction::make('setujuiTerpilih')->table()->bulk());

        $this->assertSame(3, Member::whereKey($baru->pluck('id'))->where('status', 'aktif')->whereNotNull('nia')->distinct()->count('nia'));
    }
}
