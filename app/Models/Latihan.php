<?php

namespace App\Models;

use App\Models\Concerns\MencatatAudit;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Satu kali latihan di satu ranting (BR-42). */
#[Table('latihan')]
#[Fillable(['ranting_id', 'tanggal', 'catatan', 'dicatat_oleh'])]
class Latihan extends Model
{
    use MencatatAudit;

    /** BR-68: sesudah sekian hari hanya pengurus pusat yang bisa mengubah, dengan alasan. */
    public const HARI_KUNCI = 7;

    public static function tanggalTerkunci(CarbonInterface|string $tanggal): bool
    {
        return today()->subDays(self::HARI_KUNCI)->gt($tanggal);
    }

    public function terkunci(): bool
    {
        return self::tanggalTerkunci($this->tanggal);
    }

    /** Latihan ini memang untuk orang itu: rantingnya sama dan ia sudah bergabung. */
    public function untuk(Member $member): bool
    {
        return $this->ranting_id !== null && $this->ranting_id === $member->ranting_id
            && ($member->tanggal_gabung === null || $this->tanggal->gte($member->tanggal_gabung));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d'];
    }

    /**
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['ranting_id', 'tanggal', 'catatan'];
    }

    /**
     * @return array<int, string>
     */
    public function peristiwaDiaudit(): array
    {
        return ['created', 'updated', 'deleted'];
    }

    /**
     * @return BelongsTo<Ranting, $this>
     */
    public function ranting(): BelongsTo
    {
        return $this->belongsTo(Ranting::class);
    }

    /**
     * @return HasMany<Kehadiran, $this>
     */
    public function kehadiran(): HasMany
    {
        return $this->hasMany(Kehadiran::class);
    }
}
