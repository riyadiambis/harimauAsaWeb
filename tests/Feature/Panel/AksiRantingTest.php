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

    private function ranting(string $nama = 'Melak Ulu', string $wilayah = 'Kutai Barat'): Ranting
    {
        return Ranting::factory()->create([
            'nama' => $nama,
            'wilayah_id' => Wilayah::factory()->create(['nama' => $wilayah]),
        ]);
    }

    // --- Siapa yang boleh ----------------------------------------------------

    /** B-21 mengikuti B-2: Admin dan Editor hanya membaca, kecuali memegang hak itu. */
    #[TestWith(['is_guru_besar', true])]
    #[TestWith(['is_sekben', true])]
    #[TestWith(['is_admin', false])]
    #[TestWith(['is_editor', false])]
    public function test_siapa_yang_mendapat_dropdown_ranting(string $bendera, bool $boleh): void
    {
        $pengurus = $this->penggunaDengan([$bendera]);
        Member::factory()->count(2)->aktif()->create();

        $html = $this->actingAs($pengurus)->get(AnggotaResource::getUrl('index'))->getContent();

        $this->assertSame($boleh ? Member::count() : 0, preg_match_all('/<td[^>]*sel-ranting_id/', $html));
    }

    // --- Mengisi dan memindahkan ---------------------------------------------

    public function test_pengurus_mengisi_ranting_yang_masih_kosong(): void
    {
        $this->actingAs($this->penggunaDengan(['is_sekben']));

        $anggota = Member::factory()->aktif()->create(['ranting_id' => null]);
        $ranting = $this->ranting();

        Livewire::test(ListAnggota::class)
            ->call('updateTableColumnState', 'ranting_id', (string) $anggota->getKey(), $ranting->id);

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
            ->call('updateTableColumnState', 'ranting_id', (string) $anggota->getKey(), $baru->id);

        $this->assertSame($baru->id, $anggota->fresh()->ranting_id);
    }

    public function test_ranting_bisa_dikosongkan_kembali(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        $anggota = Member::factory()->aktif()->create(['ranting_id' => $this->ranting()->id]);

        Livewire::test(ListAnggota::class)
            ->call('updateTableColumnState', 'ranting_id', (string) $anggota->getKey(), null);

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
            ->call('updateTableColumnState', 'ranting_id', (string) $anggota->getKey(), $baru->id);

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
            ->call('updateTableColumnState', 'ranting_id', (string) $anggota->getKey(), $ranting->id);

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
