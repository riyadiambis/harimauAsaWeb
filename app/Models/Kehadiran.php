<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('kehadiran')]
#[Fillable(['latihan_id', 'member_id', 'status'])]
class Kehadiran extends Model
{
    public const LABEL = ['hadir' => 'Hadir', 'izin' => 'Izin', 'tidak' => 'Tidak hadir'];

    public $timestamps = false;

    /**
     * @return BelongsTo<Latihan, $this>
     */
    public function latihan(): BelongsTo
    {
        return $this->belongsTo(Latihan::class);
    }
}
