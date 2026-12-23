<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/** Kapan seseorang mencapai satu tingkat sabuk (BR-43). */
#[Table('riwayat_sabuk')]
#[Fillable(['member_id', 'tingkatan', 'tanggal'])]
class RiwayatSabuk extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d'];
    }
}
