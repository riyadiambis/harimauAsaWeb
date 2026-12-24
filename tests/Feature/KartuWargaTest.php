<?php

namespace Tests\Feature;

use App\Filament\Pages\Pedoman as HalamanPedoman;
use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\Periode\PeriodeResource;
use App\Models\Member;
use App\Models\User;
use App\Support\Pedoman;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-57 sampai BR-59. */
class KartuWargaTest extends TestCase
{
    use RefreshDatabase;

    private function warga(string $tingkatan = 'merah_warga_1'): Member
    {
        $member = Member::factory()->create();
        $member->tingkat_keanggotaan = 'warga';
        $member->tingkatan = $tingkatan;
        $member->no_warga = '00000912';
        $member->status = 'aktif';
        $member->save();

        return $member->fresh();
    }

    private function biasa(): Member
    {
        $member = Member::factory()->create();
        $member->status = 'aktif';
        $member->save();

        return $member->fresh();
    }

    public function test_warga_mendapat_kartu_tanda_warga_dan_anggota_mendapat_kartu_siswa(): void
    {
        $this->actingAs($this->warga('merah_warga_2')->user)->get(route('kartu'))->assertOk()
            ->assertSee('Kartu Tanda Warga')->assertSee('00000912')->assertSee('Warga Tingkat II')->assertSee('Unduh kartu');

        $this->actingAs($this->biasa()->user)->get(route('kartu'))->assertOk()
            ->assertSee('Kartu Siswa')->assertSee('Hitam polos')->assertSee('Pasang foto')->assertDontSee('Warga Tingkat');
    }

    public function test_foto_dipotong_disimpan_privat_dan_yang_lama_dihapus(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $m = $this->warga();

        $this->actingAs($m->user)->post(route('kartu.foto.pasang', $m), ['foto' => UploadedFile::fake()->image('a.jpg', 1600, 1200)])->assertRedirect(route('kartu'));
        $lama = $m->fresh()->foto_kartu;
        Storage::disk('local')->assertExists($lama);
        $this->assertSame([], Storage::disk('public')->allFiles());

        [$l, $t] = getimagesizefromstring(Storage::disk('local')->get($lama));
        $this->assertEqualsWithDelta(0.65, $l / $t, 0.01);

        $this->get(route('kartu.foto', $m))->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post(route('kartu.foto.pasang', $m), ['foto' => UploadedFile::fake()->image('b.png', 520, 800)]);
        Storage::disk('local')->assertMissing($lama);

        $this->delete(route('kartu.foto.hapus', $m))->assertRedirect();
        $this->assertNull($m->fresh()->foto_kartu);
        $this->get(route('kartu.foto', $m))->assertNotFound();
    }

    public function test_orang_lain_tidak_bisa_membuka_kartu_atau_fotonya(): void
    {
        Storage::fake('local');
        $m = $this->warga();
        $this->post(route('kartu.foto.pasang', $m))->assertRedirect(route('masuk'));
        $this->get(route('kartu.foto', $m))->assertRedirect(route('masuk'));

        $lain = $this->biasa()->user;
        $this->actingAs($lain)->get(route('kartu.lihat', $m))->assertForbidden();
        $this->actingAs($lain)->get(route('kartu.foto', $m))->assertForbidden();
        $this->actingAs($lain)->post(route('kartu.foto.pasang', $m), ['foto' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->actingAs($lain)->delete(route('kartu.foto.hapus', $m))->assertForbidden();
    }

    public function test_pengurus_anggota_boleh_memasangkan_foto(): void
    {
        Storage::fake('local');
        $m = $this->warga();
        $gb = User::factory()->create();
        $gb->forceFill(['is_guru_besar' => true])->save();

        $this->actingAs($gb)->get(route('kartu.lihat', $m))->assertOk()->assertDontSee('Ganti kode QR');
        $this->actingAs($gb)->post(route('kartu.foto.pasang', $m), ['foto' => UploadedFile::fake()->image('a.jpg', 600, 900)])->assertRedirect(route('kartu.lihat', $m));
        $this->assertNotNull($m->fresh()->foto_kartu);
    }

    public function test_berkas_bukan_gambar_ditolak_dan_foto_tidak_tampil_di_halaman_pindai(): void
    {
        Storage::fake('local');
        $m = $this->warga();
        $this->actingAs($m->user)->post(route('kartu.foto.pasang', $m), ['foto' => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')])->assertSessionHasErrors('foto');

        $m->foto_kartu = 'foto-kartu/x.webp';
        $m->save();
        $this->get(route('kartu.periksa', $m->kodeKartu()))->assertOk()->assertDontSee('foto-kartu')->assertDontSee('/kartu-warga/');
    }

    public function test_pedoman_dibaca_anggota_dan_diubah_pemegang_hak_materi(): void
    {
        $orang = $this->biasa()->user;
        $this->actingAs($orang)->get(route('dasbor'))->assertDontSee('Pedoman latihan');
        $this->assertTrue(Pedoman::simpan(['1_fisik' => "Lari\nPush up", '2_jurus' => '  ']));
        $this->assertSame(['1_fisik' => "Lari\nPush up"], Pedoman::isi());
        $this->assertFalse(Pedoman::simpan(['1_fisik' => "Lari\nPush up"]));

        $this->actingAs($orang)->get(route('pedoman'))->assertOk()->assertSee('Push up')->assertSee('Hitam ke kuning');
        $this->actingAs($orang)->get(route('dasbor'))->assertSee('Pedoman latihan');
        $this->actingAs($orang)->get('/admin/pedoman-latihan')->assertForbidden();

        $pelatih = $this->biasa()->user;
        $pelatih->forceFill(['hak' => ['materi']])->save();
        $this->actingAs($pelatih->fresh());
        $this->assertTrue(HalamanPedoman::canAccess());
        Livewire::test(HalamanPedoman::class)->fillForm(['3_jurus' => 'Kunci Warga'])->call('simpan')->assertHasNoFormErrors();
        $this->assertSame('Kunci Warga', Pedoman::isi()['3_jurus']);
    }

    public function test_menu_sejenis_menjadi_satu_dengan_tab(): void
    {
        $gb = $this->biasa()->user;
        $gb->forceFill(['is_guru_besar' => true])->save();
        $this->actingAs($gb->fresh());

        $this->assertTrue(JabatanResource::shouldRegisterNavigation());
        $this->assertFalse(PeriodeResource::shouldRegisterNavigation());
        $this->get(PeriodeResource::getUrl())->assertOk()->assertSee('Halaman sejenis')->assertSee('Riwayat Guru Besar');
    }
}
