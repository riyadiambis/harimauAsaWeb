<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\Jabatan\Pages\SusunJabatan;
use App\Models\AuditLog;
use App\Models\Jabatan;
use App\Models\Member;
use App\Models\PeriodeKepengurusan;
use App\Models\User;
use App\Support\TataBagan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-51. */
class SusunJabatanTest extends TestCase
{
    use RefreshDatabase;

    private PeriodeKepengurusan $periode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->periode = PeriodeKepengurusan::factory()->create(['aktif' => true]);
    }

    private function orang(string $hak = ''): User
    {
        $user = User::factory()->create();
        if ($hak !== '') {
            $user->{$hak} = true;
            $user->save();
        }
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);

        return $user->fresh();
    }

    private function jabatan(string $nama, ?Jabatan $atasan = null, int $urutan = 1, array $isi = []): Jabatan
    {
        return Jabatan::factory()->create(['periode_id' => $this->periode->id, 'nama_jabatan' => $nama, 'parent_id' => $atasan?->id, 'urutan' => $urutan, 'user_id' => null, ...$isi]);
    }

    public function test_mengganti_orang_dan_menambah_bawahan_dari_bagan(): void
    {
        $guru = $this->orang('is_guru_besar');
        $orang = $this->orang();
        $atas = $this->jabatan('Ketua', isi: ['nama_pemegang' => 'Tanpa Akun']);
        $this->actingAs($guru);

        Livewire::test(SusunJabatan::class)->assertSee('Tanpa Akun')
            ->callAction('ubah', ['user_id' => $orang->id, 'hak' => ['kabar', 'galeri']], ['id' => $atas->id])->assertHasNoActionErrors()
            ->assertSee($orang->nama)
            ->callAction('tambah', ['nama_jabatan' => 'Humas'], ['atasan' => $atas->id])->assertHasNoActionErrors();

        $this->assertSame([$orang->id, null], [$atas->fresh()->user_id, $atas->fresh()->nama_pemegang]);
        $this->assertTrue($orang->fresh()->is_editor);
        $baru = Jabatan::firstWhere('nama_jabatan', 'Humas');
        $this->assertSame([$atas->id, $this->periode->id], [$baru->parent_id, $baru->periode_id]);
        $this->assertTrue(AuditLog::where('subject_type', $atas->getMorphClass())->where('subject_id', $atas->id)->exists());
    }

    public function test_memindah_menggeser_dan_menghapus(): void
    {
        $this->actingAs($this->orang('is_sekben'));
        $puncak = $this->jabatan('Puncak');
        [$a, $b] = [$this->jabatan('A', $puncak, 1), $this->jabatan('B', $puncak, 1)];
        $anak = $this->jabatan('Anak', $a);

        $hal = Livewire::test(SusunJabatan::class)->call('geser', $b->id, -1);
        $this->assertSame(['B', 'A'], $puncak->children()->orderBy('urutan')->pluck('nama_jabatan')->all());
        $hal->call('geser', $b->id, -1);
        $this->assertSame(['B', 'A'], $puncak->children()->orderBy('urutan')->pluck('nama_jabatan')->all());

        $hal->call('pindah', $anak->id, $b->id);
        $this->assertSame($b->id, $anak->fresh()->parent_id);

        // Atasan tidak bisa ditarik ke bawahannya sendiri.
        $hal->call('pindah', $puncak->id, $anak->id)->assertNotified('Tidak jadi disimpan');
        $this->assertNull($puncak->fresh()->parent_id);

        // Dihapus: bawahannya naik ke atasan di atasnya.
        $hal->mountAction('ubah', ['id' => $b->id])->callMountedAction();
        Livewire::test(SusunJabatan::class)->callAction([['name' => 'ubah', 'arguments' => ['id' => $b->id]], ['name' => 'hapus']]);
        $this->assertModelMissing($b);
        $this->assertSame($puncak->id, $anak->fresh()->parent_id);
    }

    public function test_sekben_tidak_bisa_menyentuh_jabatan_yang_membawa_hak(): void
    {
        $orang = $this->orang();
        $puncak = $this->jabatan('Puncak');
        $j = $this->jabatan('Humas', $puncak, isi: ['user_id' => $orang->id, 'hak' => ['kabar', 'galeri']]);
        $this->jabatan('Lain', $puncak, 2);
        $this->actingAs($sekben = $this->orang('is_sekben'));

        Livewire::test(SusunJabatan::class)->assertActionHidden('ubah', ['id' => $j->id])->call('geser', $j->id, 1)->assertForbidden();
        Livewire::test(SusunJabatan::class)->call('pindah', $j->id, Jabatan::firstWhere('nama_jabatan', 'Lain')->id)->assertForbidden();
        $this->assertSame([$orang->id, $puncak->id], [$j->fresh()->user_id, $j->fresh()->parent_id]);
        $this->assertFalse($sekben->fresh()->is_editor);
    }

    public function test_masa_lain_tidak_tersentuh_dan_editor_ditolak(): void
    {
        $lain = PeriodeKepengurusan::factory()->create(['aktif' => false]);
        $jauh = Jabatan::factory()->create(['periode_id' => $lain->id, 'nama_jabatan' => 'Arsip']);
        $sini = $this->jabatan('Sini');
        $this->actingAs($this->orang('is_guru_besar'));

        Livewire::test(SusunJabatan::class)->assertDontSee('Arsip')->call('pindah', $jauh->id, $sini->id)->set('periode', $lain->id)->assertSee('Arsip');
        $this->assertNull($jauh->fresh()->parent_id);

        $this->actingAs($this->orang('is_editor'))->get('/admin/jabatan')->assertForbidden();
    }

    public function test_letak_kotak_tersimpan_dan_terpakai_di_halaman_umum(): void
    {
        $atas = $this->jabatan('Ketua');
        $a = $this->jabatan('Cabang A', $atas, 1);
        $b = $this->jabatan('Cabang B', $atas, 2);
        $lain = Jabatan::factory()->create(['periode_id' => PeriodeKepengurusan::factory()->create(['aktif' => false])->id]);
        $this->actingAs($this->orang('is_guru_besar'));
        $riwayat = AuditLog::count();

        // Semua letak otomatis: atasan tepat di tengah kedua bawahannya.
        $letak = TataBagan::letak(Jabatan::pohon($this->periode->id));
        $this->assertSame([$letak[$a->id]['x'] + $letak[$b->id]['x'], 0], [$letak[$atas->id]['x'] * 2, $letak[$atas->id]['y']]);

        $halaman = Livewire::test(SusunJabatan::class)->call('simpanLetak', [
            $atas->id => ['x' => 0, 'y' => 0], $a->id => ['x' => 777, 'y' => 300], $b->id => ['x' => 10, 'y' => 300],
            $lain->id => ['x' => 5, 'y' => 5], 'ngawur' => ['x' => 1, 'y' => 1],
        ]);
        $this->assertSame([777, 300, 2, 1], [$a->fresh()->pos_x, $a->fresh()->pos_y, $a->fresh()->urutan, $b->fresh()->urutan]);
        $this->assertNull($lain->fresh()->pos_x);
        $this->assertSame($riwayat, AuditLog::count());
        $this->get('/struktur')->assertOk()->assertSee('left: 777px; top: 300px', false);

        // Panah di bentuk daftar menukar tempat keduanya, bukan menghapus letak.
        $halaman->call('geser', $b->id, 1);
        $this->assertSame([10, 777, 0], [$a->fresh()->pos_x, $b->fresh()->pos_x, $atas->fresh()->pos_x]);

        // Kotak baru tidak menimpa yang sudah ada.
        $this->jabatan('Cabang C', $atas, 3);
        $semua = collect(TataBagan::letak(Jabatan::pohon($this->periode->id)));
        $this->assertCount(4, $semua->unique(fn (array $k): string => $k['x'].','.$k['y']));

        $halaman->call('rapikan')->assertDispatched('bagan-berubah');
        $this->assertNull($a->fresh()->pos_x);
    }

    public function test_letak_tidak_bisa_diubah_orang_tanpa_hak(): void
    {
        $atas = $this->jabatan('Ketua');
        $this->actingAs($this->orang('is_guru_besar'));
        $halaman = Livewire::test(SusunJabatan::class);
        $this->actingAs($this->orang());
        $halaman->call('simpanLetak', [$atas->id => ['x' => 9, 'y' => 9]])->assertForbidden();
        $this->assertNull($atas->fresh()->pos_x);
    }

    public function test_pendamping_di_samping_atasan_bukan_sebaris_bawahan(): void
    {
        $atas = $this->jabatan('Ketua');
        $cabang = $this->jabatan('Cabang A', $atas, 1);
        $sekben = $this->jabatan('Sekben', $atas, 2);
        $this->actingAs($this->orang('is_guru_besar'));
        Livewire::test(SusunJabatan::class)->callAction('ubah', ['pendamping' => true], ['id' => $sekben->id])->assertHasNoActionErrors();

        $letak = TataBagan::letak(Jabatan::pohon($this->periode->id));
        $this->assertSame($letak[$atas->id]['y'], $letak[$sekben->id]['y']);
        $this->assertGreaterThan($letak[$atas->id]['x'], $letak[$sekben->id]['x']);
        $this->assertGreaterThan($letak[$sekben->id]['y'], $letak[$cabang->id]['y']);
        $this->get('/struktur')->assertOk()->assertSee('Sekben');
    }

    public function test_pendamping_dibagi_kiri_dan_kanan_tanpa_bertumpuk(): void
    {
        $atas = $this->jabatan('Ketua');
        foreach (['S', 'B', 'A'] as $n => $nama) {
            $this->jabatan($nama, $atas, $n + 1, ['pendamping' => true]);
        }
        $cabang = $this->jabatan('Cabang', $atas);
        $this->jabatan('Ranting', $cabang);

        $letak = TataBagan::letak(Jabatan::pohon($this->periode->id));
        $kiri = collect($letak)->where('y', 0)->where('x', '<', $letak[$atas->id]['x'])->count();
        $this->assertSame([1, 0], [$kiri, min(array_column($letak, 'x'))]);
        $this->assertSame($letak[$atas->id]['x'], $letak[$cabang->id]['x']);
        $this->assertCount(6, collect($letak)->unique(fn (array $k): string => $k['x'].','.$k['y']));
    }
}
