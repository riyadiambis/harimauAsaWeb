<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\Tagihan\Pages\ListTagihan;
use App\Filament\Resources\Tagihan\TagihanResource;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\Period;
use App\Models\Ranting;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Panel /admin/tagihan.
 *
 * Hak bacanya Guru Besar dan Sekben — keputusan sadar pemilik produk, bukan
 * turunan C-12. Sengaja BERBEDA dari periode kas yang hanya Sekben, dan tes ini
 * menguji perbedaannya, bukan cuma masing-masingnya.
 */
class TagihanPanelTest extends TestCase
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

    /** Satu tagihan utuh: anggota, periode, dan itemnya. */
    private function tagihan(string $nama, ?Ranting $ranting = null, ?Period $periode = null): Invoice
    {
        $user = User::factory()->create(['nama' => $nama]);
        Member::factory()->aktif()->warga()->create([
            'user_id' => $user->id,
            'ranting_id' => $ranting?->id,
        ]);

        $invoice = Invoice::factory()->create([
            'user_id' => $user->id,
            'period_id' => ($periode ?? Period::factory()->bulan(9, 2026)->create())->id,
        ]);

        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);

        return $invoice->fresh();
    }

    // --- Siapa yang boleh membaca --------------------------------------------

    #[TestWith(['is_sekben', true])]
    #[TestWith(['is_guru_besar', true])]
    #[TestWith(['is_admin', false])]
    #[TestWith(['is_editor', false])]
    public function test_daftar_tagihan_hanya_untuk_guru_besar_dan_sekben(string $bendera, bool $boleh): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]));

        $this->assertSame($boleh, TagihanResource::canViewAny(), "menu / {$bendera}");
    }

    #[TestWith(['is_sekben', 200])]
    #[TestWith(['is_guru_besar', 200])]
    #[TestWith(['is_admin', 403])]
    #[TestWith(['is_editor', 403])]
    public function test_pintu_halaman_tagihan(string $bendera, int $status): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]));

        $this->get(TagihanResource::getUrl('index'))->assertStatus($status);
    }

    /**
     * Guru Besar boleh membaca tagihan tapi TIDAK boleh mengelola periode kas
     * (C-12). Dua halaman bertetangga di menu Kas dengan aturan berbeda — ini
     * yang paling mudah tersamakan tanpa sengaja.
     */
    public function test_guru_besar_membaca_tagihan_tapi_tidak_mengelola_periode(): void
    {
        $guruBesar = $this->penggunaDengan(['is_guru_besar']);

        $this->assertTrue($guruBesar->can('viewAny', Invoice::class));
        $this->assertFalse($guruBesar->can('viewAny', Period::class));
    }

    // --- Tidak ada jalur membuat, menyunting bebas, atau menghapus -----------

    #[TestWith(['is_sekben'])]
    #[TestWith(['is_guru_besar'])]
    public function test_tagihan_tidak_bisa_dibuat_disunting_atau_dihapus(string $bendera): void
    {
        $pengguna = $this->penggunaDengan([$bendera]);
        $this->actingAs($pengguna);

        $invoice = $this->tagihan('Fikri Ramadhan');

        $this->assertFalse(TagihanResource::canCreate());
        $this->assertFalse($pengguna->can('update', $invoice));
        $this->assertFalse($pengguna->can('delete', $invoice));

        $tabel = Livewire::test(ListTagihan::class)->instance()->getTable();

        // Aksi yang ada punya aturannya sendiri, diuji di PanelPengurusTest.
        $this->assertSame(
            ['catatPembayaran', 'bebaskanDenda'],
            array_map(fn ($aksi): string => $aksi->getName(), array_values($tabel->getRecordActions())),
            'aksi baris',
        );
        $this->assertSame([], $tabel->getToolbarActions(), 'aksi toolbar');
    }

    // --- Kolom yang diminta spek ---------------------------------------------

    public function test_kolom_daftar_tagihan(): void
    {
        $this->actingAs($this->penggunaDengan(['is_sekben']));

        $invoice = $this->tagihan('Fikri Ramadhan');

        Livewire::test(ListTagihan::class)
            ->assertTableColumnStateSet('user.nama', 'Fikri Ramadhan', $invoice)
            ->assertTableColumnStateSet('period_id', 'September 2026', $invoice)
            ->assertTableColumnStateSet('nominal_tagihan', 5000, $invoice)
            ->assertTableColumnStateSet('status', 'pending', $invoice);

        // Bulan tampil sebagai nama bulan Indonesia, nominal sebagai rupiah.
        //
        // Rp dan angkanya dipisah spasi tak-putus oleh format mata uang locale
        // id, jadi yang dicari angkanya saja — bukan "Rp 5.000" berspasi biasa
        // yang tidak pernah ada di HTML-nya.
        $this->get(TagihanResource::getUrl('index'))
            ->assertSuccessful()
            ->assertSee('September 2026')
            ->assertSee('5.000')
            ->assertSee('Belum dibayar');
    }

    // --- Penyaring ------------------------------------------------------------

    public function test_penyaring_periode(): void
    {
        $this->actingAs($this->penggunaDengan(['is_sekben']));

        $september = Period::factory()->bulan(9, 2026)->create();
        $agustus = Period::factory()->bulan(8, 2026)->create();

        $tagihanSeptember = $this->tagihan('Fikri Ramadhan', null, $september);
        $tagihanAgustus = $this->tagihan('Alif Nugroho', null, $agustus);

        Livewire::test(ListTagihan::class)
            ->filterTable('period_id', $september->id)
            ->assertCanSeeTableRecords([$tagihanSeptember])
            ->assertCanNotSeeTableRecords([$tagihanAgustus]);
    }

    public function test_penyaring_status(): void
    {
        $this->actingAs($this->penggunaDengan(['is_sekben']));

        $periode = Period::factory()->bulan(9, 2026)->create();
        $pending = $this->tagihan('Fikri Ramadhan', null, $periode);
        $lunas = $this->tagihan('Alif Nugroho', null, $periode);
        $lunas->update(['status' => 'lunas']);

        Livewire::test(ListTagihan::class)
            ->filterTable('status', 'lunas')
            ->assertCanSeeTableRecords([$lunas])
            ->assertCanNotSeeTableRecords([$pending]);
    }

    /** Ranting menempel di anggota, bukan di tagihan. */
    public function test_penyaring_ranting(): void
    {
        $this->actingAs($this->penggunaDengan(['is_sekben']));

        $wilayah = Wilayah::factory()->create();
        $melak = Ranting::factory()->create(['wilayah_id' => $wilayah->id, 'nama' => 'Melak Ulu']);
        $samarinda = Ranting::factory()->create(['wilayah_id' => $wilayah->id, 'nama' => 'Samarinda Ulu']);

        $periode = Period::factory()->bulan(9, 2026)->create();
        $diMelak = $this->tagihan('Fikri Ramadhan', $melak, $periode);
        $diSamarinda = $this->tagihan('Alif Nugroho', $samarinda, $periode);

        Livewire::test(ListTagihan::class)
            ->filterTable('ranting_id', $melak->id)
            ->assertCanSeeTableRecords([$diMelak])
            ->assertCanNotSeeTableRecords([$diSamarinda]);
    }
}
