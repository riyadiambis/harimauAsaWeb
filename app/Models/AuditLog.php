<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['actor_id', 'aksi', 'subject_type', 'subject_id', 'before', 'after', 'alasan', 'ip'])]
class AuditLog extends Model
{
    /**
     * Baris audit tidak pernah diubah, jadi tidak punya updated_at.
     */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
        ];
    }

    /**
     * Mencatat peristiwa yang tidak lahir dari satu perubahan baris, misalnya
     * perubahan pengaturan sistem atau pencocokan saldo.
     *
     * @param  array<string, mixed>|null  $sebelum
     * @param  array<string, mixed>|null  $sesudah
     */
    public static function catat(string $aksi, string $subjek, int $subjekId, ?array $sebelum, ?array $sesudah, ?string $alasan = null): self
    {
        return self::create([
            'actor_id' => auth()->id(),
            'aksi' => $aksi,
            'subject_type' => $subjek,
            'subject_id' => $subjekId,
            'before' => $sebelum,
            'after' => $sesudah,
            'alasan' => $alasan,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * Pelaku perubahan. Null berarti perubahan dari sistem — seeder, job
     * terjadwal, atau perintah artisan.
     *
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Baris yang diubah.
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
