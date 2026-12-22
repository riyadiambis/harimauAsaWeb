<?php

namespace App\Models;

use App\Models\Concerns\MencatatAudit;
use Database\Factories\InvoiceItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris pembentuk nominal tagihan. Denda ditambahkan sebagai baris baru, tidak
 * pernah dengan mengubah nominal yang sudah ada (BR-1, fitur 04).
 */
#[Fillable([
    'invoice_id',
    'tipe',
    'deskripsi',
    'nominal',
    'urutan_denda',
    'dihapuskan',
    'alasan_penghapusan',
])]
class InvoiceItem extends Model
{
    /** @use HasFactory<InvoiceItemFactory> */
    use HasFactory, MencatatAudit;

    /**
     * BR-17: pemutihan denda. Kelahiran item tidak dicatat di sini karena
     * nominal tagihannya sudah tercatat di Invoice.
     *
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['dihapuskan', 'alasan_penghapusan'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'urutan_denda' => 'integer',
            'dihapuskan' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // C-10: nominal_tagihan mengikuti itemnya, bukan sebaliknya. Dipasang
        // sebagai event model supaya jalur mana pun ikut — job, panel, tinker.
        static::saved(fn (self $item) => $item->invoice?->segarkanNominal());
        static::deleted(fn (self $item) => $item->invoice?->segarkanNominal());
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
