<?php

namespace App\Models;

use App\Models\Concerns\MencatatAudit;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Satu upaya membayar satu tagihan. Penolakan mengubah statusnya, tidak
 * menghapus barisnya (BR-8). Dibuat dan diputuskan lewat App\Support\Kas\Pembayaran.
 */
#[Fillable([
    'invoice_id',
    'metode',
    'nominal_diharapkan',
    'nominal_diterima',
    'bukti_path',
    'bukti_hash',
    'status',
    'diajukan_oleh',
    'diperiksa_oleh',
    'diperiksa_at',
    'catatan',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, MencatatAudit, SoftDeletes;

    /** @var array<string, string> */
    public const LABEL_METODE = [
        'transfer' => 'Transfer',
        'tunai' => 'Tunai',
        'subsidi' => 'Ditanggung perguruan',
        'qris' => 'QRIS otomatis',
    ];

    /** @var array<string, string> */
    public const LABEL_STATUS = [
        'menunggu' => 'Menunggu diperiksa',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Persetujuan dibatalkan',
    ];

    /**
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['invoice_id', 'metode', 'nominal_diterima', 'status'];
    }

    /**
     * @return array<int, string>
     */
    public function peristiwaDiaudit(): array
    {
        return ['created', 'updated', 'deleted'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_diharapkan' => 'integer',
            'nominal_diterima' => 'integer',
            'diperiksa_at' => 'datetime',
        ];
    }

    /**
     * Hal yang perlu dilihat lebih teliti sebelum menyetujui. Ini peringatan,
     * bukan keputusan: sistem tidak pernah memutuskan dari gambar (BR-9).
     *
     * @return array<int, string>
     */
    public function peringatan(): array
    {
        // Tidak ada gambar yang perlu dicocokkan, uangnya sudah pasti masuk.
        if ($this->metode === 'qris') {
            return $this->catatan === null ? [] : [$this->catatan];
        }

        $peringatan = [];

        if ($this->bukti_hash !== null) {
            $kembar = self::query()
                ->withTrashed()
                ->whereKeyNot($this->getKey())
                ->where('bukti_hash', $this->bukti_hash)
                ->with('invoice.user')
                ->first();

            if ($kembar !== null) {
                $peringatan[] = 'Gambar yang sama persis pernah dikirim '.($kembar->invoice?->user?->nama ?? 'orang lain')
                    .' pada '.$kembar->created_at->translatedFormat('j F Y').'.';
            }
        }

        $tagihan = $this->invoice?->nominal_tagihan;

        if ($tagihan !== null && $this->nominal_diharapkan < $tagihan) {
            $peringatan[] = 'Tagihannya naik sejak bukti ini dikirim. Uangnya bisa kurang.';
        }

        if ($this->nominal_diharapkan === $tagihan) {
            $peringatan[] = 'Dikirim tanpa kode bayar. Cocokkan nama pengirim dan jamnya di kantong.';
        }

        if ($this->invoice?->user_id === auth()->id()) {
            $peringatan[] = 'Ini tagihanmu sendiri. Lebih aman kalau pengurus lain ikut melihat.';
        }

        return $peringatan;
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function pemeriksa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperiksa_oleh')->withTrashed();
    }
}
