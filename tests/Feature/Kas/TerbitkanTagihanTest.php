<?php

namespace Tests\Feature\Kas;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\Period;
use App\Models\Setting;
use App\Models\User;
use App\Support\HasilPenerbitanTagihan;
use Database\Seeders\PengaturanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Verifikasi perintah kas:terbitkan-tagihan sesuai spek 03.
 */
class TerbitkanTagihanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PengaturanSeeder::class);
    }

    /**
     * Buat Warga aktif yang layak ditagih: tanggal_naik_warga sudah lewat.
     */
    private function buatWargaAktif(?string $tanggalNaikWarga = null): User
    {
        $user = User::factory()->create();
        Member::factory()->aktif()->warga()->create([
            'user_id' => $user->id,
            'tanggal_naik_warga' => $tanggalNaikWarga ?? '2026-01-15',
        ]);

        return $user;
    }

    // --- Butir 1: idempoten --------------------------------------------------

    /** Skenario 1: dua kali berturut-turut → jumlah tagihan sama, tanpa galat. */
    public function test_dijalankan_dua_kali_berturut_turut_tanpa_galat(): void
    {
        $this->buatWargaAktif();
        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $jumlahPertama = Invoice::count();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $jumlahKedua = Invoice::count();

        $this->assertSame($jumlahPertama, $jumlahKedua);
        $this->assertSame(2, $jumlahKedua);
    }

    // --- Butir 2: anggota tidak kena tagihan ---------------------------------

    /** Skenario 3: tingkat anggota, bukan warga. */
    public function test_anggota_tidak_dapat_tagihan(): void
    {
        $user = User::factory()->create();
        Member::factory()->aktif()->create([
            'user_id' => $user->id,
            'tingkat_keanggotaan' => 'anggota',
        ]);

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $this->assertSame(0, Invoice::where('user_id', $user->id)->count());
    }

    // --- Butir 3: status pending, non_aktif, alumni --------------------------

    /** Skenario 4: warga pending. */
    public function test_warga_pending_tidak_dapat_tagihan(): void
    {
        $user = User::factory()->create();
        Member::factory()->warga()->create([
            'user_id' => $user->id,
            'status' => 'pending',
            'tanggal_naik_warga' => '2026-01-15',
        ]);

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $this->assertSame(0, Invoice::where('user_id', $user->id)->count());
    }

    /** Skenario 4: warga non_aktif. */
    public function test_warga_non_aktif_tidak_dapat_tagihan(): void
    {
        $user = User::factory()->create();
        Member::factory()->warga()->create([
            'user_id' => $user->id,
            'status' => 'non_aktif',
            'tanggal_naik_warga' => '2026-01-15',
        ]);

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $this->assertSame(0, Invoice::where('user_id', $user->id)->count());
    }

    /** Skenario 4: warga alumni. */
    public function test_warga_alumni_tidak_dapat_tagihan(): void
    {
        $user = User::factory()->create();
        Member::factory()->warga()->create([
            'user_id' => $user->id,
            'status' => 'alumni',
            'tanggal_naik_warga' => '2026-01-15',
        ]);

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $this->assertSame(0, Invoice::where('user_id', $user->id)->count());
    }

    // --- Butir 4: tanggal_naik_warga = 1 bulan berjalan ----------------------

    /**
     * Skenario 5: Warga naik tanggal 1 bulan berjalan → TIDAK kena tagihan.
     * C-5: mulai bulan berikutnya, walau naiknya tanggal 1.
     */
    public function test_warga_naik_tanggal_1_bulan_berjalan_tidak_dapat_tagihan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 1));

        $user = User::factory()->create();
        Member::factory()->aktif()->warga()->create([
            'user_id' => $user->id,
            'tanggal_naik_warga' => '2026-09-01',
        ]);

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $this->assertSame(0, Invoice::where('user_id', $user->id)->count());

        Carbon::setTestNow();
    }

    /** Warga naik bulan lalu → KENA tagihan bulan ini. */
    public function test_warga_naik_bulan_lalu_dapat_tagihan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 1));

        $user = User::factory()->create();
        Member::factory()->aktif()->warga()->create([
            'user_id' => $user->id,
            'tanggal_naik_warga' => '2026-08-15',
        ]);

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $this->assertSame(1, Invoice::where('user_id', $user->id)->count());

        Carbon::setTestNow();
    }

    // --- Butir 5: warga baru tertambal ---------------------------------------

    /** Skenario 7: warga baru muncul setelah periode terbit → ditambal. */
    public function test_warga_baru_tertambal_tanpa_menyentuh_yang_sudah_ada(): void
    {
        $wargaLama = $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $this->assertSame(1, Invoice::count());

        // Warga baru muncul.
        $wargaBaru = $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $this->assertSame(2, Invoice::count());

        // Tagihan warga lama tidak tersentuh.
        $this->assertSame(1, Invoice::where('user_id', $wargaLama->id)->count());
        $this->assertSame(1, Invoice::where('user_id', $wargaBaru->id)->count());
    }

    // --- Butir 6: nominal periode lama tidak berubah -------------------------

    /** Skenario 9: ubah settings, jalankan lagi → nominal lama tetap. */
    public function test_nominal_periode_lama_tidak_berubah_walau_settings_diubah(): void
    {
        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $nominalLama = Period::first()->nominal_dasar;
        $this->assertSame(5000, $nominalLama);

        // Ubah settings.
        Setting::find('nominal_iuran')->update(['value' => 7000]);

        // Jalankan lagi untuk periode yang sama.
        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        // Nominal periode tetap 5000.
        $this->assertSame(5000, Period::first()->nominal_dasar);
    }

    // --- Butir 7: tanggal selain 1 → tetap dari tanggal 1 -------------------

    /** Skenario 13: dijalankan tanggal 20 → tanggal_buka dan tanggal_tutup dari 1. */
    public function test_dijalankan_tengah_bulan_tanggal_tetap_dari_1(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 20, 14, 30));

        $this->buatWargaAktif();
        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $periode = Period::first();
        $this->assertSame(9, $periode->bulan);
        $this->assertSame(2026, $periode->tahun);
        $this->assertSame('2026-09-01', $periode->tanggal_buka->format('Y-m-d'));
        $this->assertSame('2026-09-05', $periode->tanggal_tutup->format('Y-m-d'));

        Carbon::setTestNow();
    }

    // --- C-15: audit ---------------------------------------------------------

    /** Skenario 14: penerbitan dari job → pelaku null. */
    public function test_penerbitan_dari_command_pelaku_null(): void
    {
        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        // Audit periode dibuat.
        $auditPeriode = AuditLog::where('subject_type', Period::class)
            ->where('aksi', 'dibuat')
            ->first();
        $this->assertNotNull($auditPeriode);
        $this->assertNull($auditPeriode->actor_id);

        // Audit tagihan dibuat.
        $auditTagihan = AuditLog::where('subject_type', Invoice::class)
            ->where('aksi', 'dibuat')
            ->first();
        $this->assertNotNull($auditTagihan);
        $this->assertNull($auditTagihan->actor_id);
    }

    // --- C-10: nominal mengikuti item ----------------------------------------

    public function test_nominal_tagihan_mengikuti_item_iuran(): void
    {
        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $invoice = Invoice::first();
        $this->assertSame(5000, $invoice->nominal_tagihan);
        $this->assertSame(1, $invoice->items()->count());
        $this->assertSame('iuran', $invoice->items()->first()->tipe);
    }

    // --- Status periode → aktif setelah penerbitan ---------------------------

    public function test_periode_ditandai_aktif_setelah_penerbitan(): void
    {
        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $this->assertSame('aktif', Period::first()->status);
    }

    // --- Periode sudah ditutup → tetap tidak berubah -------------------------

    public function test_periode_yang_sudah_aktif_tidak_berubah_statusnya(): void
    {
        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $this->assertSame('aktif', Period::first()->status);

        // Jalankan lagi.
        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();
        $this->assertSame('aktif', Period::first()->status);
    }

    // --- Periode baru memakai nominal dari settings --------------------------

    public function test_periode_baru_memakai_nominal_dari_settings(): void
    {
        Setting::find('nominal_iuran')->update(['value' => 7000]);

        Carbon::setTestNow(Carbon::create(2026, 10, 1));

        $this->buatWargaAktif();
        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $this->assertSame(7000, Period::first()->nominal_dasar);

        Carbon::setTestNow();
    }

    // --- C-6: tabrakan dua eksekusi bersamaan --------------------------------

    /**
     * Dua eksekusi bersamaan bisa sama-sama lolos pemeriksaan "siapa yang belum
     * punya tagihan" sebelum salah satunya sempat menyimpan. Yang kalah ditahan
     * unique (user_id, period_id) di database — dan perintahnya tidak boleh
     * melempar exception ke permukaan.
     *
     * Balapannya ditiru dengan menyisipkan baris kembar lewat DB mentah tepat
     * sebelum model menyimpan, sekali saja.
     */
    public function test_tabrakan_unique_ditelan_tanpa_melempar_exception(): void
    {
        $user = $this->buatWargaAktif();

        $menyabot = true;

        Invoice::creating(function (Invoice $invoice) use (&$menyabot) {
            if (! $menyabot) {
                return;
            }

            $menyabot = false;

            DB::table('invoices')->insert([
                'user_id' => $invoice->user_id,
                'period_id' => $invoice->period_id,
                'tipe' => 'kas',
                'nominal_tagihan' => 5000,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        // Tidak melempar exception, dan bentroknya dilaporkan apa adanya.
        $this->artisan('kas:terbitkan-tagihan')
            ->expectsOutputToContain('ditolak database karena bentrok: 1')
            ->assertSuccessful();

        // Tagihan dan itemnya lahir dalam satu transaksi, jadi yang kalah tidak
        // meninggalkan tagihan setengah jadi — termasuk baris sisipan tadi.
        $this->assertSame(0, Invoice::where('user_id', $user->id)->count());

        // C-7: eksekusi berikutnya menambal orang yang belum punya tagihan.
        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $this->assertSame(1, Invoice::where('user_id', $user->id)->count());
        $this->assertSame(5000, Invoice::where('user_id', $user->id)->first()->nominal_tagihan);
    }

    // --- C-1: --bulan dan --tahun untuk menambal bulan terlewat --------------

    /**
     * Jalur yang dipakai tombol "terbitkan tagihan" di panel periode kas.
     */
    public function test_opsi_bulan_dan_tahun_menyasar_periode_lain(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 9, 10));

        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan', ['--bulan' => 7, '--tahun' => 2026])
            ->assertSuccessful();

        $periode = Period::sole();

        $this->assertSame(7, $periode->bulan);
        $this->assertSame(2026, $periode->tahun);
        $this->assertSame('2026-07-01', $periode->tanggal_buka->format('Y-m-d'));
        $this->assertSame(1, $periode->invoices()->count());

        Carbon::setTestNow();
    }

    #[TestWith([13])]
    #[TestWith([0])]
    public function test_bulan_di_luar_1_sampai_12_ditolak(int $bulan): void
    {
        $this->buatWargaAktif();

        $this->artisan('kas:terbitkan-tagihan', ['--bulan' => $bulan])
            ->expectsOutputToContain('tidak sah')
            ->assertFailed();

        $this->assertSame(0, Period::count());
        $this->assertSame(0, Invoice::count());
    }

    // --- Tally untuk pemanggil non-konsol ------------------------------------

    /**
     * Panel membaca angka ini dari container, bukan dengan mengurai teks
     * keluaran perintah.
     */
    public function test_hasil_penerbitan_tersedia_di_container(): void
    {
        $this->buatWargaAktif();
        $this->buatWargaAktif();

        Carbon::setTestNow(Carbon::create(2026, 9, 10));

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $hasil = app(HasilPenerbitanTagihan::class);
        $this->assertSame('September 2026', $hasil->periode);
        $this->assertSame(2, $hasil->baru);
        $this->assertSame(0, $hasil->dilewati);

        $this->artisan('kas:terbitkan-tagihan')->assertSuccessful();

        $hasil = app(HasilPenerbitanTagihan::class);
        $this->assertSame(0, $hasil->baru);
        $this->assertSame(2, $hasil->dilewati);

        Carbon::setTestNow();
    }
}
