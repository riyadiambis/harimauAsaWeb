<?php

namespace Tests\Feature\Kas;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LanggananPengingat;
use App\Models\Member;
use App\Models\User;
use App\Support\Pengingat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** BR-40. */
class PengingatTest extends TestCase
{
    use RefreshDatabase;

    private const FCM = 'https://fcm.googleapis.com/fcm/send/abc123';

    protected function setUp(): void
    {
        parent::setUp();
        $kunci = Pengingat::buatKunci();
        config(['services.pengingat' => $kunci]);
        Http::preventStrayRequests();
        Http::fake(['fcm.googleapis.com/fcm/send/mati' => Http::response('', 410), 'fcm.googleapis.com/*' => Http::response('', 201)]);
    }

    private function warga(string $nama = 'Warga Uji'): User
    {
        $user = User::factory()->create(['nama' => $nama]);
        Member::factory()->warga()->create(['user_id' => $user->id, 'status' => 'aktif']);

        return $user->fresh();
    }

    private function tagih(User $user): Invoice
    {
        $tagihan = Invoice::factory()->create(['user_id' => $user->id, 'status' => 'pending']);
        InvoiceItem::factory()->create(['invoice_id' => $tagihan->id, 'nominal' => 5000]);

        return $tagihan->fresh();
    }

    public function test_menyalakan_mengetuk_sekali_tanpa_isi_dan_bertanda_tangan(): void
    {
        $user = $this->warga('Nama Rahasia');
        $this->tagih($user);

        $this->actingAs($user)->postJson('/pengingat', ['alamat' => self::FCM])->assertOk()->assertJson(['terkirim' => true]);
        $this->postJson('/pengingat', ['alamat' => self::FCM])->assertOk();
        $this->assertDatabaseCount('langganan_pengingat', 1);

        Http::assertSent(function (Request $r): bool {
            $this->assertSame('', $r->body());
            preg_match('/^vapid t=([\w-]+)\.([\w-]+)\.([\w-]+), k=([\w-]+)$/', $r->header('Authorization')[0], $b);
            $urai = fn (string $s): string => base64_decode(strtr($s, '-_', '+/'));
            $klaim = json_decode($urai($b[2]), true);
            $this->assertSame('https://fcm.googleapis.com', $klaim['aud']);
            $this->assertLessThanOrEqual(now()->addDay()->timestamp, $klaim['exp']);

            // Tanda tangannya diperiksa dengan kunci publik yang dikirim.
            $mentah = $urai($b[3]);
            $this->assertSame(64, strlen($mentah));
            $angka = function (string $n): string {
                $n = ltrim($n, "\0");
                $n = (ord($n[0]) > 127 ? "\0" : '').$n;

                return "\x02".chr(strlen($n)).$n;
            };
            $isi = $angka(substr($mentah, 0, 32)).$angka(substr($mentah, 32));
            $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200').$urai($b[4])), 64)."-----END PUBLIC KEY-----\n";

            return openssl_verify("{$b[1]}.{$b[2]}", "\x30".chr(strlen($isi)).$isi, $pem, OPENSSL_ALGO_SHA256) === 1;
        });
    }

    public function test_server_tidak_bisa_disuruh_menghubungi_alamat_lain(): void
    {
        $this->actingAs($this->warga());

        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://192.168.100.1/', 'https://fcm.googleapis.com.jahat.example/x', 'https://fcm.googleapis.com:8443/x', 'https://a@fcm.googleapis.com/x', 'https://jahatpush.apple.com/x', 'bukan alamat'] as $alamat) {
            $this->postJson('/pengingat', ['alamat' => $alamat])->assertUnprocessable();
        }

        $this->assertTrue(Pengingat::alamatSah('https://web.push.apple.com/QOabc'));
        $this->assertTrue(Pengingat::alamatSah('https://wns2-pn1p.notify.windows.com/w/?token=x'));
        Http::assertNothingSent();
    }

    public function test_hanya_hari_pengingat_dan_hanya_yang_belum_bayar(): void
    {
        [$belum, $lunas] = [$this->warga('Belum'), $this->warga('Lunas')];
        $this->tagih($belum);
        LanggananPengingat::create(['user_id' => $belum->id, 'alamat' => self::FCM, 'sidik' => LanggananPengingat::sidik(self::FCM)]);
        LanggananPengingat::create(['user_id' => $lunas->id, 'alamat' => self::FCM.'x', 'sidik' => LanggananPengingat::sidik(self::FCM.'x')]);

        $this->travelTo('2027-01-02 08:00');
        $this->artisan('kas:pengingat')->assertSuccessful();
        Http::assertNothingSent();

        foreach (['2027-01-03', '2027-01-05', '2027-01-06'] as $i => $hari) {
            $this->travelTo($hari.' 08:00');
            // Dua kali jalan di hari yang sama tetap satu ketukan.
            $this->artisan('kas:pengingat')->assertSuccessful();
            $this->artisan('kas:pengingat')->assertSuccessful();
            Http::assertSentCount($i + 1);
        }
    }

    public function test_perangkat_yang_sudah_hilang_dihapus(): void
    {
        $alamat = 'https://fcm.googleapis.com/fcm/send/mati';
        $langganan = LanggananPengingat::create(['user_id' => $this->warga()->id, 'alamat' => $alamat, 'sidik' => LanggananPengingat::sidik($alamat)]);

        $this->assertFalse(app(Pengingat::class)->ketuk($langganan));
        $this->assertDatabaseCount('langganan_pengingat', 0);
    }

    public function test_tulisannya_hanya_milik_yang_sedang_masuk(): void
    {
        $user = $this->warga();
        $tagihan = $this->tagih($user);

        $this->getJson('/pengingat/isi')->assertUnauthorized();
        $this->actingAs($user)->getJson('/pengingat/isi')->assertOk()->assertJson(['judul' => 'Rp5.000 belum dibayar', 'alamat' => route('kas.bayar', $tagihan)]);
        $this->actingAs($this->warga('Lain'))->getJson('/pengingat/isi')->assertJson(['judul' => 'Pengingat sudah menyala']);
    }

    public function test_orang_lain_tidak_bisa_mematikan_dan_tombolnya_hanya_untuk_yang_wajib_iuran(): void
    {
        $user = $this->warga();
        $this->actingAs($user)->postJson('/pengingat', ['alamat' => self::FCM]);
        $this->actingAs($this->warga('Lain'))->deleteJson('/pengingat', ['alamat' => self::FCM])->assertOk();
        $this->assertDatabaseCount('langganan_pengingat', 1);

        $this->actingAs($user)->get('/profil-saya')->assertSee('Pengingat bayar kas');
        $this->deleteJson('/pengingat', ['alamat' => self::FCM])->assertOk();
        $this->assertDatabaseCount('langganan_pengingat', 0);

        $anggota = User::factory()->create();
        Member::factory()->create(['user_id' => $anggota->id, 'status' => 'aktif']);
        $this->actingAs($anggota)->get('/profil-saya')->assertDontSee('Pengingat bayar kas');

        config(['services.pengingat' => ['publik' => null, 'privat' => null]]);
        $this->actingAs($user)->get('/profil-saya')->assertDontSee('Pengingat bayar kas');
        $this->postJson('/pengingat', ['alamat' => self::FCM])->assertNotFound();
    }
}
