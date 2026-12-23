<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu perangkat yang mau diingatkan. Alamatnya milik layanan notifikasi
 * browser (Google, Mozilla, Apple, atau Microsoft).
 */
#[Table('langganan_pengingat')]
#[Fillable(['user_id', 'alamat', 'sidik'])]
class LanggananPengingat extends Model
{
    public static function sidik(string $alamat): string
    {
        return hash('sha256', $alamat);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
