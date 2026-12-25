<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('kehadiran')]
#[Fillable(['latihan_id', 'member_id', 'status', 'cara', 'dicatat_oleh', 'dicatat_pada', 'keberatan', 'keberatan_pada', 'keberatan_selesai'])]
class Kehadiran extends Model
{
    public const LABEL = ['hadir' => 'Hadir', 'izin' => 'Izin', 'tidak' => 'Tidak hadir'];

    /** BR-68: dari mana catatannya. Kosong untuk catatan sebelum aturan ini. */
    public const CARA = ['qr' => 'Dipindai', 'kartu' => 'Kartu cetakan', 'manual' => 'Ditandai manual'];

    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['dicatat_pada' => 'datetime', 'keberatan_pada' => 'datetime', 'keberatan_selesai' => 'datetime'];
    }

    public function dibantah(): bool
    {
        return $this->keberatan !== null && $this->keberatan_selesai === null;
    }

    /** Misalnya "Dipindai, Rahmat Riyadi". */
    public function asal(): ?string
    {
        return $this->cara === null ? null : implode(', ', array_filter([self::CARA[$this->cara] ?? $this->cara, $this->pencatat?->nama]));
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /**
     * @return BelongsTo<Latihan, $this>
     */
    public function latihan(): BelongsTo
    {
        return $this->belongsTo(Latihan::class);
    }
}
