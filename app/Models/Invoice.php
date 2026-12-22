<?php

namespace App\Models;

use App\Exceptions\NominalTagihanException;
use App\Models\Concerns\MencatatAudit;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

// nominal_tagihan sengaja TIDAK fillable, dan mutatornya menolak pengisian
// langsung — C-10. Satu-satunya jalur sahnya segarkanNominal().
#[Fillable([
    'user_id',
    'tipe',
    'period_id',
    'status',
    'paid_at',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory, MencatatAudit, SoftDeletes;

    /**
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['user_id', 'period_id', 'tipe', 'nominal_tagihan', 'status'];
    }

    /**
     * C-15: penerbitan tagihan dicatat, jadi `created` ikut.
     *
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
            'nominal_tagihan' => 'integer',
            'nominal_bayar' => 'integer',
            'kode_expired_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Tagihan baru selalu lahir bernilai 0 dan naik lewat itemnya. Tanpa ini
        // kolomnya NOT NULL tanpa default dan insert-nya gagal.
        static::creating(function (self $invoice): void {
            $invoice->tetapkanNominal(0);
        });
    }

    /**
     * C-10: satu-satunya jalur yang boleh mengubah nominal_tagihan.
     *
     * Menjumlah ulang item yang tidak dihapuskan, lalu menyimpannya. Dipanggil
     * sendiri oleh InvoiceItem setiap kali itemnya berubah.
     */
    public function segarkanNominal(): void
    {
        $this->tetapkanNominal($this->hitungNominal());
        $this->save();
    }

    /**
     * Jumlah item yang tidak dihapuskan. Sumber kebenaran nominal_tagihan.
     */
    public function hitungNominal(): int
    {
        return (int) $this->items()->where('dihapuskan', false)->sum('nominal');
    }

    /**
     * Menulis ke $attributes langsung, jadi mutator di bawah tidak ikut jalan.
     * Itu memang maksudnya: ini satu-satunya pintu yang tidak dijaga.
     */
    private function tetapkanNominal(int $nominal): void
    {
        $this->attributes['nominal_tagihan'] = $nominal;
    }

    /**
     * Menutup jalur mass assignment.
     *
     * Tanpa ini `create([... 'nominal_tagihan' => 999])` hanya membuang nilainya
     * diam-diam karena kolomnya tidak fillable — pemanggilnya mengira angkanya
     * masuk. Lebih baik berhenti keras (C-10).
     */
    public function fill(array $attributes): static
    {
        if (array_key_exists('nominal_tagihan', $attributes)) {
            throw NominalTagihanException::diisiLangsung();
        }

        return parent::fill($attributes);
    }

    /**
     * Menutup jalur `$invoice->nominal_tagihan = ...`. Tanpa ini angkanya bisa
     * bergeser diam-diam sampai tidak lagi cocok dengan itemnya (C-10).
     */
    protected function nominalTagihan(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value) => throw NominalTagihanException::diisiLangsung(),
        );
    }

    public function labelStatus(): string
    {
        return self::LABEL_STATUS[$this->status] ?? $this->status;
    }

    /**
     * Empat status tagihan sesuai skema fitur 03. `menunggu_verifikasi` baru
     * terpakai di fitur 05 dan 06, tapi ia sudah jadi nilai sah di kolomnya —
     * jadi daftar ini memuatnya supaya tabel tidak menampilkan baris kosong
     * begitu status itu mulai dipakai.
     *
     * @var array<string, string>
     */
    public const LABEL_STATUS = [
        'pending' => 'Pending',
        'menunggu_verifikasi' => 'Menunggu verifikasi',
        'lunas' => 'Lunas',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Period, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
