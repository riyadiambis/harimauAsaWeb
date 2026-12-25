<?php

namespace Tests\Feature;

use App\Filament\Pages\Absensi;
use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-42, BR-43, BR-44. */
class LatihanDanKartuTest extends TestCase
{
    use RefreshDatabase;

    private function pengurus(string $bendera = 'is_sekben'): User
    {
        $user = User::factory()->create();
        $user->{$bendera} = true;
        $user->save();

        return $user->fresh();
    }

    private function anggota(?Ranting $ranting = null, array $isi = []): Member
    {
        return Member::factory()->create(['status' => 'aktif', 'ranting_id' => $ranting?->id, ...$isi])->fresh();
    }

    public function test_absensi_disimpan_diperbaiki_dan_dibuka_lagi(): void
    {
        $r = Ranting::factory()->create();
        [$a, $b, $lain] = [$this->anggota($r), $this->anggota($r), $this->anggota(Ranting::factory()->create())];
        $this->actingAs($this->pengurus());

        $hal = Livewire::test(Absensi::class)->set('ranting', $r->id)
            ->assertSee($a->user->nama)->assertDontSee($lain->user->nama)
            ->set('catatan', 'Jurus satu')
            ->set('status', [$a->id => 'hadir', $b->id => 'ngawur', $lain->id => 'hadir'])->call('simpan');

        // Orang ranting lain dan pilihan ngawur tidak ikut.
        $this->assertSame([[$a->id, 'hadir']], Kehadiran::get()->map(fn ($k) => [$k->member_id, $k->status])->all());

        $hal->set('status', [$a->id => 'izin', $b->id => 'hadir'])->call('simpan');
        $this->assertDatabaseCount('latihan', 1);
        $this->assertDatabaseHas('kehadiran', ['member_id' => $a->id, 'status' => 'izin']);

        $hal->set('tanggal', today()->subDay()->toDateString())->assertSet('status', [])->assertSet('sudahAda', false)
            ->call('buka', Latihan::first()->id)->assertSet('catatan', 'Jurus satu')->assertSet('sudahAda', true)
            ->set('tanggal', today()->addWeek()->toDateString())->assertSet('tanggal', today()->toDateString())
            ->set('tanggal', 'ngawur')->assertSet('tanggal', today()->toDateString());

        $hal->call('hapus', Latihan::first()->id);
        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_hanya_guru_besar_dan_sekben_yang_mengisi_absensi(): void
    {
        foreach (['is_guru_besar' => 200, 'is_sekben' => 200, 'is_admin' => 403, 'is_editor' => 403] as $bendera => $kode) {
            $user = $this->pengurus($bendera);
            Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);
            $this->actingAs($user->fresh())->get('/admin/absensi')->assertStatus($kode);
        }
    }

    public function test_anggota_hanya_melihat_catatannya_sendiri(): void
    {
        $r = Ranting::factory()->create();
        [$a, $b] = [$this->anggota($r), $this->anggota($r)];
        $l = Latihan::create(['ranting_id' => $r->id, 'tanggal' => today(), 'catatan' => 'Latihan napas']);
        $l->kehadiran()->create(['member_id' => $a->id, 'status' => 'hadir']);

        $this->actingAs($a->user)->get('/latihan')->assertOk()->assertSee('Hadir 1 dari 1 latihan')->assertSee('Latihan napas');
        $this->actingAs($b->user)->get('/latihan')->assertOk()->assertSee('Belum ada catatan')->assertDontSee('Latihan napas');

        // Ranting dihapus, catatannya tetap terbaca.
        $l->update(['catatan' => null]);
        $r->delete();
        $this->actingAs($a->user->fresh())->get('/latihan')->assertOk()->assertSee('Hadir 1 dari 1 latihan');
    }

    public function test_ganti_sabuk_mencatat_tanggalnya_dan_salah_tekan_tidak_membekas(): void
    {
        $m = $this->anggota(null, ['tingkatan' => 'hitam_polos']);
        $this->travelTo('2027-02-01 10:00');
        $m->update(['tingkatan' => 'putih_warga_3']);
        $m->update(['tingkatan' => 'kuning']);
        $this->assertSame(['kuning'], $m->riwayatSabuk()->pluck('tingkatan')->all());

        $this->travelTo('2027-08-01 10:00');
        $m->update(['tingkatan' => 'oren']);
        $this->actingAs($m->user)->get('/profil-saya')->assertSeeInOrder(['Kuning', 'Sejak 1 Februari 2027', 'Oren, sekarang', 'Sejak 1 Agustus 2027']);
    }

    public function test_pengurus_membetulkan_riwayat_sabuk(): void
    {
        $m = $this->anggota(null, ['tingkatan' => 'kuning']);
        $aksi = TestAction::make('riwayatSabuk')->table($m);

        $this->actingAs($this->pengurus('is_admin'));
        Livewire::test(ListAnggota::class)->assertActionHidden($aksi);

        $this->actingAs($this->pengurus());
        Livewire::test(ListAnggota::class)->callAction($aksi, ['riwayat' => [
            ['tingkatan' => 'hitam_polos', 'tanggal' => '2024-01-05'], ['tingkatan' => 'kuning', 'tanggal' => '2025-03-10'],
        ]])->assertHasNoActionErrors();
        $this->assertSame('2025-03-10', $m->riwayatSabuk()->where('tingkatan', 'kuning')->first()->tanggal->toDateString());

        Livewire::test(ListAnggota::class)->callAction($aksi, ['riwayat' => [['tingkatan' => 'kuning', 'tanggal' => today()->addDay()->toDateString()]]])->assertHasActionErrors();
        $this->assertSame(2, $m->riwayatSabuk()->count());
    }

    public function test_kartu_berlaku_selama_aktif_dan_kodenya_bisa_diganti(): void
    {
        $m = $this->anggota(null, ['tingkatan' => 'merah_warga_1', 'tingkat_keanggotaan' => 'warga', 'no_warga' => '00000912']);
        $m->user->update(['no_hp' => '081234567890']);
        $this->actingAs($m->user)->get('/kartu')->assertOk()->assertSee('00000912')->assertSee('data:image/svg+xml', false);
        $lama = $m->fresh()->kode_kartu;
        $this->assertSame(32, strlen($lama));

        auth()->logout();
        $this->get("/kartu/{$lama}")->assertOk()->assertSee('belum disahkan')->assertSee($m->user->nama)
            ->assertDontSee('081234567890')->assertDontSee($m->user->username)->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->actingAs($m->user->fresh())->post('/kartu')->assertRedirect('/kartu');
        $this->get("/kartu/{$lama}")->assertNotFound()->assertSee('Kartu tidak berlaku');

        $baru = $m->fresh()->kode_kartu;
        $m->fresh()->update(['status' => 'alumni']);
        auth()->logout();
        $this->get("/kartu/{$baru}")->assertNotFound()->assertDontSee($m->user->nama);
        $this->get('/kartu/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/kartu')->assertRedirect('/masuk');
    }

    public function test_data_contoh_aman_diulang_dan_hilang_bersama_akun_uji(): void
    {
        $this->seed();
        $this->artisan('db:seed', ['--class' => 'ContohLatihanSeeder', '--force' => true])->assertSuccessful();
        $jumlah = Kehadiran::count();
        $this->assertGreaterThan(30, $jumlah);
        $this->artisan('db:seed', ['--class' => 'ContohLatihanSeeder', '--force' => true]);
        $this->assertSame($jumlah, Kehadiran::count());

        $admin = User::factory()->create(['username' => 'adminasli']);
        $admin->is_admin = true;
        $admin->save();
        $this->anggota(null, ['user_id' => $admin->id]);
        $this->artisan('akun-uji:hapus', ['--ya' => true])->assertSuccessful();
        $this->assertDatabaseCount('latihan', 0);
        $this->assertDatabaseCount('riwayat_sabuk', 0);
    }
}
