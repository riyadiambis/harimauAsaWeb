<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\Anggota\AnggotaResource;
use App\Filament\Resources\Anggota\Pages\LihatAnggota;
use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use App\Models\Wilayah;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * B-21: siapa yang menentukan ranting anggota.
 *
 * Pengurus kapan saja; anggota hanya selama rantingnya masih kosong. Yang
 * terpasang di kode baru jalur pengurus — jalur anggota menunggu /profil-saya,
 * sama seperti B-13.
 */
class AksiRantingTest extends TestCase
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

    private function aksi(Member $record): TestAction
    {
        return TestAction::make('ubahRanting')->table($record);
    }

    private function ranting(string $nama = 'Melak Ulu', string $wilayah = 'Kutai Barat'): Ranting
    {
        return Ranting::factory()->create([
            'nama' => $nama,
            'wilayah_id' => Wilayah::factory()->create(['nama' => $wilayah]),
        ]);
    }

    // --- Siapa yang boleh ----------------------------------------------------

    #[TestWith(['is_guru_besar'])]
    #[TestWith(['is_sekben'])]
    public function test_guru_besar_dan_sekben_melihat_aksi_ranting(string $bendera): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]));
        $anggota = Member::factory()->aktif()->create();

        Livewire::test(ListAnggota::class)
            ->assertActionVisible($this->aksi($anggota));
    }

    /** B-21 mengikuti B-2: Admin tidak, kecuali ia juga memegang bendera itu. */
    #[TestWith(['is_admin'])]
    #[TestWith(['is_editor'])]
    public function test_admin_dan_editor_tidak_melihat_aksi_ranting(string $bendera): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]));
        $anggota = Member::factory()->aktif()->create();

        Livewire::test(ListAnggota::class)
            ->assertActionHidden($this->aksi($anggota));
    }

    /**
     * Diperiksa di HTML halaman, bukan lewat TestAction — TestAction menempelkan
     * record secara eksplisit dan bisa lolos walau tampilannya salah.
     */
    public function test_tombolnya_terender_untuk_guru_besar_di_tiap_baris(): void
    {
        $guruBesar = $this->penggunaDengan(['is_guru_besar']);
        Member::factory()->count(2)->aktif()->create();

        $html = $this->actingAs($guruBesar)
            ->get(AnggotaResource::getUrl('index'))
            ->getContent();

        $this->assertSame(Member::count(), preg_match_all('/fi-dropdown-list-item-label">\s*Ranting\s*</', $html));
    }

    public function test_tombolnya_tidak_terender_sama_sekali_untuk_admin(): void
    {
        $admin = $this->penggunaDengan(['is_admin']);
        Member::factory()->count(2)->aktif()->create();

        $html = $this->actingAs($admin)
            ->get(AnggotaResource::getUrl('index'))
            ->getContent();

        $this->assertStringNotContainsString('ubahRanting', $html);
    }

    // --- Mengisi dan memindahkan ---------------------------------------------

    public function test_pengurus_mengisi_ranting_yang_masih_kosong(): void
    {
        $this->actingAs($this->penggunaDengan(['is_sekben']));

        $anggota = Member::factory()->aktif()->create(['ranting_id' => null]);
        $ranting = $this->ranting();

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), ['ranting_id' => $ranting->id]);

        $this->assertSame($ranting->id, $anggota->fresh()->ranting_id);
    }

    /** Sudah terisi pun pengurus tetap boleh memindahkan (B-21). */
    public function test_pengurus_memindahkan_ranting_yang_sudah_terisi(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        $lama = $this->ranting();
        $baru = $this->ranting('Samarinda Ulu', 'Samarinda');
        $anggota = Member::factory()->aktif()->create(['ranting_id' => $lama->id]);

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), ['ranting_id' => $baru->id]);

        $this->assertSame($baru->id, $anggota->fresh()->ranting_id);
    }

    public function test_ranting_bisa_dikosongkan_kembali(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        $anggota = Member::factory()->aktif()->create(['ranting_id' => $this->ranting()->id]);

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), ['ranting_id' => null]);

        $this->assertNull($anggota->fresh()->ranting_id);
    }

    // --- Policy: cabang anggota sendiri --------------------------------------

    /**
     * Jalurnya belum ada di panel, tapi aturannya sudah hidup di policy supaya
     * halaman /profil-saya nanti tidak menulis ulang syaratnya.
     */
    public function test_anggota_boleh_mengisi_rantingnya_sendiri_selama_kosong(): void
    {
        $anggota = Member::factory()->aktif()->create(['ranting_id' => null]);

        $this->assertTrue($anggota->user->can('ubahRanting', $anggota));
    }

    public function test_anggota_tidak_bisa_memindahkan_rantingnya_sendiri(): void
    {
        $anggota = Member::factory()->aktif()->create(['ranting_id' => $this->ranting()->id]);

        $this->assertFalse($anggota->user->can('ubahRanting', $anggota));
    }

    public function test_anggota_tidak_bisa_mengisi_ranting_orang_lain(): void
    {
        $anggota = Member::factory()->aktif()->create();
        $orangLain = Member::factory()->aktif()->create(['ranting_id' => null]);

        $this->assertFalse($anggota->user->can('ubahRanting', $orangLain));
    }

    // --- B-10: audit ---------------------------------------------------------

    public function test_perpindahan_ranting_tertulis_di_audit(): void
    {
        $pengurus = $this->penggunaDengan(['is_guru_besar']);
        $this->actingAs($pengurus);

        $lama = $this->ranting();
        $baru = $this->ranting('Samarinda Ulu', 'Samarinda');
        $anggota = Member::factory()->aktif()->create(['ranting_id' => $lama->id]);

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), ['ranting_id' => $baru->id]);

        $baris = AuditLog::query()
            ->where('subject_type', Member::class)
            ->where('subject_id', $anggota->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($baris, 'perpindahan ranting tidak tercatat');
        $this->assertSame($pengurus->id, $baris->actor_id);
        $this->assertSame($lama->id, $baris->before['ranting_id']);
        $this->assertSame($baru->id, $baris->after['ranting_id']);
    }

    // --- Wilayah turunan, bukan kolom mandiri --------------------------------

    /**
     * B-21: wilayah tidak pernah diisi terpisah. Memilih ranting sudah cukup
     * membuatnya terisi di halaman rincian.
     */
    public function test_wilayah_ikut_terisi_begitu_rantingnya_dipilih(): void
    {
        $pengurus = $this->penggunaDengan(['is_guru_besar']);
        $this->actingAs($pengurus);

        $anggota = Member::factory()->aktif()->create(['ranting_id' => null]);
        $ranting = $this->ranting('Melak Ulu', 'Kutai Barat');

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), ['ranting_id' => $ranting->id]);

        $html = $this->get(AnggotaResource::getUrl('view', ['record' => $anggota]))
            ->getContent();

        $this->assertStringContainsString('Melak Ulu', $html);
        $this->assertStringContainsString('Kutai Barat', $html);
    }

    public function test_rincian_tanpa_ranting_menyebut_wilayah_mengikuti_ranting(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));
        $anggota = Member::factory()->aktif()->create(['ranting_id' => null]);

        Livewire::test(LihatAnggota::class, ['record' => $anggota->getRouteKey()])
            ->assertSee('Mengikuti ranting');
    }
}
