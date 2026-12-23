<?php

namespace App\Models;

use App\Exceptions\KasException;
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
use Illuminate\Support\Facades\DB;

// nominal_tagihan sengaja TIDAK fillable, dan mutatornya menolak pengisian
// langsung — C-10. Satu-satunya jalur sahnya segarkanNominal().
#[Fillable([
    'user_id',
    'tipe',
    'period_id',
    'kumpulan_id',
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
        return ['user_id', 'period_id', 'kumpulan_id', 'tipe', 'nominal_tagihan', 'status'];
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

    /**
     * BR-5: kode bayarnya masih berlaku, jadi nominalnya sedang dibekukan.
     */
    public function kodeAktif(): bool
    {
        return $this->nominal_bayar !== null
            && $this->kode_expired_at !== null
            && $this->kode_expired_at->isFuture();
    }

    /** Melepas kode dan nominal transfernya supaya bisa dipakai orang lain. */
    public function lepasKode(): void
    {
        $this->forceFill(['kode_unik' => null, 'kode_expired_at' => null, 'nominal_bayar' => null])->save();
    }

    /** Untuk apa tagihan ini, dalam kata yang dibaca pengurus. */
    public function labelUntuk(): string
    {
        return $this->period?->label() ?? $this->kumpulan?->nama ?? 'kumpulan';
    }

    /** Denda yang masih dihitung di tagihan ini. */
    public function totalDenda(): int
    {
        return (int) $this->items->where('tipe', 'denda')->where('dihapuskan', false)->sum('nominal');
    }

    /**
     * Membebaskan semua denda di tagihan ini, dengan alasan yang tercatat.
     *
     * Barisnya ditandai, bukan dihapus: denda yang sudah dibebaskan tidak boleh
     * lahir lagi saat job berikutnya menghitung kekurangannya (BR-25).
     */
    public function bebaskanDenda(string $alasan): int
    {
        if (trim($alasan) === '') {
            throw KasException::alasanKosong();
        }

        if (in_array($this->status, ['lunas', 'dibatalkan'], true)) {
            throw KasException::tagihanSudahDiputus($this->labelStatus());
        }

        return DB::transaction(function () use ($alasan): int {
            $denda = $this->items()->where('tipe', 'denda')->where('dihapuskan', false)->lockForUpdate()->get();

            if ($denda->isEmpty()) {
                throw KasException::tidakAdaDenda();
            }

            foreach ($denda as $item) {
                $item->fill(['dihapuskan' => true, 'alasan_penghapusan' => trim($alasan)]);
                $item->denganAlasan(trim($alasan))->save();
            }

            $this->refresh();

            return (int) $denda->sum('nominal');
        });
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
        'pending' => 'Belum dibayar',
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
     * @return BelongsTo<Kumpulan, $this>
     */
    public function kumpulan(): BelongsTo
    {
        return $this->belongsTo(Kumpulan::class)->withTrashed();
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<Qris, $this>
     */
    public function qris(): HasMany
    {
        return $this->hasMany(Qris::class);
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
