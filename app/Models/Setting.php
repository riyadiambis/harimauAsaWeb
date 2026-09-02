<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * C-3: dibaca hanya saat periode dibuat, untuk disalin ke
 * `periods.nominal_dasar`. Perhitungan dan laporan tidak pernah membacanya
 * langsung.
 */
#[Fillable(['setting_key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'setting_key';

    public $incrementing = false;

    protected $keyType = 'string';

    /** Tabelnya sengaja tanpa created_at. */
    public const CREATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        return static::find($kunci)?->value ?? $bawaan;
    }
}
