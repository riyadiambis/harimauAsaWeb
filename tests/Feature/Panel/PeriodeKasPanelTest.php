<?php

namespace Tests\Feature\Panel;

use App\Exceptions\PeriodeKasTerkunciException;
use App\Filament\Resources\PeriodKas\Pages\ListPeriodeKas;
use App\Filament\Resources\PeriodKas\PeriodKasResource;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\Period;
use App\Models\User;
use Database\Seeders\PengaturanSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Panel /admin/periode-kas: C-1 (buat manual), C-3, C-11 (nominal terkunci,
 * tutup periode), dan aturan hapus induk. Hak aksesnya C-12, diuji terpisah di
 * tests/Feature/Kas/HakAksesKasTest.php.
 */
class PeriodeKasPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
    }

    private function sekben(): User
    {
        $user = User::factory()->create();
        $user->is_sekben = true;
        $user->save();

        return $user->fresh();
    }

    /** Warga aktif yang layak kena tagihan kas (C-4, C-5). */
    private function wargaAktif(): User
    {
        $user = User::factory()->create();
        Member::factory()->aktif()->warga()->create([
            'user_id' => $user->id,
            'tanggal_naik_warga' => '2024-01-15',
        ]);

        return $user;
    }

    // --- Kolom yang diminta spek ---------------------------------------------

    /** Bulan tampil sebagai nama bulan Indonesia, bukan angka. */
    public function test_bulan_tampil_sebagai_nama_bulan_indonesia(): void
    {
        $this->actingAs($this->sekben());

        Period::factory()->bulan(9, 2026)->create();

        $this->get(PeriodKasResource::getUrl('index'))
            ->assertSuccessful()
            ->assertSee('September');
    }

    public function test_kolom_jumlah_tagihan_dan_jumlah_lunas(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->aktif()->create();
        Invoice::factory()->count(3)->create(['period_id' => $periode->id]);
        Invoice::factory()->create(['period_id' => $periode->id, 'status' => 'lunas']);

        Livewire::test(ListPeriodeKas::class)
            ->assertTableColumnStateSet('invoices_count', 4, $periode)
            ->assertTableColumnStateSet('invoices_lunas_count', 1, $periode);
    }

    // --- C-1: buat periode manual --------------------------------------------

    public function test_membuat_periode_manual(): void
    {
        $this->actingAs($this->sekben());

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('create'), data: [
                'bulan' => 3,
                'tahun' => 2026,
                'nominal_dasar' => 5000,
            ])
            ->assertHasNoActionErrors();

        $periode = Period::sole();

        $this->assertSame(3, $periode->bulan);
        $this->assertSame(2026, $periode->tahun);
        $this->assertSame(5000, $periode->nominal_dasar);
        // C-8: jendela bayar dihitung dari tanggal 1, bukan dari hari ini.
        $this->assertSame('2026-03-01', $periode->tanggal_buka->format('Y-m-d'));
        $this->assertSame('2026-03-05', $periode->tanggal_tutup->format('Y-m-d'));
        // C-11: periode manual lahir draft, tagihannya belum terbit.
        $this->assertSame('draft', $periode->status);
        $this->assertSame(0, $periode->invoices()->count());
    }

    /** C-2: satu periode per kombinasi bulan dan tahun. */
    public function test_periode_kembar_ditolak_formulir(): void
    {
        $this->actingAs($this->sekben());

        Period::factory()->bulan(3, 2026)->create();

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('create'), data: [
                'bulan' => 3,
                'tahun' => 2026,
                'nominal_dasar' => 5000,
            ])
            ->assertHasActionErrors(['bulan']);

        $this->assertSame(1, Period::count());
    }

    // --- C-11: nominal dasar hanya saat draft ---------------------------------

    public function test_nominal_dasar_bisa_diubah_saat_draft(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->bulan(4, 2026)->create(['nominal_dasar' => 5000]);

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('edit')->table($periode), data: ['nominal_dasar' => 7000])
            ->assertHasNoActionErrors();

        $this->assertSame(7000, $periode->fresh()->nominal_dasar);
    }

    /**
     * Tombolnya hilang untuk periode aktif dan ditutup. Itu baru setengahnya —
     * lihat tes berikutnya untuk pagar yang sebenarnya.
     */
    #[TestWith(['aktif'])]
    #[TestWith(['ditutup'])]
    public function test_tombol_nominal_dasar_hilang_setelah_periode_terbit(string $status): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->create(['status' => $status]);

        Livewire::test(ListPeriodeKas::class)
            ->assertActionHidden(TestAction::make('edit')->table($periode));
    }

    /**
     * "Tidak boleh bisa disunting sama sekali", bukan sekadar tombolnya
     * disembunyikan: jalur mana pun ditolak pagar di model.
     */
    #[TestWith(['aktif'])]
    #[TestWith(['ditutup'])]
    public function test_nominal_dasar_ditolak_model_setelah_periode_terbit(string $status): void
    {
        $periode = Period::factory()->create(['status' => $status, 'nominal_dasar' => 5000]);

        $this->expectException(PeriodeKasTerkunciException::class);

        try {
            $periode->update(['nominal_dasar' => 9000]);
        } finally {
            $this->assertSame(5000, $periode->fresh()->nominal_dasar);
        }
    }

    /** Menandai periode aktif tidak ikut terhalang pagar nominal. */
    public function test_periode_draft_masih_boleh_berpindah_status(): void
    {
        $periode = Period::factory()->create(['status' => 'draft']);

        $periode->update(['status' => 'aktif']);

        $this->assertSame('aktif', $periode->fresh()->status);
    }

    // --- C-11: tutup periode --------------------------------------------------

    public function test_menutup_periode(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->aktif()->create();

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('tutup')->table($periode))
            ->assertNotified('Periode ditutup');

        $this->assertSame('ditutup', $periode->fresh()->status);
    }

    public function test_periode_ditutup_tidak_menawarkan_penerbitan(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->create(['status' => 'ditutup']);

        Livewire::test(ListPeriodeKas::class)
            ->assertActionHidden(TestAction::make('terbitkan')->table($periode))
            ->assertActionHidden(TestAction::make('tutup')->table($periode));
    }

    // --- Terbitkan tagihan lewat panel ----------------------------------------

    /**
     * Tombolnya memanggil perintah yang sama dengan yang dijadwalkan tanggal 1,
     * dan angkanya datang dari perintah itu — bukan dihitung ulang di panel.
     */
    public function test_terbitkan_tagihan_dari_panel(): void
    {
        $this->actingAs($this->sekben());

        $this->wargaAktif();
        $this->wargaAktif();

        $periode = Period::factory()->bulan(5, 2026)->create();

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('terbitkan')->table($periode))
            ->assertNotified('Penerbitan selesai — Mei 2026');

        $this->assertSame(2, $periode->invoices()->count());
        // C-10: nominal tagihan datang dari itemnya.
        $this->assertSame(5000, $periode->invoices()->first()->nominal_tagihan);
        // C-11: periode ikut ditandai aktif oleh perintahnya.
        $this->assertSame('aktif', $periode->fresh()->status);
    }

    /** C-6: menekan tombolnya dua kali tidak melahirkan tagihan ganda. */
    public function test_terbitkan_dua_kali_tidak_menggandakan_tagihan(): void
    {
        $this->actingAs($this->sekben());

        $this->wargaAktif();
        $periode = Period::factory()->bulan(5, 2026)->create();

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('terbitkan')->table($periode));

        $this->assertSame(1, $periode->invoices()->count());

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('terbitkan')->table($periode))
            ->assertNotified();

        $this->assertSame(1, $periode->invoices()->count());
    }

    /** Periode bulan lalu ikut bisa ditambal, bukan hanya bulan berjalan (C-1). */
    public function test_terbitkan_untuk_periode_bulan_lain(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 10));

        $this->actingAs($this->sekben());
        $this->wargaAktif();

        $periodeLama = Period::factory()->bulan(7, 2026)->create();

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('terbitkan')->table($periodeLama));

        $this->assertSame(1, $periodeLama->invoices()->count());
        // Bulan berjalan tidak ikut terbit — yang ditekan periode Juli.
        $this->assertNull(Period::where('bulan', 9)->where('tahun', 2026)->first());

        Carbon::setTestNow();
    }

    // --- Aturan hapus induk ---------------------------------------------------

    public function test_periode_bertagihan_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->aktif()->create();
        Invoice::factory()->create(['period_id' => $periode->id]);

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('delete')->table($periode))
            ->assertNotified('Periode ini tidak bisa dihapus');

        $this->assertModelExists($periode);
    }

    /**
     * Tagihan yang di-soft-delete masih jadi baris di database, jadi foreign key
     * tetap menahan penghapusan periodenya.
     */
    public function test_periode_dengan_tagihan_terhapus_lunak_tetap_ditolak(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->aktif()->create();
        $invoice = Invoice::factory()->create(['period_id' => $periode->id]);
        $invoice->delete();

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('delete')->table($periode))
            ->assertNotified('Periode ini tidak bisa dihapus');

        $this->assertModelExists($periode);
    }

    /**
     * C-11: "aktif — periode tidak boleh dihapus". Berlaku juga saat periodenya
     * kebetulan belum punya tagihan, misalnya bulan tanpa satu pun Warga layak.
     */
    #[TestWith(['aktif'])]
    #[TestWith(['ditutup'])]
    public function test_periode_yang_sudah_terbit_tidak_bisa_dihapus_walau_kosong(string $status): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->create(['status' => $status]);

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('delete')->table($periode))
            ->assertNotified('Periode ini tidak bisa dihapus');

        $this->assertModelExists($periode);
    }

    /** C-11: hanya periode draft yang masih boleh dihapus. */
    public function test_periode_draft_kosong_boleh_dihapus(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->create(['status' => 'draft']);

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('delete')->table($periode));

        $this->assertModelMissing($periode);
    }

    // --- C-10 tetap berlaku lewat panel ---------------------------------------

    /** Nominal tagihan tidak berubah walau nominal dasar periodenya masih draft. */
    public function test_mengubah_nominal_dasar_tidak_menyentuh_tagihan_yang_sudah_ada(): void
    {
        $this->actingAs($this->sekben());

        $periode = Period::factory()->create(['nominal_dasar' => 5000]);
        $invoice = Invoice::factory()->create(['period_id' => $periode->id]);
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);

        Livewire::test(ListPeriodeKas::class)
            ->callAction(TestAction::make('edit')->table($periode), data: ['nominal_dasar' => 9000]);

        $this->assertSame(9000, $periode->fresh()->nominal_dasar);
        $this->assertSame(5000, $invoice->fresh()->nominal_tagihan);
    }
}
