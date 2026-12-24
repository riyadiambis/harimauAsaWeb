<?php

namespace Tests\Feature\Keanggotaan;

use App\Exceptions\PucukException;
use App\Filament\Pages\Persetujuan;
use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Filament\Resources\Jabatan\Pages\EditJabatan;
use App\Filament\Resources\Jabatan\Pages\SusunJabatan;
use App\Models\Jabatan;
use App\Models\Member;
use App\Models\PeriodeKepengurusan;
use App\Models\User;
use App\Models\UsulanJabatan;
use App\Support\Hak;
use App\Support\Pucuk;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-55. */
class PucukTest extends TestCase
{
    use RefreshDatabase;

    private PeriodeKepengurusan $periode;

    private User $guru;

    private User $ketua;

    private User $admin;

    private User $calon;

    /** @var array<string, Jabatan> */
    private array $kotak;

    protected function setUp(): void
    {
        parent::setUp();
        $this->periode = PeriodeKepengurusan::factory()->create(['aktif' => true]);
        [$this->guru, $this->ketua, $this->admin, $this->calon] = [$this->orang('Guru'), $this->orang('Ketua'), $this->orang('Admin'), $this->orang('Calon')];

        foreach (['guru_besar' => $this->guru, 'ketua' => $this->ketua, 'admin' => $this->admin] as $pucuk => $user) {
            $this->kotak[$pucuk] = Jabatan::factory()->create(['periode_id' => $this->periode->id, 'nama_jabatan' => Pucuk::NAMA[$pucuk], 'user_id' => $user->id, 'pucuk' => $pucuk, 'parent_id' => null, 'ranting_id' => null]);
        }
    }

    private function orang(string $nama, array $isi = []): User
    {
        $user = User::factory()->create(['nama' => $nama, ...$isi]);
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);

        return $user->fresh();
    }

    public function test_haknya_menempel_di_jabatan(): void
    {
        $this->assertTrue($this->guru->fresh()->is_guru_besar && $this->admin->fresh()->is_admin);
        $this->assertFalse($this->ketua->fresh()->is_admin || $this->admin->fresh()->is_guru_besar);
    }

    public function test_admin_berganti_sesudah_guru_besar_dan_ketua_setuju(): void
    {
        $this->actingAs($this->admin->fresh());
        Livewire::test(SusunJabatan::class)->callAction('ubah', ['user_id' => $this->calon->id], ['id' => $this->kotak['admin']->id])->assertHasNoActionErrors();
        $usulan = UsulanJabatan::sole();
        $this->assertSame(['menunggu', null], [$usulan->status, $usulan->suara]);
        $this->assertSame($this->admin->id, $this->kotak['admin']->fresh()->user_id);

        $this->actingAs($this->guru->fresh())->get('/admin')->assertOk()->assertSee('usulan jabatan menunggu persetujuanmu');
        Livewire::test(Persetujuan::class)->assertSee('Calon')->callAction('setujui', arguments: ['id' => $usulan->id])->assertNotified('Suaramu tercatat');
        $this->assertSame($this->admin->id, $this->kotak['admin']->fresh()->user_id);

        $this->actingAs($this->ketua->fresh());
        Livewire::test(Persetujuan::class)->callAction('setujui', arguments: ['id' => $usulan->id]);
        $this->assertSame(['disetujui', $this->calon->id], [$usulan->fresh()->status, $this->kotak['admin']->fresh()->user_id]);
        $this->assertSame([false, true], [$this->admin->fresh()->is_admin, $this->calon->fresh()->is_admin]);
    }

    public function test_yang_tidak_berhak_tidak_bisa_memutuskan(): void
    {
        $usulan = Pucuk::usulkan($this->guru, $this->kotak['admin'], $this->calon);
        $this->assertSame([$this->guru->id], $usulan->suara);

        foreach ([$this->admin, $this->calon] as $user) {
            try {
                Pucuk::putuskan($user, $usulan, true);
                $this->fail('seharusnya ditolak');
            } catch (PucukException) {
                $this->assertSame('menunggu', $usulan->fresh()->status);
            }
        }

        $this->actingAs($this->calon)->get('/admin/jabatan-pusat')->assertForbidden();
        $this->expectException(PucukException::class);
        Pucuk::usulkan($this->calon, $this->kotak['admin'], $this->calon);
    }

    public function test_satu_penolakan_menghentikan_dan_pengusul_bisa_membatalkan(): void
    {
        $usulan = Pucuk::usulkan($this->guru, $this->kotak['admin'], $this->calon);
        Pucuk::putuskan($this->ketua, $usulan, false, 'Belum siap');
        $this->assertSame(['ditolak', 'Belum siap', $this->admin->id], [$usulan->fresh()->status, $usulan->fresh()->alasan, $this->kotak['admin']->fresh()->user_id]);

        $dua = Pucuk::usulkan($this->guru, $this->kotak['admin'], $this->calon);
        Pucuk::batalkan($this->guru, $dua);
        $this->assertSame('dibatalkan', $dua->fresh()->status);
    }

    public function test_usulan_lewat_14_hari_tidak_bisa_disetujui(): void
    {
        $usulan = Pucuk::usulkan($this->guru, $this->kotak['admin'], $this->calon);
        $this->travel(15)->days();
        $this->assertSame('lewat', $usulan->fresh()->keadaan());
        $this->expectException(PucukException::class);
        Pucuk::putuskan($this->ketua, $usulan, true);
    }

    public function test_kalau_ketua_belum_siap_pemegang_sekarang_ikut_ditanya(): void
    {
        $this->ketua->forceFill(['harus_ganti_sandi' => true])->save();
        $this->assertEqualsCanonicalizing([$this->admin->id, $this->guru->id], Pucuk::penyetuju($this->kotak['guru_besar']->fresh())->pluck('id')->all());

        // Admin tidak bisa mengganti Guru Besar sendirian.
        $usulan = Pucuk::usulkan($this->admin->fresh(), $this->kotak['guru_besar']->fresh(), $this->calon);
        $this->assertSame('menunggu', $usulan->status);
        $this->assertTrue($this->guru->fresh()->is_guru_besar);
    }

    public function test_menautkan_akun_ke_nama_yang_sudah_tercantum_tidak_perlu_usulan(): void
    {
        $ketua = $this->kotak['ketua'];
        $ketua->lewatPersetujuan = true;
        $ketua->update(['user_id' => null, 'nama_pemegang' => 'akhmad  nur Afdan']);
        $ketua->lewatPersetujuan = false;
        $akun = $this->orang('Akhmad Nur Afdan', ['harus_ganti_sandi' => true]);
        $this->actingAs($this->admin->fresh());

        Livewire::test(SusunJabatan::class)->callAction('ubah', ['user_id' => $this->calon->id], ['id' => $ketua->id]);
        $this->assertNull($ketua->fresh()->user_id);
        UsulanJabatan::query()->update(['status' => 'dibatalkan']);

        Livewire::test(SusunJabatan::class)->callAction('ubah', ['user_id' => $akun->id], ['id' => $ketua->id])->assertHasNoActionErrors();
        $this->assertSame($akun->id, $ketua->fresh()->user_id);
    }

    public function test_calon_yang_tidak_boleh(): void
    {
        $belum = $this->orang('Belum', ['harus_ganti_sandi' => true]);

        foreach ([[$this->kotak['admin'], $belum], [$this->kotak['admin'], $this->ketua]] as [$kotak, $calon]) {
            try {
                Pucuk::usulkan($this->guru, $kotak, $calon);
                $this->fail('seharusnya ditolak');
            } catch (PucukException) {
                $this->assertSame(0, UsulanJabatan::count());
            }
        }
    }

    public function test_tidak_ada_jalan_lain_mengganti_pucuk(): void
    {
        $kotak = $this->kotak['guru_besar'];
        $this->actingAs($this->admin->fresh());

        // Lewat tabel jabatan: jadi usulan, bukan langsung.
        Livewire::test(EditJabatan::class, ['record' => $kotak->id])->fillForm(['user_id' => $this->calon->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame($this->guru->id, $kotak->fresh()->user_id);
        Livewire::test(EditJabatan::class, ['record' => $kotak->id])->fillForm(['user_id' => null])->call('save')->assertHasFormErrors(['hak']);

        // Lewat hak akses anggota: sakelarnya tidak ada, dan yang dipaksakan tidak tersimpan.
        Livewire::test(ListAnggota::class)->callAction(TestAction::make('ubahHakAkses')->table($this->guru->member), ['hak' => [], 'is_guru_besar' => false]);
        Livewire::test(ListAnggota::class)->callAction(TestAction::make('ubahHakAkses')->table($this->calon->member), ['hak' => [], 'is_guru_besar' => true, 'is_admin' => true]);
        $this->assertTrue($this->guru->fresh()->is_guru_besar);
        $this->assertFalse($this->calon->fresh()->is_guru_besar || $this->calon->fresh()->is_admin);

        // Lewat hapus dan nonaktif.
        $this->assertFalse($this->admin->fresh()->can('delete', $kotak));
        $this->assertFalse($this->guru->fresh()->can('ubahStatus', $this->ketua->member));

        foreach ([fn () => $kotak->fresh()->delete(), fn () => $kotak->fresh()->update(['user_id' => $this->calon->id])] as $coba) {
            try {
                $coba();
                $this->fail('seharusnya ditolak');
            } catch (PucukException) {
                $this->assertSame($this->guru->id, $kotak->fresh()->user_id);
            }
        }
    }

    public function test_guru_besar_tanpa_jabatan_bisa_dilepas_admin(): void
    {
        $sisa = $this->orang('Sisa', ['is_guru_besar' => true]);
        $this->actingAs($this->admin->fresh());
        Livewire::test(ListAnggota::class)->callAction(TestAction::make('ubahHakAkses')->table($sisa->member), ['hak' => [], 'is_guru_besar' => false]);
        $this->assertFalse($sisa->fresh()->is_guru_besar);
    }

    public function test_ganti_masa_jabatan_tidak_mengganti_pucuk(): void
    {
        $lama = PeriodeKepengurusan::factory()->create(['aktif' => false]);
        Jabatan::factory()->create(['periode_id' => $lama->id, 'nama_jabatan' => 'Admin', 'user_id' => $this->calon->id, 'pucuk' => 'admin', 'parent_id' => null]);

        $lama->update(['aktif' => true]);
        $this->assertSame([$this->guru->id, $this->ketua->id, $this->admin->id], collect(['guru_besar', 'ketua', 'admin'])->map(fn (string $p) => Pucuk::kotak()[$p]->user_id)->all());
        $this->assertTrue($this->admin->fresh()->is_admin && $this->guru->fresh()->is_guru_besar);
        $this->assertFalse($this->calon->fresh()->is_admin);
    }

    public function test_hak_nama_dan_tempatnya_pasti(): void
    {
        $semua = array_keys(Hak::RINCI);
        foreach ([$this->guru, $this->ketua, $this->admin] as $user) {
            $this->assertSame($semua, $user->fresh()->semuaHak());
            $this->assertTrue($user->fresh()->pucuk());
        }

        $kotak = $this->kotak['guru_besar'];
        $this->actingAs($this->ketua->fresh());
        Livewire::test(SusunJabatan::class)->callAction('ubah', ['nama_jabatan' => 'Diganti', 'hak' => ['kabar'], 'parent_id' => $this->kotak['admin']->id], ['id' => $kotak->id]);
        Livewire::test(SusunJabatan::class)->call('pindah', $kotak->id, $this->kotak['admin']->id);
        Livewire::test(EditJabatan::class, ['record' => $kotak->id])->fillForm(['nama_jabatan' => 'Diganti'])->call('save');
        $this->assertSame(['Guru Besar', null, null], [$kotak->fresh()->nama_jabatan, $kotak->fresh()->hak, $kotak->fresh()->parent_id]);
        $this->assertSame($semua, $this->guru->fresh()->semuaHak());
    }

    public function test_satu_suara_tidak_pernah_cukup(): void
    {
        // Ketua belum ada, dan Admin mereset sandi Guru Besar: tinggal Admin sendiri.
        $this->ketua->forceFill(['harus_ganti_sandi' => true])->save();
        $this->guru->pasangSandiSementara('Sementara-91');
        $admin = $this->admin->fresh();
        $usulan = Pucuk::usulkan($admin, $this->kotak['guru_besar']->fresh(), $this->calon);
        $this->assertSame(['menunggu', $this->guru->id], [$usulan->fresh()->status, $this->kotak['guru_besar']->fresh()->user_id]);

        // Sudah mengganti sandi pun suaranya masih beku tiga hari.
        $this->guru->forceFill(['harus_ganti_sandi' => false])->save();
        $this->assertStringContainsString('dibekukan', Pucuk::halangan($this->guru->fresh()));
        $this->travel(4)->days();
        $this->assertTrue(Pucuk::siap($this->guru->fresh()));
    }

    public function test_mengusulkan_dari_halaman_jabatan_pusat(): void
    {
        $this->actingAs($this->ketua->fresh())->get('/admin/jabatan-pusat')->assertOk()->assertSee('Aturan suara');
        Livewire::test(Persetujuan::class)->callAction('usulkan', ['user_id' => $this->calon->id], ['pucuk' => 'admin'])->assertHasNoActionErrors();
        $this->assertSame([$this->ketua->id], UsulanJabatan::sole()->suara);
        Pucuk::putuskan($this->guru->fresh(), UsulanJabatan::sole(), true);
        $this->assertTrue($this->kotak['admin']->fresh()->diangkat_pada->isToday());
    }

    public function test_ketua_setara_dalam_mengatur_hak_orang(): void
    {
        $ketua = $this->ketua->fresh();
        $this->assertTrue($ketua->can('ubahHakAkses', $this->calon));
        $this->assertFalse($ketua->can('ubahHakAkses', $this->guru->fresh()) || $ketua->can('ubahHakAkses', $ketua));
    }

    public function test_wakil_ketua_yang_dirangkap_tidak_punya_kotak_sendiri(): void
    {
        $sekben = Jabatan::factory()->create(['periode_id' => $this->periode->id, 'nama_jabatan' => 'Sekben Umum', 'user_id' => $this->admin->id, 'parent_id' => $this->kotak['ketua']->id, 'ranting_id' => null]);
        $this->assertSame('Wakil Ketua, Sekben Umum', $this->admin->fresh()->daftarHakAkses().', Sekben Umum');
        $this->get('/struktur')->assertSee('Sekben Umum')->assertDontSee('Wakil Ketua');
        $this->actingAs($this->guru->fresh());
        Livewire::test(SusunJabatan::class)->assertSee('Merangkap Wakil Ketua');
        $this->assertTrue($this->admin->fresh()->is_admin);

        // Begitu dipegang orang lain, kotaknya muncul dan Sekben tetap Sekben.
        Pucuk::putuskan($this->ketua->fresh(), Pucuk::usulkan($this->guru->fresh(), $this->kotak['admin']->fresh(), $this->calon), true);
        $this->get('/struktur')->assertSee('Wakil Ketua');
        $this->assertSame([$this->admin->id, false], [$sekben->fresh()->user_id, $this->admin->fresh()->is_admin]);
    }
}
