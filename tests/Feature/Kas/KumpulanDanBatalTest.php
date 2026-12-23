<?php

namespace Tests\Feature\Kas;

use App\Exceptions\KasException;
use App\Filament\Pages\LaporanKas;
use App\Filament\Resources\Kumpulan\Pages\ListKumpulan;
use App\Filament\Resources\Verifikasi\Pages\ListVerifikasi;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Kumpulan;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Period;
use App\Models\User;
use App\Support\Kas\BukuKas;
use App\Support\Kas\Laporan;
use App\Support\Kas\Pembayaran;
use App\Support\Kas\PenerbitKumpulan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Fitur 08, 12, dan pembatalan persetujuan.
 */
class KumpulanDanBatalTest extends TestCase
{
    use RefreshDatabase;

    private User $sekben;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-20 10:00:00');
        $this->sekben = $this->orang('warga', 'aktif', ['is_sekben' => true]);
    }

    /** @param array<string, bool> $hak */
    private function orang(string $tingkat = 'anggota', string $status = 'aktif', array $hak = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($hak)->save();
        $pabrik = Member::factory();
        ($tingkat === 'warga' ? $pabrik->warga() : $pabrik)->create(['user_id' => $user->id, 'status' => $status]);

        return $user->fresh();
    }

    private function penerbit(): PenerbitKumpulan
    {
        return app(PenerbitKumpulan::class);
    }

    private function lunas(int $nominal = 5000, int $diterima = 5043, string $metode = 'transfer'): Payment
    {
        $tagihan = Invoice::factory()->create(['user_id' => $this->orang('warga')->id]);
        InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => $nominal]);
        $bayar = app(Pembayaran::class);

        if ($metode === 'tunai') {
            return $bayar->catatLangsung($tagihan->fresh(), 'tunai', 'Diterima saat latihan', $this->sekben);
        }

        $payment = $bayar->ajukanTransfer($tagihan->fresh(), 'bukti-bayar/a.png', fake()->sha256(), $tagihan->user);
        $bayar->setujui($payment, $diterima, $this->sekben);

        return $payment->fresh();
    }

    // --- Kumpulan -----------------------------------------------------------------

    public function test_menagih_yang_aktif_saja_dan_tidak_menggandakan(): void
    {
        $this->orang();
        $this->orang('anggota', 'pending');
        $this->orang('warga', 'alumni');
        $kumpulan = Kumpulan::factory()->create();

        $this->assertSame(2, $this->penerbit()->tagihkan($kumpulan));
        $this->assertSame(0, $this->penerbit()->tagihkan($kumpulan->fresh()));

        $this->orang();
        $this->assertSame(1, $this->penerbit()->tagihkan($kumpulan->fresh()));
        $this->assertSame([20000], Invoice::pluck('nominal_tagihan')->unique()->all());
        $this->assertSame('Perlengkapan ujian', Invoice::first()->labelUntuk());
    }

    public function test_pilihan_orangnya_dihormati(): void
    {
        $dipilih = $this->orang();
        $this->orang();

        $this->assertSame(1, $this->penerbit()->tagihkan(Kumpulan::factory()->create(['target' => 'warga'])));
        $this->assertSame(2, $this->penerbit()->tagihkan(Kumpulan::factory()->create(['target' => 'anggota'])));

        $pilih = Kumpulan::factory()->create(['target' => 'pilih', 'peserta' => [(string) $dipilih->id]]);
        $this->penerbit()->tagihkan($pilih);
        $this->assertSame([$dipilih->id], $pilih->invoices()->pluck('user_id')->all());
    }

    public function test_nominal_terkunci_setelah_ditagihkan(): void
    {
        $kumpulan = Kumpulan::factory()->create();
        $this->penerbit()->tagihkan($kumpulan);

        $this->expectException(KasException::class);
        $kumpulan->fresh()->update(['nominal' => 1]);
    }

    public function test_batal_menggugurkan_yang_belum_bayar_saja(): void
    {
        $lain = $this->orang();
        $kumpulan = Kumpulan::factory()->create();
        $this->penerbit()->tagihkan($kumpulan);
        app(Pembayaran::class)->catatLangsung($kumpulan->invoices()->where('user_id', $lain->id)->first(), 'tunai', 'Titip', $this->sekben);

        $this->assertSame(1, $this->penerbit()->batalkan($kumpulan->fresh(), 'Acaranya diundur'));
        $this->assertSame(['dibatalkan', 'lunas'], $kumpulan->invoices()->orderBy('user_id')->pluck('status')->all());
        $this->assertSame('ditutup', $kumpulan->fresh()->status);
    }

    public function test_batal_ditahan_selama_ada_bukti_yang_menunggu(): void
    {
        $kumpulan = Kumpulan::factory()->create();
        $this->penerbit()->tagihkan($kumpulan);
        app(Pembayaran::class)->ajukanTransfer($kumpulan->invoices()->first(), 'bukti-bayar/b.png', str_repeat('b', 64), null);

        $this->expectException(KasException::class);
        $this->penerbit()->batalkan($kumpulan->fresh(), 'Batal');
    }

    public function test_anggota_melihat_dan_membuka_halaman_bayarnya(): void
    {
        $anggota = $this->orang();
        $lain = $this->orang();
        $kumpulan = Kumpulan::factory()->create(['deskripsi' => 'Untuk alat tulis']);
        $this->penerbit()->tagihkan($kumpulan);
        $tagihan = $anggota->fresh() ? Invoice::where('user_id', $anggota->id)->first() : null;

        $this->actingAs($anggota)->get('/kumpulan')->assertOk()->assertSee('Untuk alat tulis')->assertSee('Rp20.000');
        $this->actingAs($anggota)->get(route('kas.bayar', $tagihan))->assertOk()->assertSee('Bayar Perlengkapan ujian')->assertSee(route('kumpulan'), false);
        $this->actingAs($anggota)->get('/kas')->assertOk()->assertDontSee('Perlengkapan ujian');
        $this->actingAs($lain)->get(route('kas.bayar', $tagihan))->assertForbidden();
    }

    public function test_panel_membuat_menagihkan_dan_membatalkan(): void
    {
        $this->actingAs($this->sekben);

        Livewire::test(ListKumpulan::class)
            ->callAction('create', ['nama' => 'Bakti sosial', 'nominal' => 15000, 'target' => 'semua'])
            ->assertHasNoActionErrors();
        $kumpulan = Kumpulan::sole();
        $this->assertSame($this->sekben->id, $kumpulan->dibuat_oleh);

        Livewire::test(ListKumpulan::class)->callAction(TestAction::make('tagihkan')->table($kumpulan))->assertNotified('Sudah ditagihkan');
        $this->assertSame(1, $kumpulan->invoices()->count());

        Livewire::test(ListKumpulan::class)->callAction(TestAction::make('batalkan')->table($kumpulan->fresh()), ['alasan' => 'Hujan'])->assertNotified('Kumpulan dibatalkan');
    }

    /** @return array<string, array{string, bool, bool}> */
    public static function hak(): array
    {
        return [
            'Sekben' => ['is_sekben', true, true],
            'Guru Besar' => ['is_guru_besar', true, false],
            'Admin' => ['is_admin', false, false],
            'Editor' => ['is_editor', false, false],
        ];
    }

    #[DataProvider('hak')]
    public function test_siapa_boleh_membuka_kumpulan_dan_laporan(string $hak, bool $baca, bool $tulis): void
    {
        $user = $this->orang('anggota', 'aktif', [$hak => true]);
        $status = $baca ? 200 : 403;

        $this->actingAs($user)->get('/admin/kumpulan')->assertStatus($status);
        $this->actingAs($user)->get('/admin/laporan')->assertStatus($status);
        $this->actingAs($user)->get('/laporan-kas/unduh?tahun=2026&triwulan=4')->assertStatus($status);
        $this->assertSame($tulis, $user->can('create', Kumpulan::class));
    }

    // --- Pembatalan persetujuan ------------------------------------------------------

    public function test_pembatalan_mengembalikan_tagihan_dan_saldo(): void
    {
        $bayar = $this->lunas();
        $this->assertSame(5043, app(BukuKas::class)->saldoSeharusnya());

        app(Pembayaran::class)->batalkan($bayar, 'Uangnya ternyata tidak masuk', $this->sekben);

        $this->assertSame(0, app(BukuKas::class)->saldoSeharusnya());
        $this->assertSame('pending', $bayar->invoice->fresh()->status);
        $this->assertNull($bayar->invoice->fresh()->paid_at);
        $this->assertSame('dibatalkan', $bayar->fresh()->status);
        $this->assertSame('Uangnya ternyata tidak masuk', AuditLog::where('subject_type', Payment::class)->latest('id')->first()->alasan);

        $this->actingAs($bayar->invoice->user)->get(route('kas.bayar', $bayar->invoice))
            ->assertOk()->assertSee('Pembayaranmu perlu dicek lagi')->assertSee('Uangnya ternyata tidak masuk');
    }

    public function test_pembatalan_wajib_beralasan_dan_hanya_sekali(): void
    {
        $bayar = $this->lunas();

        try {
            app(Pembayaran::class)->batalkan($bayar, '  ', $this->sekben);
            $this->fail('Alasan kosong lolos.');
        } catch (KasException) {
            $this->assertSame('disetujui', $bayar->fresh()->status);
        }

        app(Pembayaran::class)->batalkan($bayar, 'Keliru', $this->sekben);
        $this->expectException(KasException::class);
        app(Pembayaran::class)->batalkan($bayar, 'Keliru', $this->sekben);
    }

    public function test_tombol_batal_hanya_untuk_sekben(): void
    {
        $bayar = $this->lunas();
        $this->actingAs($this->sekben);

        Livewire::test(ListVerifikasi::class, ['activeTab' => 'disetujui'])
            ->callAction(TestAction::make('batalkan')->table($bayar), ['alasan' => 'Salah orang'])
            ->assertNotified('Persetujuan dibatalkan');

        foreach (['is_guru_besar', 'is_admin', 'is_editor'] as $hak) {
            $this->assertFalse($this->orang('warga', 'aktif', [$hak => true])->can('batalkan', $this->lunas()));
        }
    }

    // --- Laporan ----------------------------------------------------------------------

    /** Angka laporan harus sama dengan buku kas: isi kantong ditambah tunai. */
    public function test_dana_akhir_sama_dengan_buku_kas(): void
    {
        Carbon::setTestNow('2026-08-10');
        $this->lunas(5000, 5011);
        MutasiKas::factory()->create(['kategori' => 'saldo_awal', 'nominal' => 100000, 'tanggal' => '2026-08-01']);

        Carbon::setTestNow('2026-11-20');
        $this->lunas(5000, 5043);
        $this->lunas(5000, 0, 'tunai');
        MutasiKas::factory()->create(['kategori' => 'donasi', 'nominal' => 50000, 'tanggal' => '2026-10-01']);
        MutasiKas::factory()->create(['kategori' => 'setoran_tunai', 'nominal' => 3000, 'tanggal' => '2026-11-20']);
        MutasiKas::factory()->create(['kategori' => 'pengeluaran', 'nominal' => 20000, 'tanggal' => '2026-12-31', 'diketahui_oleh' => $this->sekben->id]);

        $arus = (new Laporan(2026, 4))->arus();
        $buku = app(BukuKas::class);

        $this->assertSame(105011, $arus['awal']);
        $this->assertSame(105011 + 5043 + 5000 + 50000 - 20000, $arus['akhir']);
        $this->assertSame($buku->saldoSeharusnya() + $buku->tunaiDiTangan(), $arus['akhir']);
        $this->assertSame((new Laporan(2026, 3))->arus()['akhir'], $arus['awal']);
    }

    public function test_tagihan_per_bulan_dan_penunggak(): void
    {
        $periode = Period::factory()->bulan(11, 2026)->create();

        foreach (['lunas', 'pending', 'dibatalkan'] as $status) {
            $tagihan = Invoice::factory()->create(['period_id' => $periode->id, 'user_id' => $this->orang('warga')->id, 'status' => $status]);
            InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => 5000]);
        }

        $baris = (new Laporan(2026, 4))->tagihan()->sole();

        $this->assertSame(['bulan' => 'November 2026', 'tagihan' => 2, 'lunas' => 1, 'nominal' => 10000, 'terbayar' => 5000, 'belum' => 5000], $baris);
        $this->assertSame(5000, Laporan::penunggak()->sole()['total']);
    }

    public function test_csv_menjinakkan_rumus_di_nama(): void
    {
        $jahat = $this->orang('warga');
        $jahat->update(['nama' => '=HYPERLINK("http://jahat")']);
        $tagihan = Invoice::factory()->create(['user_id' => $jahat->id]);
        InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => 5000]);

        $isi = $this->actingAs($this->sekben)->get('/laporan-kas/unduh?tahun=2026&triwulan=4')->assertOk()->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $isi);
        $this->assertStringContainsString('"Dana akhir";0', $isi);
    }

    /** Guru Besar membaca laporannya, tapi tidak melihat jalan ke nomor HP. */
    public function test_tautan_whatsapp_hanya_untuk_sekben(): void
    {
        $orang = $this->orang('warga');
        $orang->update(['no_hp' => '081234567890']);
        $tagihan = Invoice::factory()->create(['user_id' => $orang->id]);
        InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => 5000]);

        $this->actingAs($this->sekben);
        Livewire::test(LaporanKas::class)->assertSee('wa.me/6281234567890', false);

        $this->actingAs($this->orang('warga', 'aktif', ['is_guru_besar' => true]));
        Livewire::test(LaporanKas::class)->assertSee($orang->nama)->assertDontSee('6281234567890');
    }

    public function test_pilihan_aneh_di_alamat_tidak_menggagalkan_laporan(): void
    {
        $this->actingAs($this->sekben)->get('/admin/laporan?tahun=abc&triwulan=99')->assertOk();
    }
}
