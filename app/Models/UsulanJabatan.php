<?php

namespace App\Models;

use App\Models\Concerns\MencatatAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** BR-55. Dibuat dan diputuskan lewat App\Support\Pucuk, tidak langsung. */
#[Table('usulan_jabatan')]
#[Fillable(['jabatan_id', 'user_id', 'diusulkan_oleh', 'serah_terima', 'status', 'suara', 'alasan', 'berlaku_sampai', 'selesai_pada'])]
class UsulanJabatan extends Model
{
    use MencatatAudit;

    public const LABEL_STATUS = ['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan', 'lewat' => 'Lewat waktu'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['serah_terima' => 'boolean', 'suara' => 'array', 'berlaku_sampai' => 'date', 'selesai_pada' => 'datetime'];
    }

    /** @return array<int, string> */
    public function kolomDiaudit(): array
    {
        return ['jabatan_id', 'user_id', 'status', 'alasan'];
    }

    /** @return array<int, string> */
    public function peristiwaDiaudit(): array
    {
        return ['created', 'updated'];
    }

    /** @param  Builder<self>  $query */
    public function scopeMenunggu(Builder $query): void
    {
        $query->where('status', 'menunggu')->whereDate('berlaku_sampai', '>=', today());
    }

    /** Sekali dibaca, yang lewat waktu tampil sebagai lewat tanpa perlu jadwal. */
    public function keadaan(): string
    {
        return $this->status === 'menunggu' && $this->berlaku_sampai->lt(today()) ? 'lewat' : $this->status;
    }

    /** @return BelongsTo<Jabatan, $this> */
    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    /** @return BelongsTo<User, $this> */
    public function calon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function pengusul(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diusulkan_oleh')->withTrashed();
    }
}
