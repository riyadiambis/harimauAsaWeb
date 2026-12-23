<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Post;
use App\Models\Qris;
use App\Models\User;
use App\Support\Kas\Pembayaran;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Pergantian dari akun uji ke pengurus sungguhan, kuitansi, dan peta situs.
 */
class SiapDipakaiTest extends TestCase
{
    use RefreshDatabase;

    private function lunas(User $user, User $sekben): Payment
    {
        $tagihan = Invoice::factory()->create(['user_id' => $user->id]);
        InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => 5000]);

        return app(Pembayaran::class)->catatLangsung($tagihan->fresh(), 'tunai', 'Dibayar saat latihan', $sekben);
    }

    public function test_akun_uji_dibuang_tanpa_menyentuh_data_asli(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $sekben = User::firstWhere('username', 'sekbenuang');
        $uji = $this->lunas(User::firstWhere('username', 'wargacoba1'), $sekben);
        Qris::create(['invoice_id' => $uji->invoice_id, 'payment_id' => $uji->id, 'order_id' => 'x', 'nominal' => 5000, 'isi' => 'x', 'uji' => true, 'habis_at' => now()]);
        MutasiKas::create(['kategori' => 'saldo_awal', 'nominal' => 1000, 'tanggal' => today(), 'keterangan' => 'coba', 'dicatat_oleh' => $sekben->id]);
        $tulisan = Post::count();

        // Belum ada Admin sungguhan: menolak, supaya panel tidak terkunci.
        $this->artisan('akun-uji:hapus', ['--ya' => true])->assertFailed();
        $this->assertNotNull($sekben->fresh());

        $this->artisan('akun:buat-pengurus', ['username' => 'pengurus_asli', 'nama' => 'Pengurus Asli', '--admin' => true, '--sekben' => true, '--warga' => true])->assertSuccessful();
        $asli = User::firstWhere('username', 'pengurus_asli');
        $this->assertTrue($asli->is_admin && $asli->is_sekben && $asli->harus_ganti_sandi && ! $asli->is_editor);
        $this->assertNotNull($asli->member->nia);
        $bayarAsli = $this->lunas($asli, $asli);

        $this->artisan('akun-uji:hapus', ['--ya' => true])->assertSuccessful();

        $this->assertSame(['pengurus_asli'], User::withTrashed()->pluck('username')->all());
        $this->assertSame([$bayarAsli->id], Payment::withTrashed()->pluck('id')->all());
        $this->assertSame([1, 0, 0], [Invoice::withTrashed()->count(), Qris::count(), MutasiKas::withTrashed()->count()]);
        $this->assertSame($tulisan, Post::count());
        $this->assertGreaterThan(0, AuditLog::count());
        $this->get('/struktur')->assertOk();
    }

    public function test_pembayaran_orang_asli_yang_diputuskan_akun_uji_menghentikan_penghapusan(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->artisan('akun:buat-pengurus', ['username' => 'pengurus_asli', 'nama' => 'Pengurus Asli', '--admin' => true]);
        $this->lunas(User::firstWhere('username', 'pengurus_asli'), User::firstWhere('username', 'sekbenuang'));

        $this->artisan('akun-uji:hapus', ['--ya' => true])->assertFailed();
        $this->assertNotNull(User::firstWhere('username', 'sekbenuang'));
    }

    public function test_akun_pengurus_butuh_hak_dan_username_yang_sah(): void
    {
        $this->artisan('akun:buat-pengurus', ['username' => 'benar_ini', 'nama' => 'Tanpa Hak'])->assertFailed();
        $this->artisan('akun:buat-pengurus', ['username' => 'TIDAK sah', 'nama' => 'X', '--admin' => true])->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_kuitansi_hanya_untuk_yang_lunas_dan_pemiliknya(): void
    {
        [$warga, $lain, $sekben] = User::factory()->count(3)->create();
        $sekben->forceFill(['is_sekben' => true])->save();
        foreach ([$warga, $lain, $sekben] as $u) {
            Member::factory()->create(['user_id' => $u->id, 'status' => 'aktif']);
        }

        $bayar = $this->lunas($warga, $sekben);
        $alamat = route('kas.kuitansi', $bayar->invoice_id);

        $this->get($alamat)->assertRedirect(route('masuk'));
        $this->actingAs($warga)->get($alamat)->assertOk()->assertSee('Rp5.000')->assertSee($warga->nama)->assertSee($sekben->nama);
        $this->actingAs($lain)->get($alamat)->assertForbidden();
        $this->actingAs($sekben)->get($alamat)->assertOk();

        app(Pembayaran::class)->batalkan($bayar, 'Keliru', $sekben);
        $this->actingAs($warga)->get($alamat)->assertNotFound();
    }

    public function test_kebijakan_privasi_terbuka_untuk_umum(): void
    {
        $this->get('/privasi')->assertOk()->assertSee('Kalau kamu masuk dengan Google');
        $this->get('/')->assertSee(route('privasi'));
    }

    public function test_peta_situs_hanya_berisi_halaman_umum(): void
    {
        $dasar = ['tipe' => 'artikel', 'konten' => '<p>x</p>', 'status' => 'terbit', 'published_at' => now()->subDay()];
        Post::create([...$dasar, 'judul' => 'Umum', 'slug' => 'untuk-umum', 'visibilitas' => 'publik']);
        Post::create([...$dasar, 'judul' => 'Rahasia', 'slug' => 'khusus-anggota', 'visibilitas' => 'anggota']);

        $isi = $this->get('/peta-situs.xml')->assertOk()->getContent();

        $this->assertNotFalse(simplexml_load_string($isi));
        $this->assertStringContainsString('untuk-umum', $isi);
        $this->assertStringNotContainsString('khusus-anggota', $isi);
        $this->assertStringNotContainsString('/kas', $isi);
    }
}
