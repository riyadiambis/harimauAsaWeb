<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Setting;
use App\Models\User;
use App\Rules\GambarAsli;
use App\Support\GambarPublik;
use App\Support\Kas\Pembayaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * BR-36, biaya di halaman umum, dan foto HP beresolusi besar.
 */
class KeterbukaanKasTest extends TestCase
{
    use RefreshDatabase;

    private function orang(string $nama, array $hak = []): User
    {
        $user = User::factory()->create(['nama' => $nama]);
        $user->forceFill($hak)->save();
        Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);

        return $user->fresh();
    }

    public function test_laporan_tertutup_sampai_dinyalakan(): void
    {
        $anggota = $this->orang('Anggota Biasa');
        $this->get('/laporan-kas')->assertRedirect(route('masuk'));
        $this->actingAs($anggota)->get('/laporan-kas')->assertForbidden();
        $this->get('/profil-saya')->assertDontSee('Laporan kas perguruan');

        Setting::simpan(['laporan_untuk_anggota' => true]);
        $this->get('/laporan-kas')->assertOk();
        $this->get('/profil-saya')->assertSee('Laporan kas perguruan');
        $this->get('/laporan-kas?tahun=1&triwulan=99')->assertOk();
    }

    public function test_pengurus_kas_selalu_bisa_melihatnya(): void
    {
        $this->actingAs($this->orang('Sekben', ['is_sekben' => true]))->get('/laporan-kas')->assertOk();
    }

    public function test_isinya_jumlah_tanpa_nama_dan_keterangan(): void
    {
        Setting::simpan(['laporan_untuk_anggota' => true]);
        $sekben = $this->orang('Sekben Rahasia', ['is_sekben' => true]);

        foreach (['Sudah Membayar', 'Masih Menunggak'] as $i => $nama) {
            $tagihan = Invoice::factory()->create(['user_id' => $this->orang($nama)->id]);
            InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => 5000]);
            $i === 0 && app(Pembayaran::class)->catatLangsung($tagihan->fresh(), 'tunai', 'Saat latihan', $sekben);
        }

        MutasiKas::factory()->create(['kategori' => 'pengeluaran', 'nominal' => 2000, 'keterangan' => 'Beli obat untuk Budi', 'diketahui_oleh' => $sekben->id]);

        $this->actingAs($this->orang('Pembaca'))->get('/laporan-kas')->assertOk()
            ->assertSee('Rp3.000')->assertSee('+ Rp5.000')->assertSee('- Rp2.000')
            ->assertDontSee('Masih Menunggak')->assertDontSee('Sudah Membayar')->assertDontSee('Sekben Rahasia')->assertDontSee('Budi');
    }

    public function test_biaya_di_profil_mengikuti_pengaturan(): void
    {
        $this->get('/profil')->assertSee('Iuran dan biaya')->assertSee('Rp5.000 per orang')->assertSee('anggota yang sudah disahkan')->assertSee('Tidak ada');

        Setting::simpan(['nominal_iuran' => 10000, 'tingkat_wajib_iuran' => ['warga', 'anggota'], 'denda_aktif' => true]);
        $this->get('/profil')->assertSee('Rp10.000 per orang')->assertSee('Semua anggota')->assertSee('Rp1.000 per bulan, paling banyak 3 kali');

        Setting::simpan(['biaya_publik' => false]);
        $this->get('/profil')->assertOk()->assertDontSee('Iuran dan biaya');
    }

    public function test_foto_besar_dikecilkan_dan_yang_raksasa_ditolak(): void
    {
        Storage::fake('public');
        $foto = UploadedFile::fake()->image('hp.jpg', 6000, 4000);
        $this->assertTrue(validator(['foto' => $foto], ['foto' => [new GambarAsli]])->passes());

        $ukuran = getimagesizefromstring(Storage::disk('public')->get(GambarPublik::simpan($foto, 'galeri', 1600)));
        $this->assertSame([1600, 1066], [$ukuran[0], $ukuran[1]]);

        // Kepala PNG 20000 x 20000 tanpa isi: beberapa byte saja di berkas.
        $kepala = 'IHDR'.pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0);
        $raksasa = UploadedFile::fake()->createWithContent('bom.png', "\x89PNG\r\n\x1a\n".pack('N', 13).$kepala.pack('N', crc32($kepala)));
        $this->assertStringContainsString('50 megapiksel', validator(['foto' => $raksasa], ['foto' => [new GambarAsli]])->errors()->first());
    }
}
