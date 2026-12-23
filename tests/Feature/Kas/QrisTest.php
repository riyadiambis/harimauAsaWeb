<?php

namespace Tests\Feature\Kas;

use App\Exceptions\KasException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Period;
use App\Models\Qris;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kas\BukuKas;
use App\Support\Kas\Laporan;
use App\Support\Kas\Pembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * BR-32 sampai BR-35: QRIS lewat Midtrans. Midtrans-nya dipalsukan.
 */
class QrisTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    private User $sekben;

    private Invoice $tagihan;

    /** @var array<string, mixed> yang ditumpuk di atas jawaban status Midtrans */
    private array $jawaban = ['transaction_status' => 'pending', 'status_code' => '201'];

    private bool $putus = false;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-20 10:00:00');
        config(['services.midtrans' => ['aktif' => true, 'produksi' => true, 'server_key' => 'kunci-palsu']]);

        $this->warga = $this->orang();
        $this->sekben = $this->orang(['is_sekben' => true]);
        $this->tagihan = $this->tagih($this->warga);

        Http::preventStrayRequests();
        Http::fake(function ($permintaan) {
            if ($this->putus) {
                return Http::failedConnection();
            }

            if (str_ends_with($permintaan->url(), '/v2/charge')) {
                return Http::response([
                    'status_code' => '201',
                    'transaction_status' => 'pending',
                    'qr_string' => '00020101021226620014COM.GO-JEK.WWW',
                    'actions' => [['name' => 'generate-qr-code', 'url' => 'https://contoh.test/qr']],
                ]);
            }

            $orderId = basename(dirname(parse_url($permintaan->url(), PHP_URL_PATH)));

            return Http::response([
                'order_id' => $orderId,
                'gross_amount' => Qris::firstWhere('order_id', $orderId)?->nominal.'.00',
                'currency' => 'IDR',
                'fraud_status' => 'accept',
                ...$this->jawaban,
            ]);
        });
    }

    /** @param array<string, bool> $hak */
    private function orang(array $hak = [], ?string $username = null): User
    {
        $user = User::factory()->create($username ? ['username' => $username] : []);
        $user->forceFill($hak)->save();
        Member::factory()->warga()->create(['user_id' => $user->id, 'status' => 'aktif']);

        return $user->fresh();
    }

    private function tagih(User $user, int $nominal = 5000): Invoice
    {
        $tagihan = Invoice::factory()->create(['user_id' => $user->id]);
        InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => $nominal]);

        return $tagihan->fresh();
    }

    private function mintaQris(): Qris
    {
        $this->actingAs($this->warga)->post(route('kas.qris.buat', $this->tagihan))
            ->assertRedirect(route('kas.bayar', $this->tagihan))->assertSessionMissing('galat');

        return Qris::latest('id')->firstOrFail();
    }

    private function sudahDibayar(): void
    {
        $this->jawaban = ['transaction_status' => 'settlement', 'status_code' => '200'];
        $this->travel(6)->seconds();
    }

    private function kabari(Qris $qris): void
    {
        $this->postJson(route('midtrans.kabar'), ['order_id' => $qris->order_id, 'transaction_status' => 'settlement', 'gross_amount' => '1.00'])->assertOk();
    }

    public function test_dari_menekan_tombol_sampai_lunas_tanpa_sekben(): void
    {
        $qris = $this->mintaQris();

        Http::assertSent(fn ($p) => $p->url() === 'https://api.midtrans.com/v2/charge'
            && $p['transaction_details'] === ['order_id' => $qris->order_id, 'gross_amount' => 5000]
            && $p['custom_expiry'] === ['expiry_duration' => 15, 'unit' => 'minute']
            && $p->hasHeader('Authorization', 'Basic '.base64_encode('kunci-palsu:')));

        $this->get(route('kas.bayar', $this->tagihan))->assertOk()->assertSee('Rp5.000')->assertSee(route('kas.qris.gambar', $qris))->assertDontSee('Mode uji');
        $gambar = $this->get(route('kas.qris.gambar', $qris))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertNotFalse(getimagesizefromstring($gambar->getContent()));
        $this->getJson(route('kas.qris.status', $qris))->assertExactJson(['status' => 'menunggu']);

        $this->sudahDibayar();
        $this->getJson(route('kas.qris.status', $qris))->assertExactJson(['status' => 'dibayar']);

        $this->assertSame('lunas', $this->tagihan->fresh()->status);
        $bayar = $qris->fresh()->payment;
        $this->assertSame(['qris', 'disetujui', 5000, null], [$bayar->metode, $bayar->status, $bayar->nominal_diterima, $bayar->diperiksa_oleh]);
        $this->get(route('kas.bayar', $this->tagihan))->assertSee('Sudah lunas');
        $this->get(route('kas'))->assertOk();
    }

    public function test_jadwal_melunaskan_walau_halamannya_ditutup(): void
    {
        $this->mintaQris();
        $this->sudahDibayar();
        $this->travel(30)->minutes();

        $this->artisan('kas:periksa-qris')->assertSuccessful();

        $this->assertSame('lunas', $this->tagihan->fresh()->status);
    }

    public function test_kabar_palsu_tidak_melunaskan(): void
    {
        $qris = $this->mintaQris();

        $this->kabari($qris);
        $this->assertSame('pending', $this->tagihan->fresh()->status);

        $this->sudahDibayar();
        $this->kabari($qris);
        $this->assertSame('lunas', $this->tagihan->fresh()->status);

        foreach ([[], ['order_id' => 'HA-999-ngawur'], ['order_id' => ['x']]] as $isi) {
            $this->postJson(route('midtrans.kabar'), $isi)->assertOk();
        }
    }

    public function test_kabar_berulang_hanya_mencatat_sekali(): void
    {
        $qris = $this->mintaQris();
        $this->sudahDibayar();

        foreach (range(1, 3) as $_) {
            $this->kabari($qris);
            $this->artisan('kas:periksa-qris');
            $this->travel(6)->seconds();
        }

        $this->assertSame(1, Payment::count());
    }

    /** @param array<string, mixed> $ubah */
    #[DataProvider('jawabanJanggal')]
    public function test_jawaban_yang_tidak_cocok_tidak_melunaskan(array $ubah): void
    {
        $qris = $this->mintaQris();
        $this->sudahDibayar();
        $this->jawaban = [...$this->jawaban, ...$ubah];

        $this->kabari($qris);

        $this->assertSame('pending', $this->tagihan->fresh()->status);
        $this->assertSame(0, Payment::count());
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    public static function jawabanJanggal(): array
    {
        return [
            'nominal kurang' => [['gross_amount' => '1.00']],
            'dicurigai penipuan' => [['fraud_status' => 'deny']],
            'transaksi orang lain' => [['order_id' => 'HA-1-lain']],
            'kode bukan 200' => [['status_code' => '202']],
            'mata uang lain' => [['currency' => 'USD']],
            'masih menunggu' => [['transaction_status' => 'pending']],
        ];
    }

    public function test_menekan_dua_kali_memakai_qr_yang_sama(): void
    {
        $this->mintaQris();
        $this->mintaQris();

        $this->assertSame(1, Qris::count());

        // Tagihannya berubah: QR lama nominalnya sudah keliru.
        InvoiceItem::factory()->create(['invoice_id' => $this->tagihan->id, 'nominal' => 1000, 'tipe' => 'denda', 'urutan_denda' => 1]);
        $this->assertSame(6000, $this->mintaQris()->nominal);
    }

    public function test_qr_yang_hangus_bisa_diganti(): void
    {
        $qris = $this->mintaQris();
        $this->jawaban = ['transaction_status' => 'expire', 'status_code' => '202'];
        $this->travel(16)->minutes();

        $this->artisan('kas:periksa-qris');

        $this->assertSame('hangus', $qris->fresh()->status);
        $this->get(route('kas.qris.gambar', $qris))->assertNotFound();
        $this->get(route('kas.bayar', $this->tagihan))->assertSee('Bayar dengan QRIS');
        $this->assertNotSame($qris->id, $this->mintaQris()->id);
    }

    public function test_midtrans_putus_tidak_merusak_apa_pun(): void
    {
        $this->putus = true;
        $this->actingAs($this->warga)->post(route('kas.qris.buat', $this->tagihan))->assertSessionHas('galat');
        $this->assertSame(0, Qris::count());

        $this->putus = false;
        $qris = $this->mintaQris();
        $this->putus = true;
        $this->travel(6)->seconds();
        $this->getJson(route('kas.qris.status', $qris))->assertOk()->assertExactJson(['status' => 'menunggu']);
    }

    public function test_orang_lain_tidak_bisa_menyentuhnya(): void
    {
        $qris = $this->mintaQris();
        $this->actingAs($this->sekben);

        $this->post(route('kas.qris.buat', $this->tagihan))->assertForbidden();
        $this->get(route('kas.qris.gambar', $qris))->assertForbidden();
        $this->getJson(route('kas.qris.status', $qris))->assertForbidden();
    }

    public function test_mati_selama_belum_dinyalakan(): void
    {
        foreach ([['aktif' => false, 'produksi' => true, 'server_key' => 'x'], ['aktif' => true, 'produksi' => true, 'server_key' => '']] as $setelan) {
            config(['services.midtrans' => $setelan]);
            $this->actingAs($this->warga)->get(route('kas.bayar', $this->tagihan))->assertOk()->assertDontSee('Bayar dengan QRIS');
            $this->post(route('kas.qris.buat', $this->tagihan))->assertNotFound();
        }

        Http::assertNothingSent();
    }

    public function test_mode_uji_hanya_untuk_akun_uji(): void
    {
        config(['services.midtrans.produksi' => false]);
        $this->actingAs($this->warga)->post(route('kas.qris.buat', $this->tagihan))->assertNotFound();

        $this->warga = $this->orang(username: 'wargacoba1');
        $this->tagihan = $this->tagih($this->warga);
        $qris = $this->mintaQris();

        $this->assertTrue($qris->uji);
        Http::assertSent(fn ($p) => str_starts_with($p->url(), 'https://api.sandbox.midtrans.com/'));
        $this->get(route('kas.bayar', $this->tagihan))->assertSee('Mode uji')->assertSee('https://contoh.test/qr');

        // Sesudah pindah ke mode sungguhan, QR uji tidak boleh melunaskan apa pun.
        config(['services.midtrans.produksi' => true]);
        $this->sudahDibayar();
        $this->kabari($qris);
        $this->assertSame('pending', $this->tagihan->fresh()->status);
    }

    public function test_uang_yang_masuk_dua_kali_diantre_untuk_sekben(): void
    {
        $qris = $this->mintaQris();
        app(Pembayaran::class)->catatLangsung($this->tagihan, 'tunai', 'Dibayar saat latihan', $this->sekben);
        $this->sudahDibayar();
        $this->kabari($qris);

        $lebih = $qris->fresh()->payment;
        $this->assertSame('menunggu', $lebih->status);
        $this->assertSame('lunas', $this->tagihan->fresh()->status);
        $this->assertSame(0, app(BukuKas::class)->qrisBelumCair());

        // Uangnya dikembalikan: tagihannya tetap lunas dari pembayaran tunai.
        app(Pembayaran::class)->tolak($lebih, 'Sudah dikembalikan', $this->sekben);
        $this->assertSame('lunas', $this->tagihan->fresh()->status);
    }

    public function test_kelebihan_yang_dibiarkan_dihitung_penuh(): void
    {
        $qris = $this->mintaQris();
        $this->tagihan->update(['status' => 'dibatalkan']);
        $this->sudahDibayar();
        $this->kabari($qris);

        app(Pembayaran::class)->setujui($qris->fresh()->payment, 0, $this->sekben);

        $this->assertSame(5000, app(BukuKas::class)->qrisBelumCair());
        $this->assertSame('dibatalkan', $this->tagihan->fresh()->status);
    }

    public function test_qris_melunaskan_walau_buktinya_sedang_diperiksa(): void
    {
        $qris = $this->mintaQris();
        $bukti = app(Pembayaran::class)->ajukanTransfer($this->tagihan, 'a.jpg', str_repeat('a', 64), $this->warga);
        $this->sudahDibayar();
        $this->kabari($qris);
        $this->assertSame('lunas', $this->tagihan->fresh()->status);

        app(Pembayaran::class)->tolak($bukti, 'Tidak ada uangnya', $this->sekben);
        $this->assertSame('lunas', $this->tagihan->fresh()->status);

        app(Pembayaran::class)->batalkan($qris->fresh()->payment, 'Dikembalikan', $this->sekben);
        $this->assertSame('pending', $this->tagihan->fresh()->status);
    }

    public function test_pencairan_dan_laporan_tetap_cocok(): void
    {
        $qris = $this->mintaQris();
        $this->sudahDibayar();
        $this->kabari($qris);
        $buku = app(BukuKas::class);

        // Belum cair: kantong belum bertambah, tapi dananya sudah dilaporkan.
        $this->assertSame([0, 5000], [$buku->saldoSeharusnya(), $buku->qrisBelumCair()]);

        $buku->catatPencairan(4965, 35, '2026-11-20', $this->sekben);

        $this->assertSame([4965, 0], [$buku->saldoSeharusnya(), $buku->qrisBelumCair()]);
        $arus = (new Laporan(2026, 4))->arus();
        $this->assertSame(['Iuran dan kumpulan lewat QRIS' => 5000], $arus['masuk']);
        $this->assertSame(['Potongan QRIS Midtrans' => 35], $arus['keluar']);
        $this->assertSame(4965, $arus['akhir']);
        $this->assertSame(4965, (new Laporan(2027, 1))->arus()['awal']);

        $this->expectException(KasException::class);
        $buku->catatPencairan(1, 0, '2026-11-20', $this->sekben);
    }

    public function test_denda_menunggu_qr_yang_masih_berlaku(): void
    {
        Setting::simpan(['denda_aktif' => true]);
        $periode = Period::factory()->create(['tahun' => 2026, 'bulan' => 11, 'tanggal_tutup' => '2026-11-05', 'kena_denda' => true]);
        $this->tagihan->update(['period_id' => $periode->id]);
        $this->mintaQris();

        $this->artisan('kas:terapkan-denda');
        $this->assertSame(5000, $this->tagihan->fresh()->nominal_tagihan);

        $this->travel(16)->minutes();
        $this->artisan('kas:terapkan-denda');
        $this->assertSame(6000, $this->tagihan->fresh()->nominal_tagihan);
    }

    public function test_panel_sekben_menampilkan_qris(): void
    {
        $qris = $this->mintaQris();
        $this->sudahDibayar();
        $this->kabari($qris);

        $this->actingAs($this->sekben)->get('/admin/buku-kas')->assertOk()->assertSee('Uang QRIS belum cair')->assertSee('Catat pencairan QRIS');
        $this->get('/admin/verifikasi?tab=disetujui')->assertOk()->assertSee('QRIS otomatis');
        $this->assertSame(0, MutasiKas::count());
    }
}
