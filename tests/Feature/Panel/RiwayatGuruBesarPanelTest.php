<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\RiwayatGuruBesar\Pages\CreateRiwayatGuruBesar;
use App\Filament\Resources\RiwayatGuruBesar\Pages\EditRiwayatGuruBesar;
use App\Filament\Resources\RiwayatGuruBesar\Pages\ListRiwayatGuruBesar;
use App\Filament\Resources\RiwayatGuruBesar\RiwayatGuruBesarResource;
use App\Models\AuditLog;
use App\Models\Jabatan;
use App\Models\RiwayatGuruBesar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * B-11: riwayat Guru Besar diisi manual dan tidak disinkronkan dengan `jabatan`.
 *
 * Hak kelolanya Guru Besar dan Sekben Umum, sejalan dengan B-4 dan B-16.
 * Perubahannya masuk audit (B-10) karena ini klaim sejarah yang tampil di
 * halaman publik dan tidak punya sumber lain untuk dicocokkan.
 */
class RiwayatGuruBesarPanelTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>  $bendera
     */
    private function penggunaDengan(array $bendera): User
    {
        $user = User::factory()->create();

        foreach ($bendera as $b) {
            $user->{$b} = true;
        }

        $user->save();

        return $user->fresh();
    }

    // --- Siapa yang boleh mengelola ------------------------------------------

    #[TestWith(['is_guru_besar'])]
    #[TestWith(['is_sekben'])]
    public function test_guru_besar_dan_sekben_bisa_membuka_daftar(string $bendera): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]))
            ->get(RiwayatGuruBesarResource::getUrl('index'))
            ->assertSuccessful();
    }

    /** Editor lolos gerbang B-15 tapi tidak berurusan dengan struktur. */
    #[TestWith(['is_editor'])]
    #[TestWith(['is_admin'])]
    public function test_editor_dan_admin_ditolak(string $bendera): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]))
            ->get(RiwayatGuruBesarResource::getUrl('index'))
            ->assertForbidden();
    }

    /** BR-58: tampil sebagai tab di halaman Susunan pengurus. */
    public function test_menunya_muncul_untuk_sekben(): void
    {
        $html = $this->actingAs($this->penggunaDengan(['is_sekben']))
            ->get('/admin/jabatan')
            ->getContent();

        $this->assertStringContainsString('/admin/riwayat-guru-besar', $html);
    }

    /**
     * Dipisah dari tes di atas dengan sengaja: Filament menyusun navigasinya
     * sekali per proses, jadi dua permintaan dengan pengguna berbeda dalam satu
     * tes akan memakai menu yang sama.
     */
    public function test_menunya_tidak_muncul_untuk_admin(): void
    {
        $html = $this->actingAs($this->penggunaDengan(['is_admin']))
            ->get('/admin')
            ->getContent();

        $this->assertStringNotContainsString('/admin/riwayat-guru-besar', $html);
    }

    // --- Kolom yang diminta spesifikasi --------------------------------------

    public function test_membuat_riwayat_dengan_seluruh_kolomnya(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        Livewire::test(CreateRiwayatGuruBesar::class)
            ->fillForm([
                'nama' => 'Haji Abdul Rahman',
                'tahun_mulai' => 1978,
                'tahun_selesai' => 1996,
                'keterangan' => 'Pendiri perguruan.',
                'urutan' => 1,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $riwayat = RiwayatGuruBesar::sole();

        $this->assertSame('Haji Abdul Rahman', $riwayat->nama);
        $this->assertSame(1978, $riwayat->tahun_mulai);
        $this->assertSame(1996, $riwayat->tahun_selesai);
        $this->assertSame('Pendiri perguruan.', $riwayat->keterangan);
        $this->assertSame(1, $riwayat->urutan);
        $this->assertNull($riwayat->foto);
    }

    /** Tahun selesai kosong = masih menjabat, bukan data yang belum diisi. */
    public function test_tahun_selesai_boleh_kosong(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        Livewire::test(CreateRiwayatGuruBesar::class)
            ->fillForm([
                'nama' => 'Suryadi Hasan',
                'tahun_mulai' => 2020,
                'tahun_selesai' => null,
                'urutan' => 0,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertNull(RiwayatGuruBesar::sole()->tahun_selesai);
    }

    public function test_tahun_selesai_tidak_boleh_mendahului_tahun_mulai(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        Livewire::test(CreateRiwayatGuruBesar::class)
            ->fillForm([
                'nama' => 'Nama Uji',
                'tahun_mulai' => 2000,
                'tahun_selesai' => 1990,
                'urutan' => 0,
            ])
            ->call('create')
            ->assertHasFormErrors(['tahun_selesai']);
    }

    public function test_daftar_menampilkan_penanda_masih_menjabat(): void
    {
        RiwayatGuruBesar::factory()->menjabat()->create(['nama' => 'Suryadi Hasan']);

        $html = $this->actingAs($this->penggunaDengan(['is_guru_besar']))
            ->get(RiwayatGuruBesarResource::getUrl('index'))
            ->getContent();

        $this->assertStringContainsString('Masih menjabat', $html);
    }

    public function test_daftar_terurut_menurut_kolom_urutan(): void
    {
        $ketiga = RiwayatGuruBesar::factory()->create(['urutan' => 3]);
        $pertama = RiwayatGuruBesar::factory()->create(['urutan' => 1]);
        $kedua = RiwayatGuruBesar::factory()->create(['urutan' => 2]);

        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        Livewire::test(ListRiwayatGuruBesar::class)
            ->assertCanSeeTableRecords([$pertama, $kedua, $ketiga], inOrder: true);
    }

    // --- Foto: PRD 12, MIME asli bukan ekstensi ------------------------------

    public function test_foto_tersimpan_dan_bisa_diakses_publik(): void
    {
        Storage::fake('public');
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        Livewire::test(CreateRiwayatGuruBesar::class)
            ->fillForm([
                'nama' => 'Nama Uji',
                'tahun_mulai' => 1980,
                'urutan' => 0,
                'foto' => UploadedFile::fake()->image('foto.jpg', 400, 400),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $foto = RiwayatGuruBesar::sole()->foto;

        $this->assertNotNull($foto);
        Storage::disk('public')->assertExists($foto);
    }

    /**
     * Berkas PHP yang diberi nama .jpg harus ditolak. Inilah bedanya
     * `mimetypes` (membaca isi) dari `mimes` (mempercayai nama).
     */
    public function test_berkas_bukan_gambar_ditolak_walau_berekstensi_gambar(): void
    {
        Storage::fake('public');
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        $palsu = UploadedFile::fake()->createWithContent(
            'foto.jpg',
            '<?php echo "bukan gambar"; ?>',
        );

        Livewire::test(CreateRiwayatGuruBesar::class)
            ->fillForm([
                'nama' => 'Nama Uji',
                'tahun_mulai' => 1980,
                'urutan' => 0,
                'foto' => $palsu,
            ])
            ->call('create')
            ->assertHasFormErrors(['foto']);

        $this->assertSame(0, RiwayatGuruBesar::count());
    }

    // --- B-11: tidak ada sinkronisasi dengan jabatan -------------------------

    /**
     * Menambah riwayat tidak boleh menyentuh tabel `jabatan`, dan sebaliknya.
     * Keduanya sengaja berdiri sendiri.
     */
    public function test_riwayat_tidak_menyentuh_tabel_jabatan(): void
    {
        $this->actingAs($this->penggunaDengan(['is_guru_besar']));

        $jabatanSebelum = Jabatan::count();

        Livewire::test(CreateRiwayatGuruBesar::class)
            ->fillForm(['nama' => 'Nama Uji', 'tahun_mulai' => 1980, 'urutan' => 0])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame($jabatanSebelum, Jabatan::count());

        $riwayat = RiwayatGuruBesar::sole();

        Livewire::test(EditRiwayatGuruBesar::class, ['record' => $riwayat->getRouteKey()])
            ->callAction('delete');

        $this->assertSame($jabatanSebelum, Jabatan::count());
    }

    // --- B-10: audit ---------------------------------------------------------

    public function test_membuat_mengubah_dan_menghapus_tercatat_di_audit(): void
    {
        $pengurus = $this->penggunaDengan(['is_guru_besar']);
        $this->actingAs($pengurus);

        Livewire::test(CreateRiwayatGuruBesar::class)
            ->fillForm(['nama' => 'Nama Awal', 'tahun_mulai' => 1980, 'urutan' => 0])
            ->call('create')
            ->assertHasNoFormErrors();

        $riwayat = RiwayatGuruBesar::sole();

        Livewire::test(EditRiwayatGuruBesar::class, ['record' => $riwayat->getRouteKey()])
            ->fillForm(['nama' => 'Nama Terkoreksi'])
            ->call('save')
            ->assertHasNoFormErrors();

        Livewire::test(EditRiwayatGuruBesar::class, ['record' => $riwayat->getRouteKey()])
            ->callAction('delete');

        $baris = AuditLog::query()
            ->where('subject_type', RiwayatGuruBesar::class)
            ->orderBy('id')
            ->get();

        $this->assertSame(['dibuat', 'diubah', 'dihapus'], $baris->pluck('aksi')->all());
        $this->assertSame([$pengurus->id, $pengurus->id, $pengurus->id], $baris->pluck('actor_id')->all());
        $this->assertSame('Nama Awal', $baris[1]->before['nama']);
        $this->assertSame('Nama Terkoreksi', $baris[1]->after['nama']);
    }
}
