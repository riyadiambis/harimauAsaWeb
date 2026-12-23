<?php

namespace App\Models;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu kode QR dari Midtrans untuk satu tagihan. Dibuat dan diputuskan lewat
 * App\Support\Kas\PembayaranQris.
 */
#[Fillable(['invoice_id', 'payment_id', 'order_id', 'nominal', 'isi', 'status', 'uji', 'url_uji', 'habis_at'])]
class Qris extends Model
{
    protected $table = 'qris';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['nominal' => 'integer', 'uji' => 'boolean', 'habis_at' => 'datetime'];
    }

    /** Yang masih bisa dipindai sekarang. */
    public function scopeBerlaku(Builder $query): void
    {
        $query->where('status', 'menunggu')->where('habis_at', '>', now());
    }

    /** Gambar PNG, supaya bisa disimpan lalu dibuka dari galeri aplikasi bank. */
    public function gambar(): string
    {
        return (new QRCode(new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'scale' => 12,
            'quietzoneSize' => 4,
            'imageTransparent' => false,
        ])))->render($this->isi);
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Payment, $this>
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class)->withTrashed();
    }
}
