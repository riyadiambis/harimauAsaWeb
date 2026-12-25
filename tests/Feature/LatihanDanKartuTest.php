<?php

namespace Tests\Feature;

use App\Filament\Pages\Absensi;
use App\Filament\Pages\Dasbor;
use App\Filament\Pages\PindaiHadir;
use App\Filament\Pages\RekapLatihan;
use App\Filament\Resources\Anggota\Pages\ListAnggota;
use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use App\Support\KodeLangsung;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** BR-42, BR-43, BR-44. */
class LatihanDanKartuTest extends TestCase
{
    use RefreshDatabase;

    private function pengurus(string $bendera = 'is_sekben'): User
    {
        $user = User::factory()->create();
        $user->{$bendera} = true;
        $user->save();

        return $user->fresh();
    }

    private function anggota(?Ranting $ranting = null, array $isi = []): Member
    {
        return Member::factory()->create(['status' => 'aktif', 'tanggal_gabung' => today()->subYear(), 'ranting_id' => $ranting?->id, ...$isi])->fresh();
    }

    public function test_absensi_disimpan_diperbaiki_dan_dibuka_lagi(): void
    {
        $r = Ranting::factory()->create();
        [$a, $b, $lain] = [$this->anggota($r), $this->anggota($r), $this->anggota(Ranting::factory()->create())];
        $this->actingAs($this->pengurus());

        $hal = Livewire::test(Absensi::class)->set('ranting', $r->id)
            ->assertSee($a->user->nama)->assertDontSee($lain->user->nama)
            ->set('catatan', 'Jurus satu')
            ->set('status', [$a->id => 'hadir', $b->id => 'ngawur', $lain->id => 'hadir'])->call('simpan');

        // Orang ranting lain dan pilihan ngawur tidak ikut.
        $this->assertSame([[$a->id, 'hadir']], Kehadiran::get()->map(fn ($k) => [$k->member_id, $k->status])->all());

        $hal->set('status', [$a->id => 'izin', $b->id => 'hadir'])->call('simpan');
        $this->assertDatabaseCount('latihan', 1);
        $this->assertDatabaseHas('kehadiran', ['member_id' => $a->id, 'status' => 'izin']);

        $hal->set('tanggal', today()->subDay()->toDateString())->assertSet('status', [])->assertSet('sudahAda', false)
            ->call('buka', Latihan::first()->id)->assertSet('catatan', 'Jurus satu')->assertSet('sudahAda', true)
            ->set('tanggal', today()->addWeek()->toDateString())->assertSet('tanggal', today()->toDateString())
            ->set('tanggal', 'ngawur')->assertSet('tanggal', today()->toDateString());

        $hal->call('hapus', Latihan::first()->id);
        $this->assertDatabaseCount('kehadiran', 0);
    }

    public function test_hanya_guru_besar_dan_sekben_yang_mengisi_absensi(): void
    {
        foreach (['is_guru_besar' => 200, 'is_sekben' => 200, 'is_admin' => 403, 'is_editor' => 403] as $bendera => $kode) {
            $user = $this->pengurus($bendera);
            Member::factory()->create(['user_id' => $user->id, 'status' => 'aktif']);
            $this->actingAs($user->fresh())->get('/admin/absensi')->assertStatus($kode);
        }
    }

    public function test_anggota_hanya_melihat_catatannya_sendiri(): void
    {
        $r = Ranting::factory()->create();
        [$a, $b] = [$this->anggota($r), $this->anggota($r)];
        $l = Latihan::create(['ranting_id' => $r->id, 'tanggal' => today(), 'catatan' => 'Latihan napas']);
        $l->kehadiran()->create(['member_id' => $a->id, 'status' => 'hadir']);

        $this->actingAs($a->user)->get('/latihan')->assertOk()->assertSee('Hadir 1 dari 1 latihan')->assertSee('Latihan napas');
        $this->actingAs($b->user)->get('/latihan')->assertOk()->assertSee('Belum ada catatan')->assertDontSee('Latihan napas');

        // Ranting dihapus, catatannya tetap terbaca.
        $l->update(['catatan' => null]);
        $r->delete();
        $this->actingAs($a->user->fresh())->get('/latihan')->assertOk()->assertSee('Hadir 1 dari 1 latihan');
    }

    public function test_ganti_sabuk_mencatat_tanggalnya_dan_salah_tekan_tidak_membekas(): void
    {
        $m = $this->anggota(null, ['tingkatan' => 'hitam_polos']);
        $this->travelTo('2027-02-01 10:00');
        $m->update(['tingkatan' => 'putih_warga_3']);
        $m->update(['tingkatan' => 'kuning']);
        $this->assertSame(['kuning'], $m->riwayatSabuk()->pluck('tingkatan')->all());

        $this->travelTo('2027-08-01 10:00');
        $m->update(['tingkatan' => 'oren']);
        $this->actingAs($m->user)->get('/profil-saya')->assertSeeInOrder(['Kuning', 'Sejak 1 Februari 2027', 'Oren, sekarang', 'Sejak 1 Agustus 2027']);
    }

    public function test_pengurus_membetulkan_riwayat_sabuk(): void
    {
        $m = $this->anggota(null, ['tingkatan' => 'kuning']);
        $aksi = TestAction::make('riwayatSabuk')->table($m);

        $this->actingAs($this->pengurus('is_admin'));
        Livewire::test(ListAnggota::class)->assertActionHidden($aksi);

        $this->actingAs($this->pengurus());
        Livewire::test(ListAnggota::class)->callAction($aksi, ['riwayat' => [
            ['tingkatan' => 'hitam_polos', 'tanggal' => '2024-01-05'], ['tingkatan' => 'kuning', 'tanggal' => '2025-03-10'],
        ]])->assertHasNoActionErrors();
        $this->assertSame('2025-03-10', $m->riwayatSabuk()->where('tingkatan', 'kuning')->first()->tanggal->toDateString());

        Livewire::test(ListAnggota::class)->callAction($aksi, ['riwayat' => [['tingkatan' => 'kuning', 'tanggal' => today()->addDay()->toDateString()]]])->assertHasActionErrors();
        $this->assertSame(2, $m->riwayatSabuk()->count());
    }

    public function test_kartu_berlaku_selama_aktif_dan_kodenya_bisa_diganti(): void
    {
        $m = $this->anggota(null, ['tingkatan' => 'merah_warga_1', 'tingkat_keanggotaan' => 'warga', 'no_warga' => '00000912']);
        $m->user->update(['no_hp' => '081234567890']);
        $this->actingAs($m->user)->get('/kartu')->assertOk()->assertSee('00000912')->assertSee('data:image/svg+xml', false);
        $lama = $m->fresh()->kode_kartu;
        $this->assertSame(32, strlen($lama));

        auth()->logout();
        $this->get("/kartu/{$lama}")->assertOk()->assertSee('belum disahkan')->assertSee($m->user->nama)
            ->assertDontSee('081234567890')->assertDontSee($m->user->username)->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->actingAs($m->user->fresh())->post('/kartu')->assertRedirect('/kartu');
        $this->get("/kartu/{$lama}")->assertNotFound()->assertSee('QR tidak berlaku');

        $baru = $m->fresh()->kode_kartu;
        $m->fresh()->update(['status' => 'alumni']);
        auth()->logout();
        $this->get("/kartu/{$baru}")->assertNotFound()->assertDontSee($m->user->nama);
        $this->get('/kartu/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/kartu')->assertRedirect('/masuk');
    }

    public function test_data_contoh_aman_diulang_dan_hilang_bersama_akun_uji(): void
    {
        $this->seed();
        $this->artisan('db:seed', ['--class' => 'ContohLatihanSeeder', '--force' => true])->assertSuccessful();
        $jumlah = Kehadiran::count();
        $this->assertGreaterThan(30, $jumlah);
        $this->artisan('db:seed', ['--class' => 'ContohLatihanSeeder', '--force' => true]);
        $this->assertSame($jumlah, Kehadiran::count());

        $admin = User::factory()->create(['username' => 'adminasli']);
        $admin->is_admin = true;
        $admin->save();
        $this->anggota(null, ['user_id' => $admin->id]);
        $this->artisan('akun-uji:hapus', ['--ya' => true])->assertSuccessful();
        $this->assertDatabaseCount('latihan', 0);
        $this->assertDatabaseCount('riwayat_sabuk', 0);
    }

    public function test_pelatih_memindai_beruntun_di_rantingnya(): void
    {
        [$r, $lain] = Ranting::factory()->count(2)->create();
        $pelatih = $this->anggota($r)->user;
        $pelatih->forceFill(['hak' => ['absensi']])->save();
        [$siswa, $tamu, $tanpaHp] = [$this->anggota($r), $this->anggota($lain, ['tingkatan' => 'merah_warga_1', 'tingkat_keanggotaan' => 'warga', 'no_warga' => '00000912']), $this->anggota($r)];

        $this->actingAs($this->anggota($r)->user)->get('/admin/pindai')->assertForbidden();
        $this->actingAs($pelatih->fresh())->get('/admin/pindai')->assertOk()->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(), payment=()')->assertDontSee($lain->nama);
        $this->get('/')->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $hal = Livewire::test(PindaiHadir::class)->assertSet('ranting', $r->id)->assertSee('Hadir hari ini: 0');
        $baca = fn (string $isi): array => $hal->instance()->catat($isi);
        $qr = KodeLangsung::alamat($siswa);
        $this->assertSame(['hasil' => 'baru', 'nama' => $siswa->user->nama, 'ket' => ''], $baca($qr));
        $this->assertSame('sudah', $baca($qr)['hasil']);
        $this->assertSame("Tamu dari {$lain->nama}", $baca(route('kartu.periksa', $tamu->kodeKartu()))['ket']);
        $this->assertSame('gagal', $baca('https://contoh.id/x')['hasil']);
        $this->assertSame('gagal', $baca(route('kartu.periksa', str_repeat('a', 32)))['hasil']);
        // Siswa tidak bisa menitipkan gambar QR-nya.
        $this->assertSame('gagal', $baca(route('kartu.periksa', $siswa->kode_kartu))['hasil']);
        $this->travel(2)->minutes();
        $this->assertSame('gagal', $baca($qr)['hasil']);

        $hal->call('tandai', $tanpaHp->id)->assertSee('Hadir hari ini: 3');
        $hal->call('batalkan', $tamu->id)->assertSee('Hadir hari ini: 2')->assertDontSee($tamu->user->nama);
        $this->assertSame([$r->id], Latihan::pluck('ranting_id')->all());

        // Ranting yang dipaksakan dari browser ditolak.
        $hal->set('ranting', $lain->id)->assertSet('ranting', $r->id);
        $hal->instance()->ranting = $lain->id;
        $this->assertThrows(fn () => $baca($qr), HttpException::class);
    }

    public function test_batal_terakhir_tidak_meninggalkan_latihan_kosong(): void
    {
        $r = Ranting::factory()->create();
        $m = $this->anggota($r);
        $this->actingAs($this->pengurus());
        Livewire::test(PindaiHadir::class)->set('ranting', $r->id)->call('tandai', $m->id)->call('batalkan', $m->id);
        $this->assertSame(0, Latihan::count());
    }

    public function test_rekap_bulanan_menghitung_sejak_bergabung(): void
    {
        $this->travelTo('2026-12-25 10:00');
        $r = Ranting::factory()->create();
        [$lama, $baru] = [$this->anggota($r, ['tanggal_gabung' => '2025-01-01']), $this->anggota($r, ['tanggal_gabung' => '2026-12-10'])];

        foreach (['2026-11-30', '2026-12-05', '2026-12-12', '2026-12-19'] as $i => $tanggal) {
            $l = Latihan::create(['ranting_id' => $r->id, 'tanggal' => $tanggal]);
            $l->kehadiran()->create(['member_id' => $lama->id, 'status' => $i === 3 ? 'izin' : 'hadir']);
            $i >= 2 && $l->kehadiran()->create(['member_id' => $baru->id, 'status' => 'hadir']);
        }

        $this->actingAs($this->pengurus());
        Livewire::test(RekapLatihan::class)->set('ranting', $r->id)->assertSee('3 kali latihan')
            ->assertViewHas('orang', fn ($o): bool => $o->firstWhere('nama', $lama->user->nama)['hadir'] === 2 && $o->firstWhere('nama', $lama->user->nama)['jumlah'] === 3
                && $o->firstWhere('nama', $baru->user->nama)['jumlah'] === 2)
            ->set('bulan', '2026-11')->assertSee('1 kali latihan')
            ->set('bulan', 'ngawur')->assertSet('bulan', '2026-12');
    }

    public function test_asal_catatan_hadir_tersimpan_dan_pindaian_tidak_tertimpa(): void
    {
        $r = Ranting::factory()->create();
        [$siswa, $warga, $manual] = [$this->anggota($r), $this->anggota($r, ['tingkatan' => 'merah_warga_1', 'tingkat_keanggotaan' => 'warga', 'no_warga' => '00000912']), $this->anggota($r)];
        $pelatih = $this->pengurus();
        $this->actingAs($pelatih);
        $hal = Livewire::test(PindaiHadir::class)->set('ranting', $r->id);
        $hal->call('tandai', $siswa->id)->call('tandai', $manual->id);
        $hal->instance()->catat(KodeLangsung::alamat($siswa));
        $hal->instance()->catat(route('kartu.periksa', $warga->kodeKartu()));
        $cara = fn (): array => Kehadiran::orderBy('member_id')->pluck('cara', 'member_id')->all();
        $this->assertSame([$siswa->id => 'qr', $warga->id => 'kartu', $manual->id => 'manual'], $cara());

        // Menyimpan dari Absensi tanpa mengganti apa pun tidak menghapus hasil pindaian.
        Livewire::test(Absensi::class)->set('ranting', $r->id)->assertSee('Dipindai, '.$pelatih->nama)->call('simpan');
        $this->assertSame([$siswa->id => 'qr', $warga->id => 'kartu', $manual->id => 'manual'], $cara());
        $this->assertDatabaseMissing('audit_logs', ['aksi' => 'hadir_diubah']);

        Livewire::test(Absensi::class)->set('ranting', $r->id)->set("status.{$siswa->id}", 'izin')->call('simpan');
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hadir_diubah', 'actor_id' => $pelatih->id]);
        Livewire::test(RekapLatihan::class)->set('ranting', $r->id)->assertSee('1 ditandai manual')->assertSee('1 dari kartu cetakan');
    }

    public function test_absensi_lewat_seminggu_terkunci(): void
    {
        $r = Ranting::factory()->create();
        $m = $this->anggota($r);
        $l = Latihan::create(['ranting_id' => $r->id, 'tanggal' => today()->subDays(8)]);
        $l->kehadiran()->create(['member_id' => $m->id, 'status' => 'tidak']);
        $pelatih = $this->anggota($r)->user;
        $pelatih->forceFill(['hak' => ['absensi']])->save();

        $this->actingAs($pelatih->fresh());
        Livewire::test(Absensi::class)->call('buka', $l->id)->assertSee('sudah terkunci')->set("status.{$m->id}", 'hadir')->set('alasan', 'coba coba')->call('simpan')->call('hapus', $l->id);
        $this->assertSame('tidak', $l->kehadiran()->first()->status);

        $this->actingAs($this->pengurus('is_guru_besar'));
        $hal = Livewire::test(Absensi::class)->call('buka', $l->id)->set("status.{$m->id}", 'hadir')->call('simpan');
        $this->assertSame('tidak', $l->kehadiran()->first()->status);
        $hal->set('alasan', 'Salah tanda, ada fotonya')->call('simpan');
        $this->assertSame('hadir', $l->kehadiran()->first()->status);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hadir_diubah', 'alasan' => 'Salah tanda, ada fotonya']);
        $hal->call('hapus', $l->id);
        $this->assertDatabaseCount('latihan', 1);
        $hal->set('alasan', 'Tanggalnya keliru')->call('hapus', $l->id);
        $this->assertDatabaseCount('latihan', 0);
        $this->assertDatabaseHas('audit_logs', ['aksi' => 'hadir_dihapus', 'alasan' => 'Tanggalnya keliru']);

        // Tepat tujuh hari masih terbuka.
        $this->assertFalse(Latihan::tanggalTerkunci(today()->subDays(7)));
    }

    public function test_orangnya_bisa_membantah_catatan_hadirnya(): void
    {
        [$r, $lain] = Ranting::factory()->count(2)->create();
        [$a, $b] = [$this->anggota($r), $this->anggota($r)];
        $l = Latihan::create(['ranting_id' => $r->id, 'tanggal' => today()->subDay()]);
        $l->kehadiran()->create(['member_id' => $a->id, 'status' => 'tidak']);
        $jauh = Latihan::create(['ranting_id' => $lain->id, 'tanggal' => today()]);
        $kirim = fn (Member $m, Latihan $l) => $this->actingAs($m->user->fresh())->post(route('latihan.keberatan', $l), ['keberatan' => 'Aku datang']);

        $this->actingAs($a->user)->get('/latihan')->assertSee('Catatan ini salah');
        $kirim($a, $l)->assertRedirect('/latihan');
        $this->get('/latihan')->assertSee('Menunggu pelatih')->assertDontSee('Catatan ini salah');
        $kirim($a, $l)->assertSessionHas('galat');
        $kirim($a, $jauh)->assertNotFound();
        $this->post(route('latihan.keberatan', $l), ['keberatan' => ''])->assertSessionHasErrors('keberatan');

        // Yang belum ditandai sama sekali.
        $this->actingAs($b->user)->get('/latihan')->assertSee('Latihan yang belum menandaimu');
        $kirim($b, $l)->assertRedirect('/latihan');

        $this->actingAs($this->pengurus());
        Livewire::test(Dasbor::class)->assertViewHas('tugas', fn (array $t): bool => collect($t)->firstWhere('judul', 'catatan hadir dibantah orangnya')['jumlah'] === 2);
        Livewire::test(Absensi::class)->call('buka', $l->id)->assertSee('Aku datang')
            ->set("status.{$a->id}", 'hadir')->call('simpan')->call('tutupKeberatan', $b->id)->assertDontSee('Aku datang');
        $this->assertSame([true, true], Kehadiran::get()->map(fn (Kehadiran $k): bool => $k->keberatan !== null && ! $k->dibantah())->all());
        $this->actingAs($a->user->fresh())->get('/latihan')->assertSee('Sudah diperiksa pelatih');

        $lama = Latihan::create(['ranting_id' => $r->id, 'tanggal' => today()->subDays(9)]);
        $kirim($a, $lama)->assertSessionHas('galat');
    }
}
