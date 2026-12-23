<?php

namespace Tests\Feature;

use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Filament\Resources\Galeri\Pages\ListGaleri;
use App\Filament\Resources\Tulisan\Pages\BuatTulisan;
use App\Filament\Resources\Tulisan\Pages\UbahTulisan;
use App\Models\AuditLog;
use App\Models\GalleryItem;
use App\Models\Member;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\ArtikelAwalSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Yang bisa disunting Editor, dan yang akhirnya dibaca pengunjung.
 */
class KontenTest extends TestCase
{
    use RefreshDatabase;

    private function pengurus(string $bendera): User
    {
        $user = User::factory()->create();
        $user->forceFill([$bendera => true])->save();
        Member::factory()->aktif()->create(['user_id' => $user->id]);

        return $user->fresh();
    }

    // --- Hak akses ------------------------------------------------------------

    #[TestWith(['is_editor', 200])]
    #[TestWith(['is_sekben', 403])]
    #[TestWith(['is_guru_besar', 403])]
    #[TestWith(['is_admin', 403])]
    public function test_konten_hanya_untuk_editor(string $bendera, int $status): void
    {
        $this->actingAs($this->pengurus($bendera));

        foreach (['/admin/konten', '/admin/konten/buat', '/admin/galeri'] as $alamat) {
            $this->get($alamat)->assertStatus($status);
        }
    }

    // --- Menulis dan menyunting ---------------------------------------------------

    public function test_editor_menulis_lalu_menyunting(): void
    {
        Storage::fake('public');
        $editor = $this->pengurus('is_editor');
        $this->actingAs($editor);

        Livewire::test(BuatTulisan::class)
            ->fillForm([
                'judul' => 'Latihan Gabungan', 'konten' => '<p>Ayo datang.</p>', 'tipe' => 'artikel',
                'status' => 'terbit', 'visibilitas' => 'publik', 'cover_path' => UploadedFile::fake()->image('foto.jpg', 3000, 2000),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $post = Post::sole();
        $this->assertSame(['latihan-gabungan', $editor->id], [$post->slug, $post->author_id]);
        $this->assertNotNull($post->published_at);

        // Foto HP dikecilkan dan diubah ke WebP, jadi data lokasinya ikut hilang.
        $ukuran = getimagesizefromstring(Storage::disk('public')->get($post->cover_path));
        $this->assertSame([1400, 'image/webp'], [$ukuran[0], $ukuran['mime']]);

        $this->get('/artikel/latihan-gabungan')->assertOk()->assertSee('Ayo datang.');

        Livewire::test(UbahTulisan::class, ['record' => $post->id])
            ->fillForm(['judul' => 'Latihan Gabungan Desember'])
            ->call('save')
            ->assertHasNoFormErrors();

        // Tautan yang sudah dibagikan tetap jalan.
        $this->get('/artikel/latihan-gabungan')->assertSee('Latihan Gabungan Desember');
    }

    public function test_editor_mengunggah_beberapa_foto(): void
    {
        Storage::fake('public');
        $this->actingAs($this->pengurus('is_editor'));

        Livewire::test(ListGaleri::class)
            ->callAction('unggah', [
                'foto' => [UploadedFile::fake()->image('a.jpg', 2400, 1200), UploadedFile::fake()->image('b.png', 300, 300)],
                'keterangan' => 'Ujian di Melak Ulu',
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(2, GalleryItem::count());
        $foto = GalleryItem::orderBy('urutan')->first();
        $this->assertSame(640, getimagesizefromstring(Storage::disk('public')->get($foto->path_thumb))[0]);
        $this->get('/galeri')->assertSee('Ujian di Melak Ulu');
        $this->get('/')->assertSee(route('galeri'));
    }

    public function test_foto_palsu_ditolak(): void
    {
        Storage::fake('public');
        $this->actingAs($this->pengurus('is_editor'));

        Livewire::test(ListGaleri::class)
            ->callAction('unggah', [
                'foto' => [UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')],
                'keterangan' => 'Palsu',
            ])
            ->assertHasActionErrors();

        $this->assertSame(0, GalleryItem::count());
    }

    // --- Yang dibaca pengunjung -----------------------------------------------------

    public function test_draf_khusus_anggota_dan_kedaluwarsa_tidak_bocor(): void
    {
        $draf = Post::factory()->create(['judul' => 'Masih draf', 'status' => 'draft']);
        $anggota = Post::factory()->create(['judul' => 'Rapat anggota', 'tipe' => 'pengumuman', 'visibilitas' => 'anggota']);
        $lewat = Post::factory()->create(['judul' => 'Sudah lewat', 'tipe' => 'pengumuman', 'expired_at' => now()->subDay()]);

        foreach (['/', '/artikel'] as $alamat) {
            $this->get($alamat)->assertOk()->assertDontSee('Masih draf')->assertDontSee('Rapat anggota')->assertDontSee('Sudah lewat');
        }

        foreach ([$draf, $anggota, $lewat] as $post) {
            $this->get($post->alamat())->assertNotFound();
        }

        $this->actingAs(User::factory()->create());
        $this->get('/artikel')->assertSee('Rapat anggota');
        $this->get($anggota->alamat())->assertOk();
        $this->get($draf->alamat())->assertNotFound();
    }

    /** Satu akun Editor yang bocor tidak boleh cukup untuk menyerang pengunjung. */
    public function test_skrip_di_isi_tulisan_dibuang(): void
    {
        $post = Post::factory()->create([
            'konten' => '<p>Aman</p><script>alert(1)</script><img src=x onerror="alert(2)"><a href="javascript:alert(3)">klik</a>',
        ]);

        $this->get($post->alamat())
            ->assertSee('Aman')
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onerror', false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_beranda_tanpa_isi_tidak_menampilkan_bagian_kosong(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="kabar"', false)->assertDontSee('id="galeri"', false);
        $this->get('/artikel')->assertSee('Belum ada kabar');
        $this->get('/galeri')->assertSee('Belum ada foto');
    }

    public function test_artikel_awal_tidak_menimpa_suntingan_atau_yang_dihapus(): void
    {
        Storage::fake('public');
        $this->seed(ArtikelAwalSeeder::class);
        $this->assertSame(4, Post::count());
        Post::where('slug', 'arti-enam-warna-sabuk')->first()->update(['judul' => 'Suntingan Editor']);
        Post::where('slug', 'enam-hal-yang-diuji')->first()->delete();

        $this->seed(ArtikelAwalSeeder::class);

        $this->assertSame(3, Post::count());
        $this->get('/artikel')->assertSee('Suntingan Editor')->assertDontSee('Enam hal yang diuji');
    }

    /** Menyimpan ulang tulisan tidak boleh menghapus gambar sampulnya. */
    public function test_menyunting_artikel_awal_tidak_menghilangkan_gambarnya(): void
    {
        Storage::fake('public');
        $this->seed(ArtikelAwalSeeder::class);
        $this->actingAs($this->pengurus('is_editor'));
        $post = Post::first();

        Livewire::test(UbahTulisan::class, ['record' => $post->id])->fillForm(['judul' => 'Baru'])->call('save')->assertHasNoFormErrors();

        $this->assertSame(['Baru', $post->cover_path], [$post->fresh()->judul, $post->fresh()->cover_path]);
    }

    // --- Menyunting data anggota --------------------------------------------------------

    #[TestWith(['is_sekben', true])]
    #[TestWith(['is_guru_besar', true])]
    #[TestWith(['is_admin', true])]
    #[TestWith(['is_editor', false])]
    public function test_siapa_yang_bisa_mengubah_data_anggota(string $bendera, bool $boleh): void
    {
        $this->actingAs($this->pengurus($bendera));
        $anggota = Member::factory()->aktif()->create();
        $aksi = TestAction::make('ubahData')->table($anggota);

        if (! $boleh) {
            Livewire::test(ListAnggota::class)->assertActionHidden($aksi);

            return;
        }

        Livewire::test(ListAnggota::class)
            ->callAction($aksi, ['nama' => 'Nama Betul', 'no_hp' => 'abc'])
            ->assertHasActionErrors(['no_hp']);
        Livewire::test(ListAnggota::class)
            ->callAction($aksi, ['nama' => 'Nama Betul', 'no_hp' => '081234567890'])
            ->assertHasNoActionErrors();

        $this->assertSame(['Nama Betul', '081234567890'], array_values($anggota->user->fresh()->only(['nama', 'no_hp'])));
        $this->assertSame('Nama Betul', AuditLog::where('subject_id', $anggota->user_id)->latest('id')->first()->after['nama']);
    }
}
