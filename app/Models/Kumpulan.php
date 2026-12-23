<?php

namespace App\Models;

use App\Exceptions\KasException;
use App\Models\Concerns\MencatatAudit;
use Database\Factories\KumpulanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pengumpulan dana di luar kas bulanan, misalnya untuk ujian atau bakti sosial.
 * Ditagihkan lewat App\Support\Kas\PenerbitKumpulan.
 */
#[Fillable(['nama', 'deskripsi', 'nominal', 'target', 'peserta', 'tanggal_tutup', 'status', 'dibuat_oleh'])]
class Kumpulan extends Model
{
    /** @use HasFactory<KumpulanFactory> */
    use HasFactory, MencatatAudit, SoftDeletes;

    protected $table = 'kumpulan';

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draft', 'target' => 'semua'];

    /** @var array<string, string> */
    public const LABEL_TARGET = [
        'semua' => 'Semua yang aktif',
        'warga' => 'Warga saja',
        'anggota' => 'Anggota saja',
        'pilih' => 'Pilih orangnya',
    ];

    /** @var array<string, string> */
    public const LABEL_STATUS = ['draft' => 'Draf', 'aktif' => 'Ditagihkan', 'ditutup' => 'Ditutup'];

    /**
     * @return array<int, string>
     */
    public function kolomDiaudit(): array
    {
        return ['nama', 'nominal', 'target', 'tanggal_tutup', 'status'];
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
        return ['nominal' => 'integer', 'peserta' => 'array', 'tanggal_tutup' => 'date'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $kumpulan): void {
            if ($kumpulan->nominal < 1) {
                throw KasException::kumpulan('Jumlahnya harus lebih dari nol.');
            }

            // Sama seperti C-11: yang sudah ditagihkan tidak berubah nominalnya.
            if ($kumpulan->exists
                && $kumpulan->getOriginal('status') !== 'draft'
                && $kumpulan->isDirty(['nominal', 'target', 'peserta'])) {
                throw KasException::kumpulan('Kumpulan ini sudah ditagihkan, jadi jumlah dan orangnya tidak bisa diubah.');
            }
        });

        static::deleting(function (self $kumpulan): void {
            if ($kumpulan->invoices()->withTrashed()->exists()) {
                throw KasException::kumpulan('Kumpulan ini sudah punya tagihan, jadi tidak bisa dihapus. Batalkan saja.');
            }
        });
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
