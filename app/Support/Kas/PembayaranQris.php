<?php

namespace App\Support\Kas;

use App\Exceptions\KasException;
use App\Models\Invoice;
use App\Models\Qris;
use App\Support\Midtrans;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * BR-32 sampai BR-34: QRIS dibuat per tagihan dan lunas sendiri.
 *
 * Yang dipercaya hanya jawaban Midtrans saat ditanya langsung dengan kunci kita.
 * Isi kabar yang masuk dari luar tidak pernah dipakai untuk melunaskan.
 */
class PembayaranQris
{
    public const BERLAKU_MENIT = 15;

    /** Jeda minimal antar pertanyaan ke Midtrans untuk satu QR. */
    private const JEDA_DETIK = 4;

    public function __construct(private Midtrans $midtrans, private Pembayaran $pembayaran) {}

    /** QR yang masih berlaku dipakai lagi, jadi menekan dua kali tidak menggandakan. */
    public function buat(Invoice $invoice): Qris
    {
        try {
            return Cache::lock("qris-buat-{$invoice->id}", 20)->block(12, function () use ($invoice): Qris {
                $tagihan = $invoice->fresh();
                $this->pembayaran->pastikanBisaDibayar($tagihan);

                $lama = $tagihan->qris()->berlaku()->where('nominal', $tagihan->nominal_tagihan)->latest('id')->first();

                if ($lama !== null) {
                    return $lama;
                }

                if ($tagihan->nominal_tagihan < 1) {
                    throw KasException::qrisGagal();
                }

                $orderId = 'HA-'.$tagihan->id.'-'.Str::lower(Str::random(12));
                $habis = now()->addMinutes(self::BERLAKU_MENIT);
                $baru = $this->midtrans->buatQris($orderId, $tagihan->nominal_tagihan, self::BERLAKU_MENIT);

                return Qris::create([
                    'invoice_id' => $tagihan->id,
                    'order_id' => $orderId,
                    'nominal' => $tagihan->nominal_tagihan,
                    'isi' => $baru['isi'],
                    'uji' => $this->midtrans->uji(),
                    'url_uji' => $this->midtrans->uji() ? $baru['url'] : null,
                    'habis_at' => $habis,
                ]);
            });
        } catch (LockTimeoutException) {
            throw KasException::qrisGagal();
        }
    }

    /**
     * Menanyakan satu QR ke Midtrans dan mencatat uangnya kalau sudah masuk.
     * Aman dipanggil berulang dan bersamaan.
     */
    public function periksa(Qris $qris): Qris
    {
        // QR dari mode yang berbeda tidak dikenal oleh kunci yang sekarang.
        if ($qris->status !== 'menunggu' || ! $this->midtrans->aktif() || $qris->uji !== $this->midtrans->uji()) {
            return $qris;
        }

        if (! Cache::add("qris-periksa-{$qris->id}", true, self::JEDA_DETIK)) {
            return $qris->refresh();
        }

        try {
            $jawaban = $this->midtrans->status($qris->order_id);
        } catch (KasException) {
            return $qris;
        }

        if (($jawaban['order_id'] ?? null) === $qris->order_id) {
            match ($jawaban['transaction_status'] ?? null) {
                'settlement' => $this->uangMasuk($qris, $jawaban),
                'expire', 'cancel', 'deny', 'failure' => $this->hangus($qris),
                default => null,
            };
        } elseif ($qris->habis_at->lt(now()->subDay())) {
            // Midtrans tidak mengenalnya dan masanya sudah lama lewat.
            $this->hangus($qris);
        }

        return $qris->refresh();
    }

    /**
     * @param  array<string, mixed>  $jawaban
     */
    private function uangMasuk(Qris $qris, array $jawaban): void
    {
        $sah = ($jawaban['status_code'] ?? null) === '200'
            && ($jawaban['fraud_status'] ?? 'accept') === 'accept'
            && ($jawaban['currency'] ?? 'IDR') === 'IDR'
            && (float) ($jawaban['gross_amount'] ?? 0) === (float) $qris->nominal;

        if (! $sah) {
            Log::error('Jawaban lunas dari Midtrans tidak cocok dengan tagihannya', [
                'order_id' => $qris->order_id,
                'nominal' => $qris->nominal,
                'gross_amount' => $jawaban['gross_amount'] ?? null,
            ]);

            return;
        }

        DB::transaction(function () use ($qris): void {
            // Tagihan dulu, baru QR: urutan kuncinya sama dengan jalur lain.
            $tagihan = Invoice::withTrashed()->lockForUpdate()->findOrFail($qris->invoice_id);
            $kunci = Qris::query()->lockForUpdate()->findOrFail($qris->id);

            if ($kunci->status === 'dibayar') {
                return;
            }

            $bayar = $this->pembayaran->terimaQris($tagihan, $kunci);
            $kunci->update(['status' => 'dibayar', 'payment_id' => $bayar->id]);
        });
    }

    private function hangus(Qris $qris): void
    {
        Qris::query()->whereKey($qris->id)->where('status', 'menunggu')->update(['status' => 'hangus']);
    }
}
