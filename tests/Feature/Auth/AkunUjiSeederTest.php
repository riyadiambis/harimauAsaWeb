<?php

namespace Tests\Feature\Auth;

use App\Models\Member;
use App\Models\User;
use Database\Seeders\AkunUjiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AkunUjiSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<int, array{0: string, 1: string|null, 2: string}>
     */
    public static function akun(): array
    {
        return [
            ['adminmin', 'is_admin', 'aktif'],
            ['gurubesar', 'is_guru_besar', 'aktif'],
            ['sekbenuang', 'is_sekben', 'aktif'],
            ['editorcoba1', 'is_editor', 'aktif'],
            ['wargacoba1', null, 'aktif'],
            ['anggotacoba1', null, 'aktif'],
            ['pendingcoba1', null, 'pending'],
        ];
    }

    #[DataProvider('akun')]
    public function test_akun_uji_dibuat_dengan_sandi_hak_akses_dan_status_yang_benar(
        string $username,
        ?string $hakAkses,
        string $status,
    ): void {
        // Nilainya buatan tes. Sandi sungguhan hanya ada di .env.
        config(["akun_uji.sandi.{$username}" => "tes-{$username}"]);
        $this->seed(AkunUjiSeeder::class);

        $user = User::where('username', $username)->firstOrFail();

        $this->assertTrue(Hash::check("tes-{$username}", $user->password), "sandi {$username} tidak cocok");
        $this->assertSame($status, $user->member->status);

        foreach (['is_admin', 'is_guru_besar', 'is_sekben', 'is_editor'] as $kolom) {
            $this->assertSame($kolom === $hakAkses, $user->{$kolom}, "{$kolom} pada {$username}");
        }
    }

    public function test_seeder_aman_dijalankan_dua_kali(): void
    {
        $this->seed(AkunUjiSeeder::class);
        $this->seed(AkunUjiSeeder::class);

        $this->assertSame(7, User::count());
        $this->assertSame(7, Member::count());
    }

    /** A-6 butuh satu akun pending untuk diuji. */
    public function test_hanya_satu_akun_yang_pending(): void
    {
        $this->seed(AkunUjiSeeder::class);

        $this->assertSame(1, Member::where('status', 'pending')->count());
        $this->assertSame(6, Member::where('status', 'aktif')->count());
    }

    public function test_tanpa_sandi_di_env_akun_lama_tidak_berubah(): void
    {
        config(['akun_uji.sandi.adminmin' => 'tes-lama']);
        $this->seed(AkunUjiSeeder::class);
        config(['akun_uji.sandi.adminmin' => null]);
        $this->seed(AkunUjiSeeder::class);

        $this->assertTrue(Hash::check('tes-lama', User::where('username', 'adminmin')->first()->password));
    }

    public function test_perintah_acak_sandi_mengganti_semua_dan_menulis_env(): void
    {
        config(['akun_uji.sandi.adminmin' => 'tes-lama']);
        $this->seed(AkunUjiSeeder::class);
        $asli = User::factory()->create(['password' => 'milik-orang-sungguhan']);

        $folder = sys_get_temp_dir().'/harimau-'.uniqid();
        mkdir($folder);
        file_put_contents($folder.'/.env.uji', "APP_NAME=Tes\nSANDI_UJI_ADMINMIN=tes-lama\n");
        $this->app->useEnvironmentPath($folder)->loadEnvironmentFrom('.env.uji');

        $this->artisan('akun-uji:acak-sandi')->assertSuccessful();

        $env = file_get_contents($folder.'/.env.uji');
        $this->assertStringStartsWith("APP_NAME=Tes\n", $env);
        $this->assertSame(7, preg_match_all('/^SANDI_UJI_(\w+)=(\w{16})$/m', $env, $baris, PREG_SET_ORDER));

        foreach ($baris as [, $kunci, $sandi]) {
            $this->assertTrue(Hash::check($sandi, User::where('username', strtolower($kunci))->first()->password), $kunci);
        }

        // Akun yang bukan akun uji tidak tersentuh.
        $this->assertTrue(Hash::check('milik-orang-sungguhan', $asli->fresh()->password));
    }
}
