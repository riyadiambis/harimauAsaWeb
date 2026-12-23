<?php

namespace Tests\Feature\Keanggotaan;

use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** BR-46 dan BR-47. */
class ImporAnggotaTest extends TestCase
{
    use RefreshDatabase;

    private const KEPALA = "nama,username,no_warga,tanggal_pengesahan,sabuk\n";

    private function impor(string $isi): array
    {
        $masuk = tempnam(sys_get_temp_dir(), 'imp');
        $keluar = $masuk.'.hasil';
        file_put_contents($masuk, self::KEPALA.$isi);
        $kode = $this->withoutMockingConsoleOutput()->artisan('anggota:impor', ['berkas' => $masuk, 'hasil' => $keluar]);

        return [$kode, is_file($keluar) ? file($keluar, FILE_IGNORE_NEW_LINES) : [], $keluar];
    }

    public function test_memasukkan_warga_beserta_sandi_sementara(): void
    {
        $lama = User::factory()->create(['nama' => 'Orang Lama', 'username' => 'oranglama', 'password' => 'Sandi-Sendiri-9']);
        Member::factory()->create(['user_id' => $lama->id, 'status' => 'pending', 'nia' => null]);

        [$kode, $hasil, $berkas] = $this->impor("Orang Baru,orangbaru,00000902,2024-10-20,merah_warga_1\nOrang Lama,oranglama,00000901,2024-10-20,putih_warga_3\n");
        $this->assertSame(0, $kode);
        $this->assertSame('0600', substr(sprintf('%o', fileperms($berkas)), -4));

        $baru = User::firstWhere('username', 'orangbaru');
        $this->assertTrue($baru->harus_ganti_sandi);
        $this->assertTrue(Hash::check(explode(';', $hasil[2])[2], $baru->password));
        $this->assertSame(['aktif', 'warga', '00000902', '2024-10-20'], [$baru->member->status, $baru->member->tingkat_keanggotaan, $baru->member->no_warga, substr((string) $baru->member->getRawOriginal('tanggal_naik_warga'), 0, 10)]);
        $this->assertSame(1, $baru->member->riwayatSabuk()->count());

        // Yang sudah punya akun: disetujui, sandinya tetap, nomornya menurut urutan pengesahan.
        $lama->refresh();
        $this->assertTrue(Hash::check('Sandi-Sendiri-9', $lama->password));
        $this->assertSame('2024-0001', $lama->member->nia);
        $this->assertSame('2024-0002', $baru->member->nia);
    }

    public function test_satu_baris_salah_membatalkan_semuanya(): void
    {
        User::factory()->create(['nama' => 'Orang Lain', 'username' => 'dipakai']);

        foreach (['Dua,dipakai,00000902,2024-10-20,kuning', 'Dua,duadua,902,2024-10-20,kuning', 'Dua,duadua,00000901,2024-10-20,kuning', 'Dua,duadua,00000902,20-10-2024,kuning', 'Dua,duadua,00000902,2024-10-20,ungu'] as $salah) {
            [$kode, $hasil] = $this->impor("Satu,satusatu,00000901,2024-10-20,kuning\n{$salah}\n");
            $this->assertSame([1, []], [$kode, $hasil]);
            $this->assertDatabaseCount('users', 1);
        }
    }

    public function test_kas_baru_ditagih_mulai_bulan_yang_ditentukan(): void
    {
        $jadwal = collect(app(Schedule::class)->events())->first(fn ($e): bool => str_contains((string) $e->command, 'kas:terbitkan-tagihan'));
        $this->assertTrue($jadwal->filtersPass($this->app));

        Setting::simpan(['tagihan_mulai' => '2027-01']);
        $this->travelTo('2026-12-31 23:59');
        $this->assertFalse($jadwal->filtersPass($this->app));
        $this->travelTo('2027-01-01 00:05');
        $this->assertTrue($jadwal->filtersPass($this->app));
    }
}
