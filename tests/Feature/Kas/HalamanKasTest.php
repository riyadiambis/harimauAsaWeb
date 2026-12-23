<?php

namespace Tests\Feature\Kas;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Period;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kas\Pembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fitur 05: halaman Kas dan Bayar milik Warga.
 */
class HalamanKasTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 10:00:00');
        Storage::fake('local');
        Setting::simpan(['nama_kantong' => 'Kas Perguruan', 'nomor_kantong' => '1234 5678 90', 'kontak_pengurus' => '081234567890']);

        $this->warga = User::factory()->create();
        Member::factory()->aktif()->warga()->create(['user_id' => $this->warga->id]);
    }

    private function tagihan(int $bulan = 12, ?User $user = null): Invoice
    {
        $periode = Period::where(['bulan' => $bulan, 'tahun' => 2026])->first()
            ?? Period::factory()->create([
                'bulan' => $bulan, 'tahun' => 2026,
                'tanggal_buka' => "2026-{$bulan}-01", 'tanggal_tutup' => "2026-{$bulan}-05",
            ]);
        $invoice = Invoice::factory()->create(['user_id' => ($user ?? $this->warga)->id, 'period_id' => $periode->id]);
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);

        return $invoice->fresh();
    }

    // --- Pintu --------------------------------------------------------------------

    public function test_harus_masuk_dulu(): void
    {
        $this->get('/kas')->assertRedirect(route('masuk'));
    }

    /** Tagihan orang lain tertutup, untuk Sekben sekali pun. */
    public function test_tidak_bisa_membuka_atau_mengubah_tagihan_orang_lain(): void
    {
        $tagihan = $this->tagihan();
        $sekben = User::factory()->create();
        $sekben->forceFill(['is_sekben' => true])->save();
        $this->actingAs($sekben);

        $this->get(route('kas.bayar', $tagihan))->assertForbidden();
        $this->post(route('kas.kode', $tagihan))->assertForbidden();
        $this->post(route('kas.bukti.kirim', $tagihan), ['bukti' => UploadedFile::fake()->image('a.png')])->assertForbidden();

        $this->assertNull($tagihan->fresh()->nominal_bayar);
        $this->assertSame(0, Payment::count());
    }

    public function test_riwayat_hanya_milik_sendiri(): void
    {
        $orangLain = User::factory()->create();
        $punyaOrang = $this->tagihan(11, $orangLain);
        $this->tagihan(12);

        $this->actingAs($this->warga)
            ->get(route('kas', ['tagihan' => $punyaOrang->id]))
            ->assertOk()
            ->assertSee('Rincian Desember 2026')
            ->assertDontSee('Rincian November 2026');
    }

    // --- Halaman kas ---------------------------------------------------------------

    public function test_menunggak_paling_lama_ditawarkan_dulu(): void
    {
        $lama = $this->tagihan(10);
        $this->tagihan(11);
        $this->tagihan(12);

        $this->actingAs($this->warga)->get('/kas')
            ->assertSee('Bayar Oktober 2026')
            ->assertSee(route('kas.bayar', $lama));
    }

    public function test_anggota_diberi_tahu_belum_perlu_membayar(): void
    {
        $anggota = User::factory()->create();
        Member::factory()->aktif()->create(['user_id' => $anggota->id]);

        $this->actingAs($anggota)->get('/kas')->assertOk()->assertSee('Kamu belum perlu membayar apa pun.');
    }

    // --- Alur bayar ------------------------------------------------------------------

    /** Membuka halaman saja tidak boleh mengunci nominal. */
    public function test_membuka_halaman_bayar_tidak_membuat_kode(): void
    {
        $tagihan = $this->tagihan();

        $this->actingAs($this->warga)->get(route('kas.bayar', $tagihan))->assertOk()->assertSee('Minta kode bayar');

        $this->assertNull($tagihan->fresh()->nominal_bayar);
    }

    public function test_alur_lengkap_dari_kode_sampai_lunas(): void
    {
        $tagihan = $this->tagihan();
        $this->actingAs($this->warga);

        $this->post(route('kas.kode', $tagihan))->assertRedirect(route('kas.bayar', $tagihan));
        $nominal = $tagihan->fresh()->nominal_bayar;
        $this->get(route('kas.bayar', $tagihan))
            ->assertSee('Transfer tepat sejumlah')
            ->assertSee('<span data-kode class="inline-block text-lampu">'.$tagihan->fresh()->kode_unik.'</span>', false)
            ->assertSee('1234 5678 90')
            ->assertSee('Berlaku sampai pukul 13.00');

        $this->post(route('kas.bukti.kirim', $tagihan), ['bukti' => UploadedFile::fake()->image('bukti.png')])
            ->assertRedirect(route('kas.bayar', $tagihan));
        $bayar = $tagihan->payments()->sole();
        $this->assertSame([$nominal, 'menunggu', $this->warga->id], [$bayar->nominal_diharapkan, $bayar->status, $bayar->diajukan_oleh]);
        Storage::disk('local')->assertExists($bayar->bukti_path);
        $this->get(route('kas.bayar', $tagihan))->assertSee('Bukti sudah terkirim');

        app(Pembayaran::class)->setujui($bayar, $nominal, User::factory()->create());
        $this->get(route('kas.bayar', $tagihan))->assertSee('Sudah lunas');
        $this->get('/kas')->assertSee('dibayar 3 Desember');
    }

    public function test_bukti_ditolak_memperlihatkan_alasan_dan_mengingat_nominalnya(): void
    {
        $tagihan = $this->tagihan();
        $pembayaran = app(Pembayaran::class);
        $nominal = $pembayaran->ambilKode($tagihan)->nominal_bayar;
        $bayar = $pembayaran->ajukanTransfer($tagihan, 'bukti-bayar/a.png', str_repeat('a', 64), $this->warga);
        $pembayaran->tolak($bayar, 'Nominalnya tidak terbaca', User::factory()->create());

        $this->actingAs($this->warga)->get(route('kas.bayar', $tagihan))
            ->assertSee('Bukti belum bisa diterima')
            ->assertSee('Nominalnya tidak terbaca')
            ->assertSee('https://wa.me/6281234567890');

        $this->post(route('kas.bukti.kirim', $tagihan), ['bukti' => UploadedFile::fake()->image('b.png')]);
        $this->assertSame($nominal, $tagihan->payments()->latest('id')->first()->nominal_diharapkan);
    }

    /** BR-26: uang yang telanjur ditransfer tetap bisa dilaporkan. */
    public function test_bukti_tetap_diterima_sesudah_kode_habis(): void
    {
        $tagihan = $this->tagihan();
        app(Pembayaran::class)->ambilKode($tagihan);
        Carbon::setTestNow('2026-12-03 15:00:00');
        $this->actingAs($this->warga);

        $this->get(route('kas.bayar', $tagihan))->assertSee('Sudah telanjur transfer?')->assertDontSee('Transfer tepat sejumlah');
        $this->post(route('kas.bukti.kirim', $tagihan), ['bukti' => UploadedFile::fake()->image('a.png')]);

        $this->assertSame('menunggu_verifikasi', $tagihan->fresh()->status);
    }

    public function test_berkas_yang_bukan_gambar_ditolak(): void
    {
        $tagihan = $this->tagihan();
        $this->actingAs($this->warga);

        foreach ([
            null,
            UploadedFile::fake()->createWithContent('bukti.png', '<?php echo 1;'),
            UploadedFile::fake()->image('besar.png')->size(5000),
        ] as $berkas) {
            $this->post(route('kas.bukti.kirim', $tagihan), ['bukti' => $berkas])->assertSessionHasErrors('bukti');
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /** Menekan kirim dua kali tidak meninggalkan gambar yatim di disk. */
    public function test_bukti_kedua_saat_masih_diperiksa_tidak_disimpan(): void
    {
        $tagihan = $this->tagihan();
        $this->actingAs($this->warga);

        $this->post(route('kas.bukti.kirim', $tagihan), ['bukti' => UploadedFile::fake()->image('a.png')]);
        $this->post(route('kas.bukti.kirim', $tagihan), ['bukti' => UploadedFile::fake()->image('b.png')])->assertSessionHas('galat');

        $this->assertSame(1, Payment::count());
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_tanpa_tujuan_transfer_kode_tidak_diberikan(): void
    {
        Setting::simpan(['nomor_kantong' => null]);
        $tagihan = $this->tagihan();
        $this->actingAs($this->warga);

        $this->get(route('kas.bayar', $tagihan))->assertSee('Jangan transfer dulu')->assertDontSee('Minta kode bayar');
        $this->post(route('kas.kode', $tagihan))->assertSessionHas('galat');

        $this->assertNull($tagihan->fresh()->nominal_bayar);
    }

    public function test_qris_hanya_untuk_yang_sudah_masuk(): void
    {
        $this->get(route('kas.qris'))->assertRedirect(route('masuk'));

        $this->actingAs($this->warga)->get(route('kas.qris'))->assertNotFound();

        Storage::disk('local')->put('qris/a.png', 'isi');
        Setting::simpan(['qris_path' => 'qris/a.png']);
        $this->get(route('kas.qris'))->assertOk();
    }
}
