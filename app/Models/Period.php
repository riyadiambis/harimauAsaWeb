<?php

namespace App\Models;

use App\Models\Concerns\MencatatAudit;
use Database\Factories\PeriodFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Periode kas bulanan. Bukan `periode_kepengurusan` (fitur 02) — yang itu masa
 * bakti pengurus, yang ini bulan penagihan.
 */
#[Fillable([
    'bulan',
    'tahun',
    'nominal_dasar',
    'tanggal_buka',
    'tanggal_tutup',
    'status',
])]
class Period extends Model
{
    /** @use HasFactory<PeriodFactory> */
    use HasFactory, MencatatAudit;

    /**
     * C-15: pembuatan periode dan perubahan statusnya dicatat. Pelakunya null
     * bila datang dari job.
     *
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['bulan', 'tahun', 'nominal_dasar', 'status'];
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
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nominal_dasar' => 'integer',
            'tanggal_buka' => 'date',
            'tanggal_tutup' => 'date',
        ];
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function label(): string
    {
        return self::NAMA_BULAN[$this->bulan].' '.$this->tahun;
    }

    /** @var array<int, string> */
    public const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
}
