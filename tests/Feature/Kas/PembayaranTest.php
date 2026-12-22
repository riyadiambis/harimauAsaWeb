<?php

namespace Tests\Feature\Kas;

use App\Exceptions\KasException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\User;
use App\Support\Kas\BukuKas;
use App\Support\Kas\Pembayaran;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $sekben;

    private Pembayaran $pembayaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sekben = User::factory()->create();
        $this->pembayaran = app(Pembayaran::class);
    }

    private function tagihan(int $nominal = 5000): Invoice
    {
        $invoice = Invoice::factory()->kumpulan()->create();
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => $nominal]);

        return $invoice->fresh();
    }

    private function ajukan(Invoice $tagihan, string $huruf = 'a'): Payment
    {
        return $this->pembayaran->ajukanTransfer($tagihan, "bukti-bayar/{$huruf}.png", str_repeat($huruf, 64), $tagihan->user);
    }

    // --- Kode bayar --------------------------------------------------------------

    public function test_kode_membekukan_nominal_selama_tiga_jam(): void
    {
        Carbon::setTestNow('2026-08-03 10:00:00');
        $tagihan = $this->pembayaran->ambilKode($this->tagihan());

        $this->assertSame(5000 + (int) $tagihan->kode_unik, $tagihan->nominal_bayar);
        $this->assertSame(5000, $tagihan->nominal_tagihan);
        $this->assertSame('2026-08-03 13:00:00', $tagihan->kode_expired_at->toDateTimeString());
    }

    public function test_meminta_lagi_selama_aktif_memberi_kode_yang_sama(): void
    {
        $tagihan = $this->tagihan();

        $this->assertSame(
            $this->pembayaran->ambilKode($tagihan)->nominal_bayar,
            $this->pembayaran->ambilKode($tagihan)->nominal_bayar,
        );
    }

    /** BR-6 dan BR-7: sampai 99 orang, tidak ada nominal kembar. */
    public function test_sembilan_puluh_sembilan_orang_mendapat_nominal_berbeda(): void
    {
        $nominal = collect(range(1, 99))->map(fn (): int => $this->pembayaran->ambilKode($this->tagihan())->nominal_bayar);

        $this->assertCount(99, $nominal->unique());

        $this->expectException(KasException::class);
        $this->expectExceptionMessage('Sedang banyak yang membayar');
        $this->pembayaran->ambilKode($this->tagihan());
    }

    public function test_kode_kedaluwarsa_dilepas_tapi_yang_punya_bukti_tidak(): void
    {
        Carbon::setTestNow('2026-08-03 10:00:00');
        $polos = $this->pembayaran->ambilKode($this->tagihan());
        $berbukti = $this->pembayaran->ambilKode($this->tagihan());
        $this->ajukan($berbukti);

        Carbon::setTestNow('2026-08-03 14:00:00');
        $this->artisan('kas:lepas-kode')->assertSuccessful();

        $this->assertNull($polos->fresh()->nominal_bayar);
        $this->assertSame($berbukti->nominal_bayar, $berbukti->fresh()->nominal_bayar);
    }

    // --- Keputusan ---------------------------------------------------------------

    public function test_disetujui_menjadi_lunas_dan_tercatat(): void
    {
        $tagihan = $this->pembayaran->ambilKode($this->tagihan());
        $bayar = $this->ajukan($tagihan);
        $this->assertSame('menunggu_verifikasi', $tagihan->fresh()->status);
        $this->assertSame($tagihan->nominal_bayar, $bayar->nominal_diharapkan);

        $this->actingAs($this->sekben);
        $this->pembayaran->setujui($bayar, $tagihan->nominal_bayar, $this->sekben);

        $tagihan->refresh();
        $this->assertSame('lunas', $tagihan->status);
        $this->assertNotNull($tagihan->paid_at);
        $this->assertNull($tagihan->nominal_bayar);
        $this->assertSame('disetujui', $bayar->status);

        $log = AuditLog::where('subject_type', Payment::class)->where('aksi', 'diubah')->firstOrFail();
        $this->assertSame($this->sekben->id, $log->actor_id);
        $this->assertSame('disetujui', $log->after['status']);
    }

    /** BR-26: uang kurang tidak pernah jadi lunas diam-diam. */
    public function test_uang_kurang_tidak_bisa_disetujui(): void
    {
        $tagihan = $this->tagihan();
        $bayar = $this->ajukan($tagihan);

        try {
            $this->pembayaran->setujui($bayar, 4999, $this->sekben);
            $this->fail('Seharusnya ditolak.');
        } catch (KasException $e) {
            $this->assertStringContainsString('kurang', $e->getMessage());
        }

        $this->assertSame('menunggu', $bayar->fresh()->status);
        $this->assertSame('menunggu_verifikasi', $tagihan->fresh()->status);
    }

    public function test_ditolak_bisa_kirim_ulang_dan_alasannya_tersimpan(): void
    {
        $tagihan = $this->tagihan();
        $bayar = $this->ajukan($tagihan);

        $this->pembayaran->tolak($bayar, 'Uangnya belum masuk', $this->sekben);

        $this->assertSame('pending', $tagihan->fresh()->status);
        $this->assertSame('Uangnya belum masuk', $bayar->catatan);
        $this->assertTrue(AuditLog::where('alasan', 'Uangnya belum masuk')->exists());

        $this->ajukan($tagihan, 'b');
        $this->assertSame(2, $tagihan->payments()->count());
    }

    public function test_tidak_bisa_diputuskan_dua_kali(): void
    {
        $bayar = $this->ajukan($this->tagihan());
        // Dua Sekben membuka baris yang sama; yang kedua memegang salinan basi.
        $salinan = Payment::find($bayar->id);
        $this->pembayaran->setujui($bayar, 5000, $this->sekben);

        $this->expectException(KasException::class);
        $this->pembayaran->tolak($salinan, 'Telat', $this->sekben);
    }

    public function test_tidak_bisa_mengirim_dua_bukti_sekaligus(): void
    {
        $tagihan = $this->tagihan();
        $this->ajukan($tagihan);

        $this->expectException(KasException::class);
        $this->ajukan($tagihan, 'b');
    }

    public function test_tagihan_lunas_tidak_menerima_pembayaran(): void
    {
        $tagihan = $this->tagihan();
        $this->pembayaran->catatLangsung($tagihan, 'tunai', 'Diterima', $this->sekben);

        $this->expectException(KasException::class);
        $this->pembayaran->catatLangsung($tagihan, 'tunai', 'Diterima lagi', $this->sekben);
    }

    public function test_gambar_kembar_diperingatkan(): void
    {
        $pertama = $this->tagihan();
        $this->ajukan($pertama, 'c');
        $kedua = $this->ajukan($this->tagihan(), 'c');

        $this->assertStringContainsString($pertama->user->nama, $kedua->fresh()->peringatan()[0]);
    }

    /** BR-8: akun yang tagihannya pernah dibayar tidak bisa dihapus permanen. */
    public function test_pembayaran_tidak_ikut_hilang_bersama_akunnya(): void
    {
        $tagihan = $this->tagihan();
        $this->ajukan($tagihan);

        $this->expectException(QueryException::class);
        DB::table('users')->where('id', $tagihan->user_id)->delete();
    }

    // --- Buku kas ----------------------------------------------------------------

    /** Skenario uji 26: sepuluh pembayaran berkode dan satu pengeluaran. */
    public function test_saldo_sama_persis_dengan_kantong(): void
    {
        $kantong = 0;

        foreach (range(1, 10) as $i) {
            $tagihan = $this->pembayaran->ambilKode($this->tagihan());
            $kantong += $tagihan->nominal_bayar;
            $this->pembayaran->setujui($this->ajukan($tagihan), $tagihan->nominal_bayar, $this->sekben);
        }

        MutasiKas::factory()->create(['kategori' => 'pengeluaran', 'nominal' => 20000, 'diketahui_oleh' => $this->sekben->id]);
        $kantong -= 20000;

        $buku = app(BukuKas::class);
        $this->assertSame($kantong, $buku->saldoSeharusnya());
        $this->assertSame(0, $buku->cocokkan($kantong));
        $this->assertSame(-500, $buku->cocokkan($kantong - 500));
        $this->assertSame(-500, $buku->pencocokanTerakhir()->after['selisih']);
    }

    /** BR-28 dan BR-29: tunai dan subsidi bukan uang di kantong. */
    public function test_tunai_dan_subsidi_tidak_menambah_saldo_kantong(): void
    {
        $this->pembayaran->catatLangsung($this->tagihan(), 'tunai', 'Saat latihan', $this->sekben);
        $subsidi = $this->pembayaran->catatLangsung($this->tagihan(), 'subsidi', 'Keputusan pengurus', $this->sekben);
        $buku = app(BukuKas::class);

        $this->assertSame(0, $subsidi->nominal_diterima);
        $this->assertSame(0, $buku->saldoSeharusnya());
        $this->assertSame(5000, $buku->tunaiDiTangan());

        MutasiKas::factory()->create(['kategori' => 'setoran_tunai', 'nominal' => 5000]);
        $this->assertSame(5000, $buku->saldoSeharusnya());
        $this->assertSame(0, $buku->tunaiDiTangan());
    }

    public function test_pengeluaran_tanpa_yang_mengetahui_ditolak(): void
    {
        $this->expectException(KasException::class);
        MutasiKas::factory()->create(['kategori' => 'pengeluaran']);
    }

    /** Arahnya mengikuti kategori, apa pun yang dikirim formulirnya. */
    public function test_arah_uang_mengikuti_kategori(): void
    {
        $this->assertSame('keluar', MutasiKas::factory()->create(['kategori' => 'biaya_bank', 'jenis' => 'masuk'])->jenis);
        $this->assertSame('keluar', MutasiKas::factory()->create(['kategori' => 'koreksi', 'jenis' => 'keluar'])->jenis);
    }

    public function test_saldo_awal_hanya_sekali(): void
    {
        MutasiKas::factory()->create(['kategori' => 'saldo_awal']);

        $this->expectException(KasException::class);
        MutasiKas::factory()->create(['kategori' => 'saldo_awal']);
    }

    // --- Berkas bukti --------------------------------------------------------------

    public function test_bukti_hanya_untuk_sekben_dan_pemiliknya(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('bukti-bayar/a.png', 'isi');
        $tagihan = $this->tagihan();
        $alamat = route('kas.bukti', $this->ajukan($tagihan));

        $this->get($alamat)->assertRedirect(route('masuk'));
        $this->actingAs(User::factory()->create())->get($alamat)->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->actingAs($tagihan->user)->get($alamat)->assertOk();

        $sekben = User::factory()->create();
        $sekben->forceFill(['is_sekben' => true])->save();
        $this->app['auth']->forgetGuards();
        $this->actingAs($sekben)->get($alamat)->assertOk();
    }
}
