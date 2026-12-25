<?php

namespace Tests\Feature;

use App\Filament\Pages\Pedoman as HalamanPedoman;
use App\Filament\Pages\PengesahanWarga;
use App\Filament\Resources\Jabatan\JabatanResource;
use App\Filament\Resources\Periode\PeriodeResource;
use App\Models\Member;
use App\Models\User;
use App\Support\Pedoman;
use App\Support\Pengesahan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-57 sampai BR-59. */
class KartuWargaTest extends TestCase
{
    use RefreshDatabase;

    private function warga(string $tingkatan = 'merah_warga_1', string $niw = '00000912'): Member
    {
        $member = Member::factory()->create();
        $member->tingkat_keanggotaan = 'warga';
        $member->tingkatan = $tingkatan;
        $member->no_warga = $niw;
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

    public function test_hanya_warga_yang_berkartu(): void
    {
        $this->actingAs($this->warga('merah_warga_2')->user)->get(route('kartu'))->assertOk()
            ->assertSee('Kartu Tanda Warga')->assertSee('00000912')->assertSee('Warga Tingkat II')->assertSee('Menunggu pengesahan Guru Besar')->assertDontSee('Unduh kartu');

        // BR-63: siswa hanya bernomor. Alamat kartunya, unggah fotonya, dan QR lamanya tertutup.
        $siswa = $this->biasa();
        $kode = $siswa->kodeKartu();
        $this->actingAs($siswa->user)->get(route('kartu'))->assertNotFound();
        $this->post(route('kartu.foto.pasang', $siswa), ['foto' => UploadedFile::fake()->image('a.jpg', 600, 900)])->assertNotFound();
        $this->get(route('kartu.periksa', $kode))->assertNotFound()->assertDontSee($siswa->user->nama);
        $this->get(route('dasbor'))->assertOk()->assertSee('Siswa, belum Warga')->assertSee('Nomor siswa')->assertSee($siswa->nia)
            ->assertDontSee('data:image/svg+xml', false)->assertDontSee('Unduh kartu')->assertDontSee('Kartu Siswa');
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

    private function guruBesar(): User
    {
        $user = $this->warga('putih_warga_3', '00000901')->user;
        $user->forceFill(['is_guru_besar' => true, 'nama' => 'Suryadi Hasan', 'harus_ganti_sandi' => false])->save();

        return $user->fresh();
    }

    public function test_guru_besar_mengesahkan_dan_parafnya_terbaca_di_qr(): void
    {
        $m = $this->warga();
        $alamat = route('kartu.periksa', $m->kodeKartu());
        $this->get($alamat)->assertOk()->assertSee('belum disahkan')->assertDontSee('Diparaf secara digital');

        $gb = $this->guruBesar();
        $this->actingAs($gb)->get('/admin')->assertSee('Warga menunggu pengesahanmu');
        $this->get('/admin/pengesahan')->assertOk()->assertSee($m->user->nama)->assertSee('Halaman sejenis');
        Livewire::test(PengesahanWarga::class)->callAction('sahkan', arguments: ['id' => $m->id])->assertHasNoActionErrors()->assertSee(Pengesahan::kode($m->fresh()));

        $m->refresh();
        $this->assertTrue(Pengesahan::sah($m));
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'disahkan', 'subject_id' => $m->id, 'actor_id' => $gb->id]);

        auth()->logout();
        $this->get($alamat)->assertSee('Warga sah')->assertSee('Suryadi Hasan')->assertSee(Pengesahan::kode($m));
        $this->actingAs($m->user)->get(route('kartu'))->assertSee('Unduh kartu')->assertSee('Disahkan Suryadi Hasan');

        // NIW yang sudah diparaf tidak bisa diganti sendiri.
        $this->get(route('profil-saya'))->assertDontSee('name="no_warga"', false);
        $this->put(route('profil-saya.simpan'), ['no_warga' => '99999999']);
        $this->assertSame('00000912', $m->fresh()->no_warga);
    }

    public function test_beberapa_warga_disahkan_sekaligus(): void
    {
        $gb = $this->guruBesar();
        $semua = collect([$this->warga(), $this->warga('merah_warga_2', '00000913')]);
        $this->actingAs($gb);
        Livewire::test(PengesahanWarga::class)->callAction('sahkanSemua')->assertHasNoActionErrors();
        $semua->each(fn (Member $m) => $this->assertTrue(Pengesahan::sah($m->fresh())));
    }

    public function test_paraf_gugur_kalau_isi_kartunya_berubah(): void
    {
        $m = $this->warga();
        $gb = $this->guruBesar();
        $this->assertTrue(Pengesahan::sahkan($m, $gb));
        $this->assertTrue(Pengesahan::sah($m->fresh()));

        foreach ([['no_warga' => '00000999'], ['tingkatan' => 'merah_warga_2', 'tingkatan_urutan' => 5], ['tanggal_naik_warga' => '2020-01-01'], ['disahkan_oleh' => 'Orang Lain']] as $ubah) {
            $asli = (array) DB::table('members')->find($m->id);
            DB::table('members')->where('id', $m->id)->update($ubah);
            $this->assertFalse(Pengesahan::sah($m->fresh()), json_encode($ubah));
            DB::table('members')->where('id', $m->id)->update(array_intersect_key($asli, $ubah));
        }

        $m->user->update(['nama' => 'Nama Baru']);
        $this->assertFalse(Pengesahan::sah($m->fresh()));
        $this->assertTrue(Pengesahan::menunggu()->contains('id', $m->id));
    }

    public function test_selain_guru_besar_tidak_bisa_mengesahkan(): void
    {
        $m = $this->warga();
        $admin = $this->biasa()->user;
        $admin->forceFill(['is_admin' => true, 'hak' => ['anggota', 'tingkat']])->save();
        $this->assertFalse(Pengesahan::sahkan($m, $admin->fresh()));
        $this->actingAs($admin->fresh());
        Livewire::test(PengesahanWarga::class)->assertSee($m->user->nama)->assertSee('Hanya Guru Besar yang bisa mengesahkan')
            ->assertActionHidden('sahkanSemua')->call('mountAction', 'sahkan', ['id' => $m->id]);
        $this->assertFalse(Pengesahan::sah($m->fresh()));

        // Sandi Guru Besar baru direset orang lain: ditahan dulu.
        $gb = $this->guruBesar();
        $gb->forceFill(['sandi_direset_pada' => now()->subDay()])->save();
        $this->assertFalse(Pengesahan::sahkan($m, $gb->fresh()));

        // Data belum lengkap, atau belum Warga.
        $gb->forceFill(['sandi_direset_pada' => null])->save();
        $m->no_warga = null;
        $m->save();
        $this->assertFalse(Pengesahan::sahkan($m->fresh(), $gb->fresh()));
        $this->assertFalse(Pengesahan::sahkan($this->biasa(), $gb->fresh()));
    }
}
