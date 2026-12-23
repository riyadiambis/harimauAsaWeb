<?php

namespace Tests\Feature\Kas;

use App\Exceptions\HapusIndukException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Kumpulan;
use App\Models\Period;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Penjaga idempotensi C-2 dan C-6 ada di level database, bukan di kode.
 *
 * Semua tes di berkas ini memicu pelanggarannya lewat query mentah, bukan lewat
 * model — kalau lewat model, yang terbukti cuma pemeriksaan di PHP, dan
 * indexnya bisa saja tidak ada tanpa ketahuan.
 */
class SkemaKasTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $tambahan
     * @return array<string, mixed>
     */
    private function barisPeriode(int $bulan, int $tahun, array $tambahan = []): array
    {
        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'nominal_dasar' => 5000,
            'tanggal_buka' => "{$tahun}-".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'-01',
            'tanggal_tutup' => "{$tahun}-".str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'-05',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
            ...$tambahan,
        ];
    }

    /**
     * @param  array<string, mixed>  $tambahan
     * @return array<string, mixed>
     */
    private function barisTagihan(int $userId, ?int $periodId, array $tambahan = []): array
    {
        return [
            'user_id' => $userId,
            'tipe' => 'kas',
            'period_id' => $periodId,
            'nominal_tagihan' => 5000,
            'status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
            ...$tambahan,
        ];
    }

    // --- C-2: satu periode per bulan+tahun -----------------------------------

    public function test_database_menolak_periode_kembar_di_bulan_dan_tahun_yang_sama(): void
    {
        DB::table('periods')->insert($this->barisPeriode(9, 2026));

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/1062|Duplicate entry|UNIQUE/i');

        // Nominal dan tanggalnya sengaja beda: yang ditolak kombinasi
        // bulan+tahun-nya, bukan barisnya yang identik.
        DB::table('periods')->insert($this->barisPeriode(9, 2026, [
            'nominal_dasar' => 7000,
            'status' => 'aktif',
        ]));
    }

    public function test_bulan_sama_di_tahun_berbeda_tetap_boleh(): void
    {
        DB::table('periods')->insert($this->barisPeriode(9, 2026));
        DB::table('periods')->insert($this->barisPeriode(9, 2027));

        $this->assertSame(2, DB::table('periods')->count());
    }

    // --- C-6: satu tagihan per orang per periode -----------------------------

    public function test_database_menolak_tagihan_kembar_untuk_orang_dan_periode_yang_sama(): void
    {
        $user = User::factory()->create();
        $periode = Period::factory()->create();

        DB::table('invoices')->insert($this->barisTagihan($user->id, $periode->id));

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/1062|Duplicate entry|UNIQUE/i');

        DB::table('invoices')->insert($this->barisTagihan($user->id, $periode->id, [
            'status' => 'lunas',
        ]));
    }

    public function test_orang_yang_sama_boleh_punya_tagihan_di_periode_berbeda(): void
    {
        $user = User::factory()->create();

        DB::table('invoices')->insert($this->barisTagihan($user->id, Period::factory()->create()->id));
        DB::table('invoices')->insert($this->barisTagihan($user->id, Period::factory()->create()->id));

        $this->assertSame(2, DB::table('invoices')->count());
    }

    // --- unique (invoice_id, tipe, urutan_denda) -----------------------------

    public function test_database_menolak_denda_dengan_urutan_yang_sama_pada_satu_tagihan(): void
    {
        $invoice = Invoice::factory()->create();

        InvoiceItem::factory()->denda(1)->create(['invoice_id' => $invoice->id]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/1062|Duplicate entry|UNIQUE/i');

        InvoiceItem::factory()->denda(1)->create(['invoice_id' => $invoice->id]);
    }

    public function test_denda_dengan_urutan_berbeda_tetap_boleh(): void
    {
        $invoice = Invoice::factory()->create();

        InvoiceItem::factory()->denda(1)->create(['invoice_id' => $invoice->id]);
        InvoiceItem::factory()->denda(2)->create(['invoice_id' => $invoice->id]);
        InvoiceItem::factory()->denda(3)->create(['invoice_id' => $invoice->id]);

        $this->assertSame(3, $invoice->items()->where('tipe', 'denda')->count());
    }

    /**
     * Lubang ditutup: urutan_denda sekarang NOT NULL DEFAULT 0 (bukan nullable).
     *
     * MySQL menganggap dua NULL berbeda, jadi sebelumnya unique (invoice_id,
     * tipe, urutan_denda) tidak menahan apa pun untuk item iuran. Sekarang
     * item iuran memakai 0, dan unique index-nya bekerja — dua item iuran di
     * satu tagihan ditolak.
     */
    public function test_database_menolak_dua_item_iuran_di_satu_tagihan(): void
    {
        $invoice = Invoice::factory()->create();

        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/1062|Duplicate entry|UNIQUE/i');

        // Lewat DB mentah, bukan model, supaya yang terbukti penjaganya di
        // database — bukan di kode PHP.
        DB::table('invoice_items')->insert([
            'invoice_id' => $invoice->id,
            'tipe' => 'iuran',
            'deskripsi' => 'Iuran dobel',
            'nominal' => 5000,
            'urutan_denda' => 0,
            'dihapuskan' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // --- Aturan hapus induk --------------------------------------------------

    /**
     * Jaring terakhir di database. Lewat DB mentah, bukan model, supaya yang
     * terbukti foreign key-nya — pagar di model Period sudah menangkapnya lebih
     * dulu untuk jalur Eloquent (lihat tes berikutnya).
     */
    public function test_database_menolak_hapus_periode_yang_masih_punya_tagihan(): void
    {
        $periode = Period::factory()->create();
        Invoice::factory()->create(['period_id' => $periode->id]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/1451|foreign key|FOREIGN KEY/i');

        DB::table('periods')->where('id', $periode->id)->delete();
    }

    /**
     * Lewat Eloquent, pagar model yang menjawab lebih dulu — supaya pengurus
     * membaca kalimat, bukan SQLSTATE[23000].
     */
    public function test_model_menolak_hapus_periode_yang_masih_punya_tagihan(): void
    {
        $periode = Period::factory()->create();
        Invoice::factory()->create(['period_id' => $periode->id]);

        $this->expectException(HapusIndukException::class);
        $this->expectExceptionMessageMatches('/masih punya 1 tagihan/');

        try {
            $periode->delete();
        } finally {
            $this->assertModelExists($periode);
        }
    }

    public function test_periode_kosong_boleh_dihapus(): void
    {
        Period::factory()->create()->delete();

        $this->assertSame(0, Period::count());
    }

    public function test_akun_dihapus_permanen_membawa_tagihannya(): void
    {
        $user = User::factory()->create();
        Invoice::factory()->create(['user_id' => $user->id]);

        $user->forceDelete();

        $this->assertSame(0, Invoice::withTrashed()->count());
    }

    /** C-13: tagihan tidak pernah hilang permanen, itemnya ikut tinggal. */
    public function test_tagihan_disoftdelete_dan_itemnya_tetap_ada(): void
    {
        $invoice = Invoice::factory()->create();
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id]);

        $invoice->delete();

        $this->assertSame(0, Invoice::count());
        $this->assertSame(1, Invoice::withTrashed()->count());
        $this->assertSame(1, InvoiceItem::where('invoice_id', $invoice->id)->count());
    }

    // --- settings ------------------------------------------------------------

    public function test_kunci_pengaturan_bernama_setting_key_bukan_key(): void
    {
        $kolom = collect(DB::select('SHOW COLUMNS FROM settings'))->pluck('Field')->all();

        $this->assertContains('setting_key', $kolom);
        $this->assertNotContains('key', $kolom);
    }

    public function test_kunci_pengaturan_tidak_boleh_kembar(): void
    {
        DB::table('settings')->insert(['setting_key' => 'nominal_iuran', 'value' => '5000']);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/1062|Duplicate entry|PRIMARY/i');

        DB::table('settings')->insert(['setting_key' => 'nominal_iuran', 'value' => '7000']);
    }

    /** Fitur 08: satu orang, satu tagihan untuk tiap kumpulan. */
    public function test_tagihan_kumpulan_tidak_bisa_kembar(): void
    {
        $user = User::factory()->create();
        $kumpulan = Kumpulan::factory()->create();
        $baris = ['user_id' => $user->id, 'kumpulan_id' => $kumpulan->id];

        Invoice::factory()->kumpulan()->create($baris);

        $this->expectException(QueryException::class);
        Invoice::factory()->kumpulan()->create($baris);
    }
}
