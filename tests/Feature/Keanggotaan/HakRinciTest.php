<?php

namespace Tests\Feature\Keanggotaan;

use App\Exceptions\HakAdminException;
use App\Filament\Resources\Jabatan\Pages\SusunJabatan;
use App\Filament\Resources\Tulisan\TulisanResource;
use App\Models\Invoice;
use App\Models\Jabatan;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\PeriodeKepengurusan;
use App\Models\Post;
use App\Models\Ranting;
use App\Models\User;
use App\Models\Wilayah;
use App\Support\Hak;
use App\Support\HakJabatan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-52 sampai BR-54. */
class HakRinciTest extends TestCase
{
    use RefreshDatabase;

    private PeriodeKepengurusan $periode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->periode = PeriodeKepengurusan::factory()->create(['aktif' => true]);
    }

    /** @param  array<string, mixed>  $isi */
    private function orang(array $isi = [], array $member = []): User
    {
        $user = User::factory()->create($isi);
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif', ...$member]);

        return $user->fresh();
    }

    /** @param  array<string, mixed>  $isi */
    private function jabatan(string $nama, ?User $orang = null, ?Jabatan $atasan = null, array $isi = []): Jabatan
    {
        return Jabatan::factory()->create(['periode_id' => $this->periode->id, 'nama_jabatan' => $nama, 'user_id' => $orang?->id, 'parent_id' => $atasan?->id, 'ranting_id' => null, ...$isi]);
    }

    public function test_tiap_hak_hanya_membuka_bagiannya(): void
    {
        $bendahara = $this->orang(['hak' => ['tagihan', 'kas']]);
        $sekretaris = $this->orang(['hak' => ['anggota', 'absensi', 'kabar', 'galeri']]);
        $pengawas = $this->orang(['hak' => ['lihat_kas']]);
        $anggota = $this->orang()->member;

        $this->assertTrue($bendahara->can('viewAny', Payment::class) && $bendahara->can('create', MutasiKas::class));
        $this->assertFalse($bendahara->can('ubahStatus', $anggota) || $bendahara->can('ubahTingkatDanSabuk', $anggota) || $bendahara->can('viewAny', Post::class));
        $this->assertTrue($sekretaris->can('ubahStatus', $anggota) && $sekretaris->can('viewAny', Post::class));
        $this->assertFalse($sekretaris->can('viewAny', MutasiKas::class) || $sekretaris->can('ubahTingkatDanSabuk', $anggota) || $sekretaris->can('create', Jabatan::class));
        $this->assertTrue($pengawas->can('viewAny', MutasiKas::class) && $pengawas->can('viewAny', Invoice::class));
        $this->assertFalse($pengawas->can('create', MutasiKas::class) || $pengawas->can('viewAny', Payment::class));

        foreach ([[$bendahara, '/admin/verifikasi', TulisanResource::getUrl()], [$sekretaris, TulisanResource::getUrl(), '/admin/verifikasi'], [$pengawas, '/admin/buku-kas', '/admin/verifikasi']] as [$user, $boleh, $tidak]) {
            $this->actingAs($user)->get('/admin')->assertOk();
            $this->get('/admin/anggota')->assertOk();
            $this->get($boleh)->assertOk();
            $this->get($tidak)->assertForbidden();
        }
    }

    public function test_satu_orang_tiga_jabatan_lalu_bendahara_diserahkan(): void
    {
        [$aku, $baru] = [$this->orang(['is_admin' => true]), $this->orang()];
        $this->jabatan('Sekretaris Umum', $aku, isi: ['hak' => ['anggota', 'kabar']]);
        $bendahara = $this->jabatan('Bendahara Umum', $aku, isi: ['hak' => ['tagihan', 'kas']]);
        $this->jabatan('Admin', $aku, isi: ['hak' => [Hak::ADMIN]]);
        $this->assertSame(['anggota', 'kabar', 'tagihan', 'kas'], $aku->fresh()->semuaHak());
        $this->assertSame('Sekretaris Umum, Bendahara Umum, Admin', $aku->fresh()->daftarHakAkses());

        $this->actingAs($aku->fresh());
        Livewire::test(SusunJabatan::class)->callAction('ubah', ['user_id' => $baru->id, 'serah_terima' => true], ['id' => $bendahara->id])->assertHasNoActionErrors();

        // Selama serah terima keduanya bisa, sesudahnya hanya yang baru.
        $this->assertTrue($aku->fresh()->punya('kas') && $baru->fresh()->punya('kas'));
        $this->travel(7)->days();
        HakJabatan::sinkronkan();
        $this->assertTrue($aku->fresh()->punya('kas'));
        $this->travel(1)->days();
        HakJabatan::sinkronkan();
        $this->assertFalse($aku->fresh()->punya('kas'));
        $this->assertTrue($aku->fresh()->is_admin && $aku->fresh()->punya('anggota') && $baru->fresh()->punya('kas'));
    }

    public function test_tanpa_serah_terima_hak_langsung_pindah(): void
    {
        [$aku, $baru] = [$this->orang(['is_admin' => true]), $this->orang()];
        $j = $this->jabatan('Bendahara Umum', $aku, isi: ['hak' => ['kas']]);
        $this->actingAs($aku->fresh());
        Livewire::test(SusunJabatan::class)->callAction('ubah', ['user_id' => $baru->id], ['id' => $j->id])->assertHasNoActionErrors();
        $this->assertFalse($aku->fresh()->punya('kas'));
        $this->assertTrue($baru->fresh()->punya('kas'));
    }

    public function test_admin_diserahkan_hanya_ke_yang_sudah_bisa_masuk(): void
    {
        $aku = $this->orang(['is_admin' => true]);
        $belum = $this->orang(['harus_ganti_sandi' => true]);
        $siap = $this->orang();
        $j = $this->jabatan('Admin', $aku, isi: ['hak' => [Hak::ADMIN]]);
        $this->actingAs($aku->fresh());

        Livewire::test(SusunJabatan::class)->callAction('ubah', ['user_id' => $belum->id], ['id' => $j->id])->assertNotified('Tidak jadi disimpan');
        $this->assertSame([$aku->id, true, false], [$j->fresh()->user_id, $aku->fresh()->is_admin, $belum->fresh()->is_admin]);

        Livewire::test(SusunJabatan::class)->callAction('ubah', ['user_id' => $siap->id], ['id' => $j->id])->assertNotNotified('Tidak jadi disimpan');
        $this->assertSame([$siap->id, false, true], [$j->fresh()->user_id, $aku->fresh()->is_admin, $siap->fresh()->is_admin]);

        // Kotaknya dihapus: Admin terakhir tetap Admin.
        $j->fresh()->delete();
        $this->assertTrue($siap->fresh()->is_admin);
    }

    public function test_jabatan_admin_tidak_bisa_dikosongkan(): void
    {
        $j = $this->jabatan('Admin', $this->orang(['is_admin' => true]), isi: ['hak' => [Hak::ADMIN]]);
        $this->expectException(HakAdminException::class);
        $j->update(['user_id' => null]);
    }

    public function test_hanya_admin_yang_menitipkan_hak_admin(): void
    {
        [$guru, $orang] = [$this->orang(['is_guru_besar' => true]), $this->orang()];
        $j = $this->jabatan('Humas', $orang);
        $admin = $this->jabatan('Admin', $this->orang(['is_admin' => true]), isi: ['hak' => [Hak::ADMIN]]);
        $this->actingAs($guru);

        Livewire::test(SusunJabatan::class)->callAction('ubah', ['hak' => [Hak::ADMIN]], ['id' => $j->id])->assertHasActionErrors();
        $this->assertFalse($orang->fresh()->is_admin);
        $this->assertFalse($guru->can('update', $admin));
    }

    /** @return array{0: User, 1: Jabatan, 2: Jabatan, 3: Ranting, 4: Ranting} */
    private function ketuaCabang(): array
    {
        [$w1, $w2] = [Wilayah::factory()->create(), Wilayah::factory()->create()];
        [$r1, $r2] = [Ranting::factory()->create(['wilayah_id' => $w1->id]), Ranting::factory()->create(['wilayah_id' => $w2->id])];
        $ketua = $this->jabatan('Ketua');
        $orang = $this->orang();
        $cabang = $this->jabatan('Ketua Cabang', $orang, $ketua, ['wilayah_id' => $w1->id, 'hak' => ['anggota', 'absensi'], 'boleh_beri' => ['absensi']]);

        return [$orang->fresh(), $cabang, $ketua, $r1, $r2];
    }

    public function test_hak_berwilayah_hanya_untuk_anggota_wilayahnya(): void
    {
        [$orang, , , $r1, $r2] = $this->ketuaCabang();
        [$dalam, $luar, $kosong] = [$this->orang([], ['ranting_id' => $r1->id]), $this->orang([], ['ranting_id' => $r2->id]), $this->orang([], ['ranting_id' => null])];

        $this->assertTrue($orang->can('ubahStatus', $dalam->member) && $orang->can('resetSandi', $dalam));
        foreach ([$luar, $kosong] as $lain) {
            $this->assertFalse($orang->can('ubahStatus', $lain->member) || $orang->can('ubahData', $lain->member) || $orang->can('ubahRanting', $lain->member) || $orang->can('resetSandi', $lain));
        }
        $this->assertSame([$r1->id], $orang->rantingAbsensi());
        $this->actingAs($orang)->get('/admin/anggota')->assertOk();
    }

    public function test_ketua_cabang_mengangkat_pelatih_di_wilayahnya_saja(): void
    {
        [$orang, $cabang, $ketua, $r1, $r2] = $this->ketuaCabang();
        $pelatih = $this->orang();
        $this->actingAs($orang);
        $tambah = fn (array $isi, Jabatan $atasan) => Livewire::test(SusunJabatan::class)->callAction('tambah', ['nama_jabatan' => 'Pelatih', 'user_id' => $pelatih->id, 'hak' => ['absensi'], ...$isi], ['atasan' => $atasan->id]);

        $tambah(['ranting_id' => $r1->id], $cabang)->assertHasNoActionErrors();
        $this->assertTrue($pelatih->fresh()->punya('absensi'));
        $this->assertSame([$r1->id], $pelatih->fresh()->rantingAbsensi());
        Jabatan::firstWhere('nama_jabatan', 'Pelatih')->delete();

        $tambah(['ranting_id' => $r2->id], $cabang)->assertNotified('Tidak jadi disimpan');
        $tambah([], $cabang)->assertNotified('Tidak jadi disimpan');
        $tambah(['ranting_id' => $r1->id, 'hak' => ['kas']], $cabang)->assertHasActionErrors();
        $tambah(['ranting_id' => $r1->id, 'boleh_beri' => ['kas']], $cabang)->assertHasActionErrors();
        $tambah(['ranting_id' => $r1->id, 'user_id' => $orang->id], $cabang)->assertNotified('Tidak jadi disimpan');
        $tambah(['ranting_id' => $r1->id, 'hak' => []], $ketua)->assertNotified('Tidak jadi disimpan');
        $this->assertSame(0, Jabatan::where('nama_jabatan', 'Pelatih')->count());
        $this->assertFalse($pelatih->fresh()->punyaHakAkses());
    }

    public function test_ketua_cabang_tidak_menyentuh_kotak_di_luar_wewenangnya(): void
    {
        [$orang, $cabang, $ketua, $r1] = $this->ketuaCabang();
        $sejajar = $this->jabatan('Cabang lain', null, $ketua);
        $kuat = $this->jabatan('Bendahara cabang', null, $cabang, ['ranting_id' => $r1->id, 'hak' => ['kas']]);
        $bawah = $this->jabatan('Pelatih', null, $cabang, ['ranting_id' => $r1->id, 'hak' => ['absensi']]);
        $this->actingAs($orang);

        foreach ([$ketua, $cabang, $sejajar, $kuat] as $j) {
            $this->assertFalse($orang->can('update', $j), $j->nama_jabatan);
        }
        $this->assertTrue($orang->can('update', $bawah));
        Livewire::test(SusunJabatan::class)->call('pindah', $bawah->id, $sejajar->id)->assertNotified('Tidak jadi disimpan');
        Livewire::test(SusunJabatan::class)->call('simpanLetak', [])->assertForbidden();
        $this->assertSame($cabang->id, $bawah->fresh()->parent_id);
    }

    public function test_pengatur_bagan_tidak_bisa_memindah_kotak_yang_membawahi_hak(): void
    {
        $penata = $this->orang(['hak' => ['struktur']]);
        $a = $this->jabatan('A');
        $b = $this->jabatan('B', null, $a);
        $this->jabatan('Kas', null, $b, ['hak' => ['kas']]);
        $c = $this->jabatan('C');
        $this->actingAs($penata);

        Livewire::test(SusunJabatan::class)->call('pindah', $b->id, $c->id)->assertNotified('Tidak jadi disimpan');
        Livewire::test(SusunJabatan::class)->call('pindah', $c->id, $a->id)->assertNotNotified('Tidak jadi disimpan');
        $this->assertSame([$a->id, $a->id], [$b->fresh()->parent_id, $c->fresh()->parent_id]);
    }
}
