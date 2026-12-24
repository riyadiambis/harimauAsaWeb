<?php

namespace Tests\Feature\Panel;

use App\Filament\Pages\Pengaturan;
use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Filament\Resources\BukuKas\Pages\ListBukuKas;
use App\Filament\Resources\KategoriMateri\Pages\ListKategoriMateri;
use App\Filament\Resources\Materi\Pages\ListMateri;
use App\Filament\Resources\RiwayatPerubahan\Pages\ListRiwayatPerubahan;
use App\Filament\Resources\Tagihan\Pages\ListTagihan;
use App\Filament\Resources\Verifikasi\Pages\ListVerifikasi;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\KategoriMateri;
use App\Models\Materi;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Kas\Pembayaran;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * Halaman panel untuk Admin, Guru Besar, dan Sekben Umum: siapa boleh membuka
 * apa, dan apakah tombolnya benar-benar mengerjakan yang tertulis.
 */
class PanelPengurusTest extends TestCase
{
    use RefreshDatabase;

    private function pengurus(string ...$bendera): User
    {
        $user = User::factory()->create();
        $user->forceFill(array_fill_keys($bendera, true))->save();
        Member::factory()->aktif()->create(['user_id' => $user->id]);

        return $user->fresh();
    }

    private function tagihan(int $denda = 0): Invoice
    {
        $invoice = Invoice::factory()->create();
        InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'nominal' => 5000]);

        for ($i = 1; $i <= $denda; $i++) {
            InvoiceItem::factory()->create(['invoice_id' => $invoice->id, 'tipe' => 'denda', 'nominal' => 1000, 'urutan_denda' => $i]);
        }

        return $invoice->fresh();
    }

    // --- Pintu tiap halaman --------------------------------------------------------

    /**
     * @return iterable<string, array{0: string, 1: string, 2: int}>
     */
    public static function pintu(): iterable
    {
        $izin = [
            '/admin' => ['is_admin', 'is_guru_besar', 'is_sekben', 'is_editor'],
            '/admin/verifikasi' => ['is_sekben'],
            '/admin/buku-kas' => ['is_sekben', 'is_guru_besar'],
            '/admin/materi' => ['is_sekben', 'is_guru_besar', 'is_admin'],
            '/admin/kategori-materi' => ['is_sekben', 'is_guru_besar', 'is_admin'],
            '/admin/pengaturan' => ['is_admin'],
            '/admin/riwayat-perubahan' => ['is_admin'],
        ];

        foreach ($izin as $alamat => $boleh) {
            foreach (['is_admin', 'is_guru_besar', 'is_sekben', 'is_editor'] as $bendera) {
                yield "{$alamat} {$bendera}" => [$alamat, $bendera, in_array($bendera, $boleh, true) ? 200 : 403];
            }
        }
    }

    #[DataProvider('pintu')]
    public function test_pintu_halaman(string $alamat, string $bendera, int $status): void
    {
        $this->actingAs($this->pengurus($bendera))->get($alamat)->assertStatus($status);
    }

    // --- Guru Besar: menolak pendaftar (B-18) -----------------------------------------

    #[TestWith(['is_guru_besar', true])]
    #[TestWith(['is_sekben', true])]
    #[TestWith(['is_admin', false])]
    #[TestWith(['is_editor', false])]
    public function test_siapa_yang_bisa_menolak_pendaftar(string $bendera, bool $boleh): void
    {
        $this->actingAs($this->pengurus($bendera));
        $pending = Member::factory()->create();
        $uji = Livewire::test(ListAnggota::class);

        $boleh
            ? $uji->assertActionVisible(TestAction::make('tolak')->table($pending))
            : $uji->assertActionHidden(TestAction::make('tolak')->table($pending));
    }

    public function test_menolak_pendaftar_tidak_menerbitkan_nia(): void
    {
        $guru = $this->pengurus('is_guru_besar');
        $this->actingAs($guru);
        $pending = Member::factory()->create();

        Livewire::test(ListAnggota::class)
            ->callAction(TestAction::make('tolak')->table($pending), ['alasan' => ''])
            ->assertHasActionErrors(['alasan']);
        $this->assertSame('pending', $pending->fresh()->status);

        Livewire::test(ListAnggota::class)
            ->callAction(TestAction::make('tolak')->table($pending), ['alasan' => 'Bukan calon anggota'])
            ->assertHasNoActionErrors()
            ->assertActionHidden(TestAction::make('ubahStatus')->table($pending))
            ->assertActionHidden(TestAction::make('setujui')->table($pending));

        $pending->refresh();
        $this->assertSame('ditolak', $pending->status);
        $this->assertNull($pending->nia);

        $log = AuditLog::where('subject_type', Member::class)->where('subject_id', $pending->id)->sole();
        $this->assertSame('Bukan calon anggota', $log->alasan);
        $this->assertSame($guru->id, $log->actor_id);
    }

    public function test_yang_ditolak_tidak_bisa_masuk_dan_pesannya_jujur(): void
    {
        $user = User::factory()->create(['username' => 'ditolak1', 'password' => 'rahasia123']);
        Member::factory()->create(['user_id' => $user->id, 'status' => 'ditolak']);

        $this->post('/masuk', ['username' => 'ditolak1', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['username' => 'Pendaftaranmu belum bisa disetujui. Hubungi pengurus untuk menanyakan alasannya.']);
        $this->assertGuest();
    }

    // --- Guru Besar: materi -------------------------------------------------------------

    public function test_guru_besar_menambah_materi_dari_tautan_youtube(): void
    {
        $guru = $this->pengurus('is_guru_besar');
        $this->actingAs($guru);
        $kategori = KategoriMateri::factory()->create();

        Livewire::test(ListMateri::class)
            ->callAction('create', ['judul' => 'Langkah dasar', 'kategori_id' => $kategori->id, 'youtube_id' => 'https://contoh.com/video', 'urutan' => 1])
            ->assertHasActionErrors(['youtube_id']);

        Livewire::test(ListMateri::class)
            ->callAction('create', ['judul' => 'Langkah dasar', 'kategori_id' => $kategori->id, 'youtube_id' => 'https://youtu.be/dQw4w9WgXcQ?si=abc', 'urutan' => 1])
            ->assertHasNoActionErrors();

        $materi = Materi::sole();
        $this->assertSame(['dQw4w9WgXcQ', 'langkah-dasar', false, $guru->id], [$materi->youtube_id, $materi->slug, $materi->terbit, $materi->dibuat_oleh]);
    }

    #[TestWith(['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5', 'dQw4w9WgXcQ'])]
    #[TestWith(['https://www.youtube.com/watch?list=PL1&v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'])]
    #[TestWith(['m.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'])]
    #[TestWith(['dQw4w9WgXcQ', 'dQw4w9WgXcQ'])]
    #[TestWith(['https://youtube.com.jahat.id/watch?v=dQw4w9WgXcQ', null])]
    #[TestWith(['', null])]
    public function test_bentuk_tautan_youtube(string $tautan, ?string $id): void
    {
        $this->assertSame($id, Materi::idYoutube($tautan));
    }

    public function test_kategori_berisi_materi_tidak_bisa_dihapus(): void
    {
        $this->actingAs($this->pengurus('is_guru_besar'));
        $materi = Materi::factory()->create();

        Livewire::test(ListKategoriMateri::class)
            ->callAction(TestAction::make('hapus')->table($materi->kategori))
            ->assertNotified('Kategori ini tidak bisa dihapus');

        $this->assertModelExists($materi->kategori);
    }

    // --- Sekben: tagihan ------------------------------------------------------------------

    public function test_guru_besar_hanya_membaca_tagihan(): void
    {
        $this->actingAs($this->pengurus('is_guru_besar'));
        $tagihan = $this->tagihan(denda: 1);

        Livewire::test(ListTagihan::class)
            ->assertActionHidden(TestAction::make('catatPembayaran')->table($tagihan))
            ->assertActionHidden(TestAction::make('bebaskanDenda')->table($tagihan));
    }

    public function test_sekben_mencatat_tunai(): void
    {
        $this->actingAs($this->pengurus('is_sekben'));
        $tagihan = $this->tagihan();

        Livewire::test(ListTagihan::class)
            ->callAction(TestAction::make('catatPembayaran')->table($tagihan), ['metode' => 'tunai', 'catatan' => 'Saat latihan Sabtu'])
            ->assertHasNoActionErrors()
            ->assertActionHidden(TestAction::make('catatPembayaran')->table($tagihan));

        $this->assertSame('lunas', $tagihan->fresh()->status);
        $this->assertSame('Saat latihan Sabtu', $tagihan->payments()->sole()->catatan);
    }

    public function test_sekben_mengunggah_bukti_dari_whatsapp_ke_antrean(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengurus('is_sekben'));
        $tagihan = $this->tagihan();

        Livewire::test(ListTagihan::class)
            ->callAction(TestAction::make('catatPembayaran')->table($tagihan), [
                'metode' => 'transfer',
                'bukti' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertHasNoActionErrors();

        $bayar = $tagihan->payments()->sole();
        $this->assertSame('menunggu', $bayar->status);
        Storage::disk('local')->assertExists($bayar->bukti_path);
        $this->assertSame(hash('sha256', Storage::disk('local')->get($bayar->bukti_path)), $bayar->bukti_hash);
    }

    public function test_bukti_palsu_berekstensi_gambar_ditolak(): void
    {
        Storage::fake('local');
        $this->actingAs($this->pengurus('is_sekben'));
        $tagihan = $this->tagihan();

        Livewire::test(ListTagihan::class)
            ->callAction(TestAction::make('catatPembayaran')->table($tagihan), [
                'metode' => 'transfer',
                'bukti' => UploadedFile::fake()->createWithContent('bukti.png', '<?php echo 1;'),
            ])
            ->assertHasActionErrors();

        $this->assertSame(0, Payment::count());
    }

    public function test_sekben_membebaskan_denda(): void
    {
        $this->actingAs($this->pengurus('is_sekben'));
        $tagihan = $this->tagihan(denda: 2);
        $this->assertSame(7000, $tagihan->nominal_tagihan);

        Livewire::test(ListTagihan::class)
            ->callAction(TestAction::make('bebaskanDenda')->table($tagihan), ['alasan' => 'Baru sembuh'])
            ->assertHasNoActionErrors()
            ->assertActionHidden(TestAction::make('bebaskanDenda')->table($tagihan));

        $this->assertSame(5000, $tagihan->fresh()->nominal_tagihan);
    }

    // --- Sekben: verifikasi ------------------------------------------------------------------

    private function buktiMenunggu(): Payment
    {
        $tagihan = $this->tagihan();

        return app(Pembayaran::class)->ajukanTransfer($tagihan, 'bukti-bayar/a.png', str_repeat('a', 64), $tagihan->user);
    }

    public function test_sekben_menyetujui_dari_antrean(): void
    {
        $this->actingAs($this->pengurus('is_sekben'));
        $bayar = $this->buktiMenunggu();

        Livewire::test(ListVerifikasi::class)
            ->assertCanSeeTableRecords([$bayar])
            ->callAction(TestAction::make('periksa')->table($bayar), ['nominal_diterima' => 5000])
            ->assertHasNoActionErrors()
            ->assertNotified('Pembayaran disetujui')
            ->assertCanNotSeeTableRecords([$bayar]);

        $this->assertSame('lunas', $bayar->invoice->fresh()->status);
    }

    public function test_uang_kurang_muncul_sebagai_kalimat_bukan_galat(): void
    {
        $this->actingAs($this->pengurus('is_sekben'));
        $bayar = $this->buktiMenunggu();

        Livewire::test(ListVerifikasi::class)
            ->callAction(TestAction::make('periksa')->table($bayar), ['nominal_diterima' => 4000])
            ->assertNotified('Tidak jadi disimpan');

        $this->assertSame('menunggu', $bayar->fresh()->status);
    }

    public function test_sekben_menolak_dari_antrean(): void
    {
        $this->actingAs($this->pengurus('is_sekben'));
        $bayar = $this->buktiMenunggu();

        Livewire::test(ListVerifikasi::class)
            ->callAction(TestAction::make('tolak')->table($bayar), ['alasan' => 'Uangnya belum masuk'])
            ->assertHasNoActionErrors();

        $this->assertSame('ditolak', $bayar->fresh()->status);
    }

    // --- Sekben: buku kas ---------------------------------------------------------------------

    public function test_sekben_mencatat_dan_membatalkan_pengeluaran(): void
    {
        $guru = $this->pengurus('is_guru_besar');
        $this->actingAs($this->pengurus('is_sekben'));
        $isi = ['kategori' => 'pengeluaran', 'nominal' => 75000, 'tanggal' => today()->toDateString(), 'keterangan' => 'Beli matras'];

        Livewire::test(ListBukuKas::class)
            ->callAction('catat', $isi)
            ->assertHasActionErrors(['diketahui_oleh']);

        Livewire::test(ListBukuKas::class)
            ->callAction('catat', [...$isi, 'diketahui_oleh' => $guru->id])
            ->assertHasNoActionErrors();

        $catatan = MutasiKas::sole();
        $this->assertSame('keluar', $catatan->jenis);

        Livewire::test(ListBukuKas::class)
            ->callAction(TestAction::make('batalkan')->table($catatan), ['alasan' => 'Salah ketik'])
            ->assertHasNoActionErrors();

        $this->assertSoftDeleted($catatan);
        $this->assertTrue(AuditLog::where('aksi', 'dihapus')->where('alasan', 'Salah ketik')->exists());
    }

    public function test_guru_besar_membaca_buku_kas_tanpa_bisa_menulis(): void
    {
        $this->actingAs($this->pengurus('is_guru_besar'));
        $catatan = MutasiKas::factory()->create();

        Livewire::test(ListBukuKas::class)
            ->assertCanSeeTableRecords([$catatan])
            ->assertActionHidden('catat')
            ->assertActionHidden('cocokkan')
            ->assertActionHidden(TestAction::make('batalkan')->table($catatan));
    }

    public function test_mencocokkan_saldo_memberi_tahu_selisihnya(): void
    {
        $this->actingAs($this->pengurus('is_sekben'));
        MutasiKas::factory()->create(['nominal' => 50000]);

        Livewire::test(ListBukuKas::class)
            ->callAction('cocokkan', ['saldo' => 50000])->assertNotified('Saldonya cocok')
            ->callAction('cocokkan', ['saldo' => 48500])->assertNotified('Ada selisih Rp1.500');
    }

    // --- Admin ------------------------------------------------------------------------------------

    public function test_admin_mengubah_pengaturan_dan_tercatat(): void
    {
        $admin = $this->pengurus('is_admin');
        $this->actingAs($admin);

        Livewire::test(Pengaturan::class)
            ->assertSchemaStateSet(['nominal_iuran' => 5000, 'denda_aktif' => false])
            ->fillForm(['nominal_iuran' => 7000, 'denda_aktif' => true, 'kontak_pengurus' => '081234567890'])
            ->call('simpan')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan disimpan');

        $this->assertSame([7000, true, '081234567890'], array_map(Setting::nilai(...), ['nominal_iuran', 'denda_aktif', 'kontak_pengurus']));

        $log = AuditLog::where('aksi', 'pengaturan')->sole();
        $this->assertSame($admin->id, $log->actor_id);
        // Hanya yang berubah yang ditulis.
        $this->assertEqualsCanonicalizing(['nominal_iuran', 'denda_aktif', 'kontak_pengurus'], array_keys($log->after));
    }

    public function test_pengaturan_menolak_isian_ngawur(): void
    {
        $this->actingAs($this->pengurus('is_admin'));

        Livewire::test(Pengaturan::class)
            ->fillForm(['tanggal_buka' => 10, 'tanggal_tutup' => 5, 'denda_batas' => 9, 'kontak_pengurus' => 'halo', 'tingkat_wajib_iuran' => []])
            ->call('simpan')
            ->assertHasFormErrors(['tanggal_tutup', 'denda_batas', 'kontak_pengurus', 'tingkat_wajib_iuran']);

        $this->assertSame(0, Setting::count());
    }

    public function test_menyimpan_tanpa_perubahan_tidak_menulis_riwayat(): void
    {
        $this->actingAs($this->pengurus('is_admin'));

        Livewire::test(Pengaturan::class)->call('simpan')->assertHasNoFormErrors()->assertNotified('Tidak ada yang berubah');

        $this->assertSame(0, AuditLog::where('aksi', 'pengaturan')->count());
    }

    public function test_riwayat_perubahan_terbaca_manusia(): void
    {
        $admin = $this->pengurus('is_admin');
        $this->actingAs($admin);
        $anggota = Member::factory()->aktif()->create();
        $anggota->update(['tingkatan' => 'kuning']);
        Setting::simpan(['denda_aktif' => true]);
        $anggota->user->forceFill(['is_editor' => true])->save();

        $uji = Livewire::test(ListRiwayatPerubahan::class)
            ->assertSee('Anggota: '.$anggota->user->nama)
            ->assertSee('Sabuk: Hitam polos menjadi Kuning')
            ->assertSee('Denda menyala: tidak menjadi ya')
            ->assertSee('Hak akses: kosong menjadi Kabar, Galeri');

        $uji->mountAction(TestAction::make('rincian')->table(AuditLog::where('aksi', 'pengaturan')->sole()))
            ->assertSee('Denda menyala');
    }

    // --- Dasbor -----------------------------------------------------------------------------------

    public function test_dasbor_berisi_yang_bisa_dikerjakan_menurut_hak(): void
    {
        Member::factory()->create(['status' => 'pending']);

        $this->actingAs($this->pengurus('is_sekben'))->get('/admin')->assertOk()
            ->assertSee('pendaftar menunggu persetujuan')->assertSee('Dana kas sekarang')->assertSee('Catat uang masuk dan keluar')
            ->assertDontSee('Perubahan terakhir')->assertDontSee('Tulis artikel');

        // Guru Besar membaca kas, tetapi tidak ditawari mengubahnya.
        $this->actingAs($this->pengurus('is_guru_besar'))->get('/admin')->assertOk()
            ->assertSee('Dana kas sekarang')->assertSee('Jabatan, orangnya, dan masa jabatannya')->assertDontSee('Catat uang masuk dan keluar');

        $this->actingAs($this->pengurus('is_admin'))->get('/admin')->assertOk()
            ->assertSee('Perubahan terakhir')->assertSee('atur hak akses')->assertSee('Nomor WhatsApp pengurus belum diisi')
            ->assertDontSee('Dana kas sekarang')->assertDontSee('pendaftar menunggu');

        $this->actingAs($this->pengurus('is_editor'))->get('/admin')->assertOk()
            ->assertSee('Tulis artikel')->assertDontSee('Data anggota')->assertDontSee('Dana kas sekarang');
    }

    #[DataProvider('peranPengurus')]
    public function test_semua_tautan_dasbor_bisa_dibuka(string $bendera): void
    {
        $html = $this->actingAs($this->pengurus($bendera))->get('/admin')->assertSee('Lihat web')->getContent();
        preg_match_all('#href="(https?://[^"]+/admin/[^"]+)"#', $html, $cocok);
        $this->assertNotEmpty($cocok[1]);

        foreach (array_unique($cocok[1]) as $alamat) {
            $this->assertSame(200, $this->get(html_entity_decode($alamat))->status(), $alamat);
        }
    }

    /** @return array<int, array{string}> */
    public static function peranPengurus(): array
    {
        return [['is_sekben'], ['is_guru_besar'], ['is_admin'], ['is_editor']];
    }

    public function test_pengurus_masuk_langsung_ke_panel(): void
    {
        $user = $this->pengurus('is_sekben');
        $user->forceFill(['password' => 'perahu-hijau'])->save();

        $this->post('/masuk', ['username' => $user->username, 'password' => 'perahu-hijau'])->assertRedirect(url('/admin'));
    }

    /** Nota memuat nama toko dan rekening, jadi hanya yang boleh membaca buku kas. */
    public function test_nota_buku_kas_tersimpan_privat(): void
    {
        Storage::fake('local');
        $this->actingAs($sekben = $this->pengurus('is_sekben'));

        Livewire::test(ListBukuKas::class)
            ->callAction('catat', ['kategori' => 'donasi', 'nominal' => 50000, 'tanggal' => today()->toDateString(), 'keterangan' => 'Donasi', 'bukti_path' => UploadedFile::fake()->image('nota.png')])
            ->assertHasNoActionErrors();

        $mutasi = MutasiKas::sole();
        Storage::disk('local')->assertExists($mutasi->bukti_path);

        $this->get(route('kas.nota', $mutasi))->assertOk();
        $this->actingAs($this->pengurus('is_guru_besar'))->get(route('kas.nota', $mutasi))->assertOk();
        $this->actingAs($this->pengurus('is_admin'))->get(route('kas.nota', $mutasi))->assertForbidden();
    }
}
