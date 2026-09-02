<?php

namespace Tests\Feature\Kas;

use App\Exceptions\NominalTagihanException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Period;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * C-10: `nominal_tagihan` tidak pernah diisi langsung. Ia selalu hasil hitung
 * ulang dari item yang tidak dihapuskan.
 */
class NominalTagihanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tagihan_baru_bernilai_nol_sebelum_punya_item(): void
    {
        $invoice = Invoice::factory()->create();

        $this->assertSame(0, $invoice->nominal_tagihan);
    }

    public function test_nominal_mengikuti_jumlah_itemnya(): void
    {
        $invoice = Invoice::factory()->create();

        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);
        $this->assertSame(5000, $invoice->fresh()->nominal_tagihan);

        InvoiceItem::factory()->denda(1)->create(['invoice_id' => $invoice->id, 'nominal' => 1000]);
        $this->assertSame(6000, $invoice->fresh()->nominal_tagihan);
    }

    /** Fitur 04: pemutihan menandai item, bukan menghapus barisnya. */
    public function test_item_yang_dihapuskan_tidak_ikut_dihitung(): void
    {
        $invoice = Invoice::factory()->create();
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);
        $denda = InvoiceItem::factory()->denda(1)->create(['invoice_id' => $invoice->id, 'nominal' => 1000]);

        $denda->update(['dihapuskan' => true, 'alasan_penghapusan' => 'Sakit, disetujui Sekben']);

        $this->assertSame(5000, $invoice->fresh()->nominal_tagihan);
        // Barisnya tetap ada — jejaknya tidak boleh hilang.
        $this->assertSame(2, $invoice->items()->count());
    }

    public function test_menghapus_item_menurunkan_nominal(): void
    {
        $invoice = Invoice::factory()->create();
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);
        $kedua = InvoiceItem::factory()->denda(1)->create(['invoice_id' => $invoice->id, 'nominal' => 1000]);

        $kedua->delete();

        $this->assertSame(5000, $invoice->fresh()->nominal_tagihan);
    }

    public function test_mengubah_nominal_item_ikut_menyegarkan_tagihan(): void
    {
        $invoice = Invoice::factory()->create();
        $item = InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);

        $item->update(['nominal' => 7000]);

        $this->assertSame(7000, $invoice->fresh()->nominal_tagihan);
    }

    // --- Jalur pengisian langsung tertutup -----------------------------------

    public function test_mengisi_nominal_tagihan_langsung_ditolak(): void
    {
        $invoice = Invoice::factory()->create();

        $this->expectException(NominalTagihanException::class);

        $invoice->nominal_tagihan = 999000;
    }

    public function test_mengisi_nominal_tagihan_lewat_create_ditolak(): void
    {
        $this->expectException(NominalTagihanException::class);

        Invoice::create([
            'user_id' => User::factory()->create()->id,
            'period_id' => Period::factory()->create()->id,
            'nominal_tagihan' => 999000,
        ]);
    }

    public function test_mengisi_nominal_tagihan_lewat_update_ditolak(): void
    {
        $invoice = Invoice::factory()->create();

        $this->expectException(NominalTagihanException::class);

        $invoice->update(['nominal_tagihan' => 999000]);
    }

    /** Angkanya tidak boleh bergeser diam-diam sesudah percobaan yang gagal. */
    public function test_nominal_tetap_utuh_sesudah_percobaan_pengisian_gagal(): void
    {
        $invoice = Invoice::factory()->create();
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);

        try {
            $invoice->nominal_tagihan = 999000;
        } catch (NominalTagihanException) {
            // sengaja diabaikan
        }

        $this->assertSame(5000, $invoice->fresh()->nominal_tagihan);
    }

    // --- C-15: audit ---------------------------------------------------------

    public function test_penerbitan_tagihan_tercatat_di_audit(): void
    {
        $invoice = Invoice::factory()->create();

        $baris = AuditLog::query()
            ->where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->where('aksi', 'dibuat')
            ->first();

        $this->assertNotNull($baris, 'penerbitan tagihan tidak tercatat');
    }

    /** C-15: pelaku null bila perubahannya datang dari job, bukan dari orang. */
    public function test_pelaku_null_bila_tanpa_pengguna_masuk(): void
    {
        $invoice = Invoice::factory()->create();

        $baris = AuditLog::query()
            ->where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->id)
            ->latest('id')
            ->first();

        $this->assertNull($baris->actor_id);
    }

    public function test_pembuatan_periode_tercatat_di_audit(): void
    {
        $periode = Period::factory()->create();

        $baris = AuditLog::query()
            ->where('subject_type', Period::class)
            ->where('subject_id', $periode->id)
            ->first();

        $this->assertNotNull($baris);
        $this->assertSame('dibuat', $baris->aksi);
        $this->assertNull($baris->actor_id);
    }

    public function test_perubahan_status_periode_tercatat(): void
    {
        $periode = Period::factory()->create();

        $periode->update(['status' => 'aktif']);

        $baris = AuditLog::query()
            ->where('subject_type', Period::class)
            ->where('aksi', 'diubah')
            ->latest('id')
            ->first();

        $this->assertNotNull($baris);
        $this->assertSame('draft', $baris->before['status']);
        $this->assertSame('aktif', $baris->after['status']);
    }

    // --- PengaturanSeeder ----------------------------------------------------

    public function test_seeder_pengaturan_mengisi_tiga_baris(): void
    {
        $this->seed(PengaturanSeeder::class);

        $this->assertSame(5000, Setting::ambil('nominal_iuran'));
        $this->assertSame(1, Setting::ambil('tanggal_buka'));
        $this->assertSame(5, Setting::ambil('tanggal_tutup'));
    }

    public function test_seeder_pengaturan_memulihkan_nilai_yang_diubah(): void
    {
        $this->seed(PengaturanSeeder::class);
        Setting::find('nominal_iuran')->update(['value' => 99000]);

        $this->seed(PengaturanSeeder::class);

        $this->assertSame(5000, Setting::ambil('nominal_iuran'));
        $this->assertSame(3, Setting::count());
    }

    public function test_seeder_pengaturan_tidak_meninggalkan_audit(): void
    {
        $sebelum = AuditLog::count();

        $this->seed(PengaturanSeeder::class);
        $this->seed(PengaturanSeeder::class);

        $this->assertSame($sebelum, AuditLog::count());
    }
}
