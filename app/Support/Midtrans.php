<?php

namespace App\Support;

use App\Exceptions\KasException;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sambungan ke Core API Midtrans, hanya dua hal: membuat QRIS dan menanyakan
 * statusnya. Kuncinya di .env server, tidak pernah di database atau repo.
 */
class Midtrans
{
    public function aktif(): bool
    {
        return config('services.midtrans.aktif') && filled(config('services.midtrans.server_key'));
    }

    /** Mode uji: QR-nya bisa "dibayar" lewat simulator, tanpa uang sungguhan. */
    public function uji(): bool
    {
        return ! config('services.midtrans.produksi');
    }

    /**
     * Mode uji hanya untuk akun uji. Tanpa pagar ini, siapa pun bisa melunasi
     * tagihan aslinya lewat simulator Midtrans.
     */
    public function tersediaUntuk(User $user): bool
    {
        return $this->aktif()
            && (! $this->uji() || array_key_exists($user->username, config('akun_uji.sandi')));
    }

    /**
     * Membuat transaksi QRIS.
     *
     * @return array{isi: string, url: string|null} isi kode QR dan alamat gambarnya
     */
    public function buatQris(string $orderId, int $nominal, int $menit): array
    {
        $jawaban = $this->kirim(fn (PendingRequest $http) => $http->post('/v2/charge', [
            'payment_type' => 'qris',
            'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $nominal],
            'qris' => ['acquirer' => 'gopay'],
            'custom_expiry' => ['expiry_duration' => $menit, 'unit' => 'minute'],
        ]));

        if (($jawaban['status_code'] ?? null) !== '201' || blank($jawaban['qr_string'] ?? null)) {
            Log::warning('Midtrans menolak membuat QRIS', [
                'order_id' => $orderId,
                'kode' => $jawaban['status_code'] ?? null,
                'pesan' => $jawaban['status_message'] ?? null,
            ]);

            throw KasException::qrisGagal();
        }

        return ['isi' => $jawaban['qr_string'], 'url' => $jawaban['actions'][0]['url'] ?? null];
    }

    /**
     * Keadaan transaksi menurut Midtrans sendiri.
     *
     * @return array<string, mixed>
     */
    public function status(string $orderId): array
    {
        return $this->kirim(fn (PendingRequest $http) => $http->get('/v2/'.rawurlencode($orderId).'/status'));
    }

    /**
     * @param  callable(PendingRequest): Response  $kerja
     * @return array<string, mixed>
     */
    private function kirim(callable $kerja): array
    {
        $http = Http::baseUrl($this->uji() ? 'https://api.sandbox.midtrans.com' : 'https://api.midtrans.com')
            ->withBasicAuth((string) config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->connectTimeout(4)
            ->timeout(10);

        try {
            return $kerja($http)->json() ?? [];
        } catch (ConnectionException $e) {
            Log::warning('Midtrans tidak menjawab: '.$e->getMessage());

            throw KasException::qrisGagal();
        }
    }
}
