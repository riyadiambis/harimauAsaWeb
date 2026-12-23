<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\KategoriMateri;
use App\Models\Materi;
use App\Models\Member;
use App\Models\PeriodeKepengurusan;
use App\Models\Post;
use App\Models\Ranting;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\AkunUjiSeeder;
use Database\Seeders\StrukturSeeder;
use Database\Seeders\WilayahRantingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fitur 07, 09, dan 13: dasbor, profil saya, materi, dan halaman Struktur.
 */
class PortalAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private function orang(string $tingkat, array $member = [], array $hak = []): User
    {
        $user = User::factory()->create();
        $user->forceFill($hak)->save();
        $pabrik = Member::factory()->aktif();
        ($tingkat === 'warga' ? $pabrik->warga() : $pabrik)->create(['user_id' => $user->id, ...$member]);

        return $user->fresh();
    }

    // --- Dasbor ---------------------------------------------------------------------

    public function test_semua_halaman_portal_butuh_masuk(): void
    {
        foreach (['/dashboard', '/profil-saya', '/materi', '/kumpulan', '/menjadi-warga', '/laporan-kas/unduh'] as $alamat) {
            $this->get($alamat)->assertRedirect(route('masuk'));
        }
    }

    public function test_warga_dan_anggota_melihat_dasbor_yang_berbeda(): void
    {
        $this->actingAs($this->orang('warga'))->get('/dashboard')->assertOk()
            ->assertSee('Rumah kas')->assertSee(route('materi'), false)->assertDontSee('Cara menjadi Warga');

        $this->actingAs($this->orang('anggota'))->get('/dashboard')->assertOk()
            ->assertSee('Cara menjadi Warga')->assertDontSee('Rumah kas')->assertDontSee(route('materi'), false);
    }

    public function test_pengumuman_khusus_anggota_tampil_di_dasbor(): void
    {
        Post::factory()->create(['tipe' => 'pengumuman', 'judul' => 'Latihan pindah lapangan', 'status' => 'terbit', 'visibilitas' => 'anggota']);

        $this->actingAs($this->orang('anggota'))->get('/dashboard')->assertSee('Latihan pindah lapangan');
    }

    /** Akun tanpa baris member tidak boleh menggagalkan halamannya. */
    public function test_akun_tanpa_data_keanggotaan_tetap_bisa_membuka(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['/dashboard', '/profil-saya', '/kumpulan'] as $alamat) {
            $this->get($alamat)->assertOk();
        }
    }

    // --- Materi (BR-20) ----------------------------------------------------------------

    public function test_materi_hanya_untuk_warga_dan_pengelolanya(): void
    {
        $kategori = KategoriMateri::factory()->create();
        $materi = Materi::factory()->create(['kategori_id' => $kategori->id, 'terbit' => true]);
        $draf = Materi::factory()->create(['kategori_id' => $kategori->id, 'terbit' => false]);

        $this->actingAs($this->orang('anggota'))->get('/materi')->assertForbidden();
        $this->actingAs($this->orang('anggota'))->get(route('materi.baca', $materi->slug))->assertForbidden();
        $this->actingAs($this->orang('anggota', [], ['is_editor' => true]))->get('/materi')->assertForbidden();
        $this->actingAs($this->orang('anggota', [], ['is_admin' => true]))->get('/materi')->assertOk();

        $this->actingAs($this->orang('warga'));
        $this->get('/materi')->assertOk()->assertSee($materi->judul)->assertDontSee($draf->slug);
        $this->get(route('materi.baca', $materi->slug))->assertOk()->assertSee('youtube-nocookie.com/embed/'.$materi->youtube_id, false);
        $this->get(route('materi.baca', $draf->slug))->assertNotFound();
    }

    // --- Profil saya --------------------------------------------------------------------

    public function test_warga_mengisi_nomor_warga_dan_ranting_sekali(): void
    {
        [$satu, $dua] = Ranting::factory()->count(2)->create();
        $warga = $this->orang('warga');

        $this->actingAs($warga)->put('/profil-saya', ['no_hp' => '081234567890', 'no_warga' => '00123456', 'ranting_id' => $satu->id])
            ->assertRedirect(route('profil-saya'))->assertSessionHasNoErrors();

        $member = $warga->member->fresh();
        $this->assertSame(['00123456', $satu->id], [$member->no_warga, $member->ranting_id]);
        $this->assertSame('081234567890', $warga->fresh()->no_hp);

        // B-21: sesudah terisi, hanya pengurus yang bisa memindahkan.
        $this->actingAs($warga->fresh())->put('/profil-saya', ['ranting_id' => $dua->id, 'no_warga' => '00123456']);
        $this->assertSame($satu->id, $member->fresh()->ranting_id);
    }

    public function test_kolom_lain_yang_diselipkan_diabaikan(): void
    {
        $anggota = $this->orang('anggota');

        $this->actingAs($anggota)->put('/profil-saya', [
            'no_warga' => '12345678', 'tingkatan' => 'putih_warga_3', 'tingkat_keanggotaan' => 'warga', 'is_admin' => 1, 'nama' => 'Ganti', 'status' => 'alumni',
        ])->assertSessionHasNoErrors();

        $member = $anggota->member->fresh();
        $this->assertSame([null, 'hitam_polos', 'anggota', 'aktif'], [$member->no_warga, $member->tingkatan, $member->tingkat_keanggotaan, $member->status]);
        $this->assertFalse($anggota->fresh()->is_admin);
        $this->assertSame($anggota->nama, $anggota->fresh()->nama);
    }

    public function test_nomor_yang_salah_ditolak_dengan_penjelasan(): void
    {
        $this->orang('warga', ['no_warga' => '11112222']);
        $this->actingAs($this->orang('warga'));

        $this->put('/profil-saya', ['no_hp' => '12', 'no_warga' => '123'])->assertSessionHasErrors(['no_hp', 'no_warga']);
        $this->put('/profil-saya', ['no_warga' => '11112222'])->assertSessionHasErrors('no_warga');
    }

    // --- Halaman publik --------------------------------------------------------------------

    public function test_profil_publik_terbuka(): void
    {
        $this->get('/profil')->assertOk()->assertSee('Mpom Bahri')->assertSee('Arti lambang')->assertDontSee('sumpah');
    }

    public function test_struktur_menampilkan_pengurus_dan_anggota_untuk_umum(): void
    {
        $aktif = $this->orang('warga');
        $aktif->update(['no_hp' => '081234567890']);
        $tersembunyi = array_map(fn (string $s): User => tap($this->orang('anggota'), fn (User $u) => $u->member->forceFill(['status' => $s])->saveQuietly()), ['pending', 'ditolak', 'non_aktif', 'alumni']);
        $this->seed([AkunUjiSeeder::class, WilayahRantingSeeder::class, StrukturSeeder::class]);

        $halaman = $this->get('/struktur')->assertOk()
            ->assertSee('Ahmad Syifa Aqmal')->assertSee('Ketua Cabang Kutai Barat')->assertSee('Belum diisi')
            // BR-19 dan BR-22: tanpa username dan nomor HP.
            ->assertSee($aktif->nama)->assertDontSee($aktif->username)->assertDontSee('081234567890');

        foreach ($tersembunyi as $user) {
            $halaman->assertDontSee($user->nama);
        }
    }

    public function test_admin_bisa_menutup_daftar_anggota_dari_umum(): void
    {
        $warga = $this->orang('warga');
        Setting::simpan(['daftar_anggota_publik' => false]);

        $this->get('/struktur')->assertOk()->assertDontSee($warga->nama);
        $this->actingAs($warga)->get('/struktur')->assertSee($warga->nama);
    }

    public function test_seeder_struktur_tidak_menimpa_suntingan_pengurus(): void
    {
        $this->seed([AkunUjiSeeder::class, WilayahRantingSeeder::class, StrukturSeeder::class]);
        $ketua = Jabatan::where('nama_jabatan', 'Ketua Cabang Samarinda')->sole();
        $asli = $this->orang('warga');
        $ketua->update(['user_id' => $asli->id]);

        $this->seed(StrukturSeeder::class);

        $this->assertSame($asli->id, $ketua->fresh()->user_id);
        $this->assertSame(7, Jabatan::count());
        $this->assertSame(1, PeriodeKepengurusan::count());
    }

    /** Jumlah query tidak boleh ikut naik bersama jumlah orang. */
    public function test_struktur_tidak_menambah_query_per_orang(): void
    {
        $hitung = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/struktur')->assertOk();

            return count(DB::getQueryLog());
        };

        $this->orang('warga');
        $sedikit = $hitung();
        for ($i = 0; $i < 10; $i++) {
            $this->orang('anggota');
        }

        $this->assertSame($sedikit, $hitung());
    }

    /** Di HP menu atasnya tersembunyi, jadi menu bawah harus memuat semuanya. */
    public function test_menu_hp_pengunjung_memuat_semua_halaman_publik(): void
    {
        foreach (['/', '/profil', '/struktur', '/artikel', '/galeri'] as $alamat) {
            $isi = $this->get($alamat)->assertOk()->getContent();
            $menu = str($isi)->between('aria-label="Menu bawah"', '</nav>');

            foreach (['beranda', 'profil', 'struktur', 'kabar', 'galeri'] as $rute) {
                $this->assertStringContainsString('href="'.route($rute).'"', $menu, "{$rute} hilang dari menu HP di {$alamat}");
            }
        }
    }

    public function test_kabar_anggota_tetap_di_bingkai_anggota(): void
    {
        $buat = fn (array $isi): Post => Post::factory()->create(['status' => 'terbit', 'published_at' => now()->subDay(), ...$isi]);
        $artikel = $buat(['tipe' => 'artikel', 'judul' => 'Sejarah kuntau', 'visibilitas' => 'publik', 'konten' => '<p>Isi</p><script>alert(1)</script>']);
        $dalam = $buat(['tipe' => 'pengumuman', 'judul' => 'Latihan pindah hari', 'visibilitas' => 'anggota', 'penting' => true, 'published_at' => now()->subWeek()]);
        $draf = $buat(['tipe' => 'artikel', 'judul' => 'Belum jadi', 'status' => 'draft']);

        $this->get('/kabar')->assertRedirect(route('masuk'));
        $this->get("/kabar/{$dalam->slug}")->assertRedirect(route('masuk'));

        $this->actingAs($this->orang('anggota'));
        // Yang penting di atas walau lebih lama, dan menunya tetap terlihat.
        $this->get('/kabar')->assertOk()->assertSeeInOrder(['Latihan pindah hari', 'Sejarah kuntau'])->assertSee('Beranda saya')->assertDontSee('Belum jadi');
        $this->get('/kabar?isi=artikel')->assertSee('Sejarah kuntau')->assertDontSee('Latihan pindah hari');
        $this->get('/kabar?isi=anggota')->assertSee('Latihan pindah hari')->assertDontSee('Sejarah kuntau');
        $this->get('/kabar?isi[]=x')->assertOk();

        $this->get("/kabar/{$artikel->slug}")->assertOk()->assertSee('Beranda saya')->assertDontSee('alert(1)', false)->assertSee(rawurlencode($artikel->alamat()), false);
        $this->get("/kabar/{$dalam->slug}")->assertOk()->assertDontSee('wa.me/?text=', false);
        $this->get("/kabar/{$draf->slug}")->assertNotFound();
        $this->get('/dashboard')->assertSee(route('kabar-anggota.baca', $dalam->slug), false);
    }
}
