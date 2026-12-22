<?php

namespace Tests\Feature\Kas;

use App\Exceptions\KasException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Period;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kas\Pembayaran;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * BR-3, BR-5, BR-24, BR-25, BR-31: denda dihitung dari tanggal, bukan dari
 * berapa kali job-nya jalan.
 */
class DendaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-08-01 00:05:00');
        Setting::simpan(['denda_aktif' => true]);
    }

    /** Tagihan Agustus 2026, lewat perintah penerbitan yang sungguhan. */
    private function tagihanAgustus(): Invoice
    {
        $user = User::factory()->create();
        Member::factory()->aktif()->warga()->create(['user_id' => $user->id, 'tanggal_naik_warga' => '2026-01-10']);
        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        return Invoice::where('user_id', $user->id)->firstOrFail();
    }

    private function dendaPada(string $waktu): void
    {
        Carbon::setTestNow($waktu);
        $this->artisan('kas:terapkan-denda')->assertSuccessful();
    }

    /** Tabel "Simulasi kas" di PRD bab 7. */
    public function test_simulasi_empat_bulan_berhenti_di_delapan_ribu(): void
    {
        $tagihan = $this->tagihanAgustus();

        foreach ([
            '2026-08-05 23:59:00' => 5000,
            '2026-08-06 00:10:00' => 6000,
            '2026-09-05 00:10:00' => 6000,
            '2026-09-06 00:10:00' => 7000,
            '2026-10-06 00:10:00' => 8000,
            '2026-11-06 00:10:00' => 8000,
            '2026-12-20 00:10:00' => 8000,
        ] as $waktu => $nominal) {
            $this->dendaPada($waktu);
            $this->assertSame($nominal, $tagihan->fresh()->nominal_tagihan, $waktu);
        }
    }

    public function test_dijalankan_dua_kali_tidak_menggandakan(): void
    {
        $tagihan = $this->tagihanAgustus();

        $this->dendaPada('2026-08-06 00:10:00');
        $this->dendaPada('2026-08-06 00:10:00');

        $this->assertSame(6000, $tagihan->fresh()->nominal_tagihan);
    }

    /** BR-25: server mati berhari-hari tidak membuat denda terlewat. */
    public function test_kekurangan_disusulkan_sekaligus(): void
    {
        $tagihan = $this->tagihanAgustus();

        $this->dendaPada('2026-10-09 00:10:00');

        $this->assertSame(8000, $tagihan->fresh()->nominal_tagihan);
        $this->assertSame([0, 1, 2, 3], $tagihan->items()->orderBy('urutan_denda')->pluck('urutan_denda')->all());
    }

    /** BR-31: mati adalah keadaan awalnya. */
    public function test_denda_mati_tidak_menambah_apa_pun(): void
    {
        $this->assertFalse(Setting::BAWAAN['denda_aktif']);

        Setting::simpan(['denda_aktif' => false]);
        $tagihan = $this->tagihanAgustus();

        $this->dendaPada('2026-12-06 00:10:00');

        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);
    }

    /** BR-31: menyalakannya sekarang tidak mendenda bulan yang sudah terbit. */
    public function test_dinyalakan_belakangan_tidak_mengenai_periode_lama(): void
    {
        Setting::simpan(['denda_aktif' => false]);
        $tagihan = $this->tagihanAgustus();
        Setting::simpan(['denda_aktif' => true]);

        $this->dendaPada('2026-11-06 00:10:00');

        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);
    }

    /** BR-5, dan celah nomor 1: mengambil kode tidak membuat bebas sebulan. */
    public function test_kode_aktif_dilewati_lalu_disusulkan(): void
    {
        $tagihan = $this->tagihanAgustus();
        Carbon::setTestNow('2026-08-05 23:50:00');
        app(Pembayaran::class)->ambilKode($tagihan);

        $this->dendaPada('2026-08-06 00:10:00');
        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);

        $this->dendaPada('2026-08-07 00:10:00');
        $this->assertSame(6000, $tagihan->fresh()->nominal_tagihan);
    }

    /** BR-24: pengurus yang lambat memeriksa bukan salah warganya. */
    public function test_bukti_yang_diperiksa_tidak_didenda(): void
    {
        $tagihan = $this->tagihanAgustus();
        Carbon::setTestNow('2026-08-04 10:00:00');
        $bayar = app(Pembayaran::class)->ajukanTransfer($tagihan, 'bukti-bayar/a.png', str_repeat('a', 64), $tagihan->user);

        $this->dendaPada('2026-08-09 00:10:00');
        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);

        // Ditolak: tenggang 3 hari, sesudah itu dihitung seperti biasa.
        Carbon::setTestNow('2026-08-09 09:00:00');
        app(Pembayaran::class)->tolak($bayar, 'Gambarnya buram', User::factory()->create());

        $this->dendaPada('2026-08-12 00:10:00');
        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);

        $this->dendaPada('2026-08-13 00:10:00');
        $this->assertSame(6000, $tagihan->fresh()->nominal_tagihan);
    }

    /** "Sekali per tagihan": bukti asal-asalan tidak bisa memperpanjang terus. */
    public function test_penolakan_kedua_tidak_memberi_tenggang_lagi(): void
    {
        $tagihan = $this->tagihanAgustus();

        Payment::factory()->create(['invoice_id' => $tagihan->id, 'status' => 'ditolak', 'diperiksa_at' => '2026-08-02 08:00:00']);
        Payment::factory()->create(['invoice_id' => $tagihan->id, 'status' => 'ditolak', 'diperiksa_at' => '2026-08-05 20:00:00']);

        $this->dendaPada('2026-08-06 00:10:00');

        $this->assertSame(6000, $tagihan->fresh()->nominal_tagihan);
    }

    public function test_denda_yang_dibebaskan_tidak_lahir_lagi(): void
    {
        $tagihan = $this->tagihanAgustus();
        $this->dendaPada('2026-09-06 00:10:00');
        $sekben = User::factory()->create();
        $this->actingAs($sekben);

        $this->assertSame(2000, $tagihan->fresh()->bebaskanDenda('Sakit dua bulan'));
        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);

        $this->dendaPada('2026-09-07 00:10:00');
        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);

        // Bulan berikutnya tetap dihitung, sebagai denda ke-3 dan terakhir.
        $this->dendaPada('2026-10-06 00:10:00');
        $this->assertSame(6000, $tagihan->fresh()->nominal_tagihan);

        $log = AuditLog::where('alasan', 'Sakit dua bulan')->get();
        $this->assertCount(2, $log);
        $this->assertSame($sekben->id, $log->first()->actor_id);
    }

    public function test_bebaskan_denda_butuh_alasan(): void
    {
        $tagihan = $this->tagihanAgustus();
        $this->dendaPada('2026-08-06 00:10:00');

        $this->expectException(KasException::class);
        $tagihan->fresh()->bebaskanDenda('  ');
    }

    public function test_tagihan_lunas_tidak_didenda(): void
    {
        $tagihan = $this->tagihanAgustus();
        app(Pembayaran::class)->catatLangsung($tagihan, 'tunai', 'Dibayar saat latihan', User::factory()->create());

        $this->dendaPada('2026-10-06 00:10:00');

        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);
    }

    // --- BR-30 -----------------------------------------------------------------

    public function test_anggota_ikut_ditagih_kalau_pengaturannya_begitu(): void
    {
        $anggota = User::factory()->create();
        Member::factory()->aktif()->create(['user_id' => $anggota->id, 'tanggal_gabung' => '2026-02-01']);
        $baru = User::factory()->create();
        Member::factory()->aktif()->create(['user_id' => $baru->id, 'tanggal_gabung' => '2026-08-01']);

        Setting::simpan(['tingkat_wajib_iuran' => ['warga', 'anggota']]);
        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $this->assertSame(1, Invoice::where('user_id', $anggota->id)->count());
        $this->assertSame(0, Invoice::where('user_id', $baru->id)->count());
    }

    /** Job harian menambal bulan berjalan, jadi aturannya tidak boleh ikut berubah. */
    public function test_perubahan_wajib_iuran_tidak_mengenai_periode_berjalan(): void
    {
        $anggota = User::factory()->create();
        Member::factory()->aktif()->create(['user_id' => $anggota->id, 'tanggal_gabung' => '2026-02-01']);
        $this->artisan('kas:terbitkan-tagihan');

        Setting::simpan(['tingkat_wajib_iuran' => ['warga', 'anggota']]);
        $this->artisan('kas:terbitkan-tagihan');
        $this->assertSame(0, Invoice::count());

        Carbon::setTestNow('2026-09-01 00:05:00');
        $this->artisan('kas:terbitkan-tagihan');
        $this->assertSame(1, Invoice::count());
        $this->assertSame(['warga'], Period::where('bulan', 8)->first()->tingkat_wajib);
    }

    /** BR-27: server mati tanggal 1 sampai 3. */
    public function test_ketiga_perintah_terjadwal_setiap_hari(): void
    {
        $jadwal = collect(app(Schedule::class)->events())
            ->mapWithKeys(fn ($e): array => [str($e->command)->afterLast(' ')->toString() => [$e->expression, (string) $e->timezone]]);

        $this->assertSame(['5 0 * * *', 'Asia/Makassar'], $jadwal['kas:terbitkan-tagihan']);
        $this->assertSame(['10 0 * * *', 'Asia/Makassar'], $jadwal['kas:terapkan-denda']);
        $this->assertSame(['*/10 * * * *', 'Asia/Makassar'], $jadwal['kas:lepas-kode']);
    }
}
