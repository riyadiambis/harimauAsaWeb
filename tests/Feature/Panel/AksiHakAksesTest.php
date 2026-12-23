<?php

namespace Tests\Feature\Panel;

use App\Filament\Resources\Anggota\AnggotaResource;
use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\AuditLog;
use App\Models\Member;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

/**
 * B-6: hak akses diubah Admin, dan HANYA Admin.
 *
 * Berbeda dari B-2, B-5, dan A-7 yang berada di resource yang sama: Guru Besar
 * dan Sekben tidak punya andil di sini sama sekali.
 *
 * Dua pagar B-14 hidup di model, jadi yang diuji di berkas ini adalah apakah
 * penolakannya sampai ke layar pengurus sebagai kalimat — bukan sebagai
 * halaman galat.
 */
class AksiHakAksesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, string>  $bendera
     */
    private function penggunaDengan(array $bendera): User
    {
        // Lewat Member: pengurus juga punya baris di tabel anggota, dan
        // beberapa kasus B-14 menargetkan baris pengurus itu sendiri.
        $user = Member::factory()->aktif()->create()->user;

        foreach ($bendera as $b) {
            $user->{$b} = true;
        }

        $user->save();

        return $user->fresh();
    }

    private function aksi(Member $record): TestAction
    {
        return TestAction::make('ubahHakAkses')->table($record);
    }

    /**
     * @return array<string, bool>
     */
    private function bendera(bool $editor = false, bool $guruBesar = false, bool $sekben = false, bool $admin = false): array
    {
        return [
            'is_editor' => $editor,
            'is_guru_besar' => $guruBesar,
            'is_sekben' => $sekben,
            'is_admin' => $admin,
        ];
    }

    /** Isi notifikasi, dibaca dari komponen yang dirender Filament sendiri. */
    private function notifikasiTerender(): string
    {
        app(NotificationMailbox::class)->flush();

        return Livewire::test(Notifications::class)->call('pullNotifications')->html();
    }

    // --- Siapa yang boleh (B-6) ----------------------------------------------

    public function test_admin_melihat_aksi_hak_akses(): void
    {
        $this->actingAs($this->penggunaDengan(['is_admin']));
        $anggota = Member::factory()->create();

        Livewire::test(ListAnggota::class)
            ->assertActionVisible($this->aksi($anggota));
    }

    /** B-6 menyebut Admin saja. Pemegang B-2/B-4/B-5 pun tidak. */
    #[TestWith(['is_guru_besar'])]
    #[TestWith(['is_sekben'])]
    #[TestWith(['is_editor'])]
    public function test_selain_admin_tidak_melihat_aksi_hak_akses(string $bendera): void
    {
        $this->actingAs($this->penggunaDengan([$bendera]));
        $anggota = Member::factory()->create();

        Livewire::test(ListAnggota::class)
            ->assertActionHidden($this->aksi($anggota));
    }

    /**
     * Bukan cuma "tidak bisa dipanggil" — tombolnya tidak boleh terender.
     *
     * TestAction menempelkan record secara eksplisit, jadi ia bisa lolos
     * walaupun tampilannya salah. Ini memeriksa HTML halaman sungguhan.
     */
    public function test_halaman_guru_besar_tidak_memuat_tombol_hak_akses(): void
    {
        $guruBesar = $this->penggunaDengan(['is_guru_besar']);
        Member::factory()->count(2)->aktif()->create();

        $html = $this->actingAs($guruBesar)
            ->get(AnggotaResource::getUrl('index'))
            ->getContent();

        $this->assertSame(0, preg_match_all('/>\s*Hak akses\s*</', $html));
    }

    public function test_halaman_admin_memuat_tombol_hak_akses_di_tiap_baris(): void
    {
        $admin = $this->penggunaDengan(['is_admin']);
        Member::factory()->count(2)->aktif()->create();

        $html = $this->actingAs($admin)
            ->get(AnggotaResource::getUrl('index'))
            ->getContent();

        $jumlahBaris = Member::count();

        $this->assertSame($jumlahBaris, preg_match_all('/>\s*Hak akses\s*</', $html));
    }

    // --- Empat kolom yang boleh diubah ---------------------------------------

    public function test_keempat_kolom_tersimpan(): void
    {
        $this->actingAs($this->penggunaDengan(['is_admin']));
        $anggota = Member::factory()->aktif()->create();

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), $this->bendera(
                editor: true, guruBesar: true, sekben: true,
            ));

        $target = $anggota->user->fresh();

        $this->assertTrue($target->is_editor);
        $this->assertTrue($target->is_guru_besar);
        $this->assertTrue($target->is_sekben);
        $this->assertFalse($target->is_admin);
    }

    public function test_hak_akses_bisa_dicabut_lagi(): void
    {
        $this->actingAs($this->penggunaDengan(['is_admin']));
        $anggota = Member::factory()->aktif()->create();
        $anggota->user->forceFill(['is_editor' => true, 'is_sekben' => true])->save();

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), $this->bendera());

        $target = $anggota->user->fresh();

        $this->assertFalse($target->is_editor);
        $this->assertFalse($target->is_sekben);
        $this->assertFalse($target->punyaHakAkses());
    }

    /** Form terisi keadaan sekarang, bukan kosong. */
    public function test_form_terisi_hak_akses_yang_berlaku(): void
    {
        $this->actingAs($this->penggunaDengan(['is_admin']));
        $anggota = Member::factory()->aktif()->create();
        $anggota->user->forceFill(['is_guru_besar' => true])->save();

        Livewire::test(ListAnggota::class)
            ->mountAction($this->aksi($anggota))
            ->assertSchemaStateSet([
                'is_editor' => false,
                'is_guru_besar' => true,
                'is_sekben' => false,
                'is_admin' => false,
            ]);
    }

    // --- B-14a: mencabut hak admin sendiri -----------------------------------

    public function test_admin_tidak_bisa_mencabut_hak_adminnya_sendiri(): void
    {
        $admin = $this->penggunaDengan(['is_admin']);

        // Admin cadangan supaya penolakannya benar-benar B-14a, bukan
        // tersamar sebagai B-14b (admin terakhir).
        $this->penggunaDengan(['is_admin']);

        $this->actingAs($admin);

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($admin->member), $this->bendera());

        $this->assertTrue($admin->fresh()->is_admin, 'hak admin sendiri ikut tercabut');
    }

    /** Penolakannya harus terbaca pengurus, bukan exception mentah. */
    public function test_penolakan_cabut_sendiri_muncul_sebagai_kalimat_di_html(): void
    {
        $admin = $this->penggunaDengan(['is_admin']);
        $this->penggunaDengan(['is_admin']);

        $this->actingAs($admin);

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($admin->member), $this->bendera());

        $html = $this->notifikasiTerender();

        $this->assertStringContainsString('Hak akses tidak jadi diubah', $html);
        $this->assertStringContainsString('Hak admin tidak bisa dicabut sendiri', $html);
    }

    // --- B-14b: admin terakhir -----------------------------------------------

    /**
     * B-14b TIDAK bisa dipicu lewat aksi ini, dan itu memang begitu adanya.
     *
     * Yang boleh memakai aksi ini cuma Admin (B-6). Jadi kalau targetnya admin
     * lain, admin selalu ada dua — target bukan yang terakhir. Kalau targetnya
     * diri sendiri, B-14a lebih dulu menahan. Pagar B-14b tetap perlu untuk
     * jalur non-panel (tinker, perintah artisan), dan itu diuji di
     * PagarAdminTest.
     */
    public function test_admin_terakhir_mencabut_haknya_sendiri_ditahan_b14a(): void
    {
        $adminTerakhir = $this->penggunaDengan(['is_admin']);
        $this->actingAs($adminTerakhir);

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($adminTerakhir->member), $this->bendera());

        $html = $this->notifikasiTerender();

        $this->assertStringContainsString('Hak akses tidak jadi diubah', $html);
        $this->assertStringContainsString('Hak admin tidak bisa dicabut sendiri', $html);
        $this->assertTrue($adminTerakhir->fresh()->is_admin, 'admin terakhir ikut tercabut');
    }

    /** Mencabut hak admin orang lain tetap boleh selama masih ada admin lain. */
    public function test_admin_bisa_mencabut_hak_admin_orang_lain(): void
    {
        $admin = $this->penggunaDengan(['is_admin']);
        $rekan = $this->penggunaDengan(['is_admin']);

        $this->actingAs($admin);

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($rekan->member), $this->bendera());

        $this->assertFalse($rekan->fresh()->is_admin);
        $this->assertTrue($admin->fresh()->is_admin);
    }

    // --- B-10: audit ---------------------------------------------------------

    public function test_perubahan_hak_akses_tertulis_di_audit(): void
    {
        $admin = $this->penggunaDengan(['is_admin']);
        $this->actingAs($admin);

        $anggota = Member::factory()->aktif()->create();

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($anggota), $this->bendera(sekben: true));

        $baris = AuditLog::query()
            ->where('subject_type', User::class)
            ->where('subject_id', $anggota->user_id)
            ->latest('id')
            ->first();

        $this->assertNotNull($baris, 'perubahan hak akses tidak tercatat');
        $this->assertSame($admin->id, $baris->actor_id);
        $this->assertFalse($baris->before['is_sekben']);
        $this->assertTrue($baris->after['is_sekben']);
    }

    /** Penolakan B-14 tidak boleh meninggalkan jejak seolah perubahan terjadi. */
    public function test_penolakan_tidak_menulis_audit(): void
    {
        $admin = $this->penggunaDengan(['is_admin']);
        $this->penggunaDengan(['is_admin']);
        $this->actingAs($admin);

        $sebelum = AuditLog::count();

        Livewire::test(ListAnggota::class)
            ->callAction($this->aksi($admin->member), $this->bendera());

        $this->assertSame($sebelum, AuditLog::count());
    }
}
