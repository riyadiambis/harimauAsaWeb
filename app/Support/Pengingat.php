<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\LanggananPengingat;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Notifikasi ke perangkat lewat Web Push, tanpa layanan berbayar.
 *
 * Yang dikirim hanya ketukan kosong. Tulisannya diambil perangkat dari web ini
 * sendiri, jadi nama dan jumlah uang tidak pernah lewat Google atau Apple.
 */
class Pengingat
{
    /** Alamatnya datang dari browser orang. Tanpa daftar ini server bisa disuruh menghubungi alamat apa pun. */
    private const LAYANAN = ['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'web.push.apple.com'];

    private const LAYANAN_AKHIRAN = ['.push.services.mozilla.com', '.push.apple.com', '.notify.windows.com'];

    public static function aktif(): bool
    {
        return filled(config('services.pengingat.publik')) && filled(config('services.pengingat.privat'));
    }

    public static function alamatSah(string $alamat): bool
    {
        $bagian = parse_url($alamat);

        if (! is_array($bagian) || ($bagian['scheme'] ?? '') !== 'https' || isset($bagian['port']) || isset($bagian['user'])) {
            return false;
        }

        $host = strtolower($bagian['host'] ?? '');

        return in_array($host, self::LAYANAN, true) || Str::endsWith($host, self::LAYANAN_AKHIRAN);
    }

    /** Perangkat yang sudah tidak berlaku dihapus dari daftar. */
    public function ketuk(LanggananPengingat $langganan): bool
    {
        if (! self::aktif() || ! self::alamatSah($langganan->alamat)) {
            return false;
        }

        try {
            $jawaban = Http::withHeaders([
                'Authorization' => 'vapid t='.$this->tanda($langganan->alamat).', k='.config('services.pengingat.publik'),
                'TTL' => '43200',
                'Urgency' => 'normal',
                'Content-Length' => '0',
            ])->withOptions(['allow_redirects' => false])->connectTimeout(5)->timeout(10)->send('POST', $langganan->alamat);
        } catch (ConnectionException $e) {
            Log::warning('Pengingat tidak terkirim: '.$e->getMessage());

            return false;
        }

        if (in_array($jawaban->status(), [404, 410], true)) {
            $langganan->delete();
        } elseif ($jawaban->failed()) {
            Log::warning('Layanan notifikasi menolak pengingat', ['layanan' => parse_url($langganan->alamat, PHP_URL_HOST), 'kode' => $jawaban->status()]);
        }

        return $jawaban->successful();
    }

    /**
     * Tulisan notifikasinya, dibuat saat perangkatnya bertanya.
     *
     * @return array{judul: string, isi: string, alamat: string}
     */
    public static function tulisan(User $user): array
    {
        $tagihan = Invoice::where('user_id', $user->id)->where('status', 'pending')->with(['period', 'kumpulan'])->oldest('id')->get();

        if ($tagihan->isEmpty()) {
            return ['judul' => 'Pengingat sudah menyala', 'isi' => 'Tidak ada tagihan yang menunggu. Terima kasih.', 'alamat' => route('kas')];
        }

        $jumlah = 'Rp'.number_format((int) $tagihan->sum('nominal_tagihan'), 0, ',', '.');
        $pertama = $tagihan->first();

        return [
            'judul' => $jumlah.' belum dibayar',
            'isi' => $tagihan->map(fn (Invoice $t): string => $t->labelUntuk())->take(3)->implode(', ')
                .($tagihan->count() > 3 ? ', dan lainnya' : '').'. Ketuk untuk membayar.',
            'alamat' => $tagihan->count() === 1 ? route('kas.bayar', $pertama) : route('kas'),
        ];
    }

    /**
     * @return array{publik: string, privat: string}
     */
    public static function buatKunci(): array
    {
        $kunci = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);

        if ($kunci === false || ! openssl_pkey_export($kunci, $pem)) {
            throw new RuntimeException('OpenSSL tidak bisa membuat kunci.');
        }

        $titik = openssl_pkey_get_details($kunci)['ec'];

        return [
            'publik' => self::b64("\x04".str_pad($titik['x'], 32, "\0", STR_PAD_LEFT).str_pad($titik['y'], 32, "\0", STR_PAD_LEFT)),
            'privat' => base64_encode($pem),
        ];
    }

    /** JWT ES256 yang membuktikan pengirimnya web ini (VAPID, RFC 8292). */
    private function tanda(string $alamat): string
    {
        $isi = self::b64((string) json_encode(['typ' => 'JWT', 'alg' => 'ES256'])).'.'.self::b64((string) json_encode([
            'aud' => 'https://'.parse_url($alamat, PHP_URL_HOST),
            'exp' => now()->addHours(12)->timestamp,
            'sub' => rtrim(config('app.url'), '/'),
        ], JSON_UNESCAPED_SLASHES));

        openssl_sign($isi, $der, base64_decode(config('services.pengingat.privat')), OPENSSL_ALGO_SHA256);

        return $isi.'.'.self::b64(self::derKeMentah($der));
    }

    /** OpenSSL memberi tanda tangan DER, sedangkan JWT meminta r dan s 32 byte. */
    private static function derKeMentah(string $der): string
    {
        $r = substr($der, 4, ord($der[3]));
        $s = substr($der, 6 + ord($der[3]), ord($der[5 + ord($der[3])]));

        return str_pad(ltrim($r, "\0"), 32, "\0", STR_PAD_LEFT).str_pad(ltrim($s, "\0"), 32, "\0", STR_PAD_LEFT);
    }

    private static function b64(string $isi): string
    {
        return rtrim(strtr(base64_encode($isi), '+/', '-_'), '=');
    }
}
