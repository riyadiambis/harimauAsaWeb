<?php

namespace Tests\Feature\Keanggotaan;

use App\Filament\Pages\Absensi;
use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Filament\Resources\Jabatan\Pages\CreateJabatan;
use App\Filament\Resources\Jabatan\Pages\EditJabatan;
use App\Models\Jabatan;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\PeriodeKepengurusan;
use App\Models\Ranting;
use App\Models\User;
use App\Support\Hak;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** BR-49 dan BR-50. */
class HakJabatanTest extends TestCase
{
    use RefreshDatabase;

    private function orang(string $hak = '', array $member = []): User
    {
        $user = User::factory()->create();
        if ($hak !== '') {
            $user->{$hak} = true;
            $user->save();
        }
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif', ...$member]);

        return $user->fresh();
    }

    private function periode(bool $aktif = true): PeriodeKepengurusan
    {
        return PeriodeKepengurusan::factory()->create(['aktif' => $aktif]);
    }

    public function test_hak_menyala_untuk_pemegangnya_dan_pindah_saat_diganti(): void
    {
        [$a, $b] = [$this->orang(), $this->orang()];
        $j = Jabatan::factory()->create(['periode_id' => $this->periode()->id, 'user_id' => $a->id, 'hak' => ['absensi', 'kabar', 'galeri']]);
        $this->assertTrue($a->fresh()->is_editor && $a->fresh()->is_pelatih);

        $j->update(['user_id' => $b->id]);
        $this->assertFalse($a->fresh()->punyaHakAkses());
        $this->assertTrue($b->fresh()->is_editor);

        $j->update(['hak' => ['absensi']]);
        $this->assertFalse($b->fresh()->is_editor);
        $j->delete();
        $this->assertFalse($b->fresh()->punyaHakAkses());
        $this->assertNull($b->fresh()->hak_dari_jabatan);
    }

    public function test_hak_yang_diberikan_langsung_tidak_ikut_hilang(): void
    {
        $a = $this->orang('is_editor');
        $periode = $this->periode();
        $satu = Jabatan::factory()->create(['periode_id' => $periode->id, 'user_id' => $a->id, 'hak' => ['absensi', 'kabar', 'galeri']]);
        $dua = Jabatan::factory()->create(['periode_id' => $periode->id, 'user_id' => $a->id, 'hak' => ['absensi']]);

        $satu->delete();
        $this->assertTrue($a->fresh()->is_editor);
        $this->assertTrue($a->fresh()->is_pelatih, 'masih dari jabatan kedua');
        $dua->delete();
        $this->assertSame([true, false], [$a->fresh()->is_editor, $a->fresh()->is_pelatih]);
    }

    public function test_masa_jabatan_selesai_haknya_ikut_selesai(): void
    {
        $a = $this->orang();
        $lama = $this->periode();
        Jabatan::factory()->create(['periode_id' => $lama->id, 'user_id' => $a->id, 'hak' => Hak::PAKET['is_sekben']]);
        $baru = $this->periode(false);
        $this->assertTrue($a->fresh()->is_sekben);

        $baru->update(['aktif' => true]);
        $this->assertFalse($a->fresh()->is_sekben);
    }

    public function test_hak_yang_tidak_dikenal_tidak_pernah_menyala(): void
    {
        $a = $this->orang();
        Jabatan::factory()->create(['periode_id' => $this->periode()->id, 'user_id' => $a->id, 'hak' => ['is_admin', 'is_guru_besar', 'ngawur']]);
        $this->assertFalse($a->fresh()->punyaHakAkses());
    }

    public function test_guru_besar_mengatur_hak_jabatan_sekben_tidak(): void
    {
        $periode = $this->periode();
        [$a, $guru, $sekben] = [$this->orang(), $this->orang('is_guru_besar'), $this->orang('is_sekben')];
        $isi = ['periode_id' => $periode->id, 'nama_jabatan' => 'Humas', 'urutan' => 1, 'user_id' => $a->id, 'hak' => ['kabar', 'galeri']];

        // Sekben: kolomnya tidak ada, dan yang dipaksakan tidak tersimpan.
        $this->actingAs($sekben);
        Livewire::test(CreateJabatan::class)->assertFormFieldHidden('hak')->fillForm($isi)->call('create')->assertHasNoFormErrors();
        $this->assertNull(Jabatan::first()->hak);
        $this->assertFalse($a->fresh()->is_editor);

        $this->actingAs($guru);
        Livewire::test(EditJabatan::class, ['record' => Jabatan::first()->id])->fillForm(['hak' => ['kabar', 'galeri']])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($a->fresh()->is_editor);
        $this->assertFalse($sekben->can('update', Jabatan::first()));
        $this->assertFalse($sekben->can('delete', Jabatan::first()));

        // Bukan untuk dirinya sendiri.
        Livewire::test(EditJabatan::class, ['record' => Jabatan::first()->id])->fillForm(['user_id' => $guru->id, 'hak' => Hak::PAKET['is_sekben']])->call('save')->assertHasFormErrors(['hak']);
        $this->assertFalse($guru->fresh()->is_sekben);
    }

    public function test_guru_besar_mengangkat_editor_dan_tidak_bisa_menyelipkan_admin(): void
    {
        $target = $this->orang();
        $this->actingAs($this->orang('is_guru_besar'));

        Livewire::test(ListAnggota::class)->callAction(TestAction::make('ubahHakAkses')->table($target->member), ['hak' => ['kabar', 'galeri'], 'is_admin' => true, 'is_guru_besar' => true]);
        $target->refresh();
        $this->assertSame([true, false, false], [$target->is_editor, $target->is_admin, $target->is_guru_besar]);

        Livewire::test(ListAnggota::class)->assertActionHidden(TestAction::make('ubahHakAkses')->table($this->orang('is_admin')->member));
    }

    public function test_pelatih_hanya_mengisi_absensi_rantingnya(): void
    {
        [$r1, $r2] = [Ranting::factory()->create(['nama' => 'Aaa']), Ranting::factory()->create(['nama' => 'Bbb'])];
        $pelatih = $this->orang('is_pelatih', ['ranting_id' => $r2->id]);
        $lain = Latihan::create(['ranting_id' => $r1->id, 'tanggal' => today()]);
        $this->actingAs($pelatih)->get('/admin/absensi')->assertOk()->assertDontSee('Aaa');
        $this->get('/admin/tagihan')->assertForbidden();
        $this->get('/admin/pengaturan')->assertForbidden();

        Livewire::test(Absensi::class)->set('ranting', $r1->id)->assertSet('ranting', $r2->id);

        Livewire::test(Absensi::class)->call('hapus', $lain->id)->assertNotFound();
        $this->assertModelExists($lain);

        $tanpa = $this->orang('is_pelatih');
        $this->actingAs($tanpa)->get('/admin/absensi')->assertOk()->assertSee('Kamu belum terikat ranting mana pun');
    }
}
