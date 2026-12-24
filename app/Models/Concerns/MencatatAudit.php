<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * B-10: perubahan wajib meninggalkan jejak (pelaku, waktu, nilai sebelum,
 * nilai sesudah).
 *
 * Dipasang sebagai event model dan bukan dipanggil manual dari controller,
 * supaya jalur mana pun ikut tercatat — panel Filament, seeder, tinker, maupun
 * job terjadwal. Kalau bergantung pada pemanggilan manual, satu jalur yang
 * terlewat berarti lubang diam-diam di audit.
 */
trait MencatatAudit
{
    /**
     * Alasan untuk perubahan berikutnya, sekali pakai (B-18). Diisi lewat
     * denganAlasan() sebelum save(), lalu dikosongkan begitu tertulis.
     */
    private ?string $alasanAudit = null;

    public function denganAlasan(?string $alasan): static
    {
        $this->alasanAudit = $alasan;

        return $this;
    }

    public static function bootMencatatAudit(): void
    {
        // Ketiga listener selalu didaftarkan, penyaringannya di dalam closure.
        // Menanyakan peristiwaDiaudit() di sini berarti membuat instance model
        // saat model itu sendiri sedang di-boot, dan Eloquent menolaknya.
        static::created(function (Model $model): void {
            if (! $model->mengauditPeristiwa('created')) {
                return;
            }

            $model->tulisAudit('dibuat', null, $model->nilaiDiaudit($model->getAttributes()));
        });

        static::updated(function (Model $model): void {
            if (! $model->mengauditPeristiwa('updated')) {
                return;
            }

            $sesudah = $model->nilaiDiaudit($model->getChanges());

            // getChanges() memberi JSON mentah, sedangkan getOriginal() sudah jadi larik.
            foreach ($sesudah as $kolom => $isi) {
                if (is_string($isi) && $model->hasCast($kolom, 'array')) {
                    $sesudah[$kolom] = json_decode($isi, true);
                }
            }

            // Perubahan di kolom yang tidak diawasi tidak menghasilkan baris.
            if ($sesudah === []) {
                return;
            }

            $sebelum = array_intersect_key($model->getOriginal(), $sesudah);

            $model->tulisAudit('diubah', $sebelum, $sesudah);
        });

        static::deleted(function (Model $model): void {
            if (! $model->mengauditPeristiwa('deleted')) {
                return;
            }

            $model->tulisAudit('dihapus', $model->nilaiDiaudit($model->getOriginal()), null);
        });
    }

    public function mengauditPeristiwa(string $peristiwa): bool
    {
        return in_array($peristiwa, $this->peristiwaDiaudit(), true);
    }

    /**
     * Kolom yang perubahannya wajib dicatat. Model yang memakai trait ini
     * harus menimpanya.
     *
     * @return array<int, string>
     */
    abstract public function kolomDiaudit(): array;

    /**
     * @return array<int, string>
     */
    public function peristiwaDiaudit(): array
    {
        return ['updated'];
    }

    /**
     * @param  array<string, mixed>  $atribut
     * @return array<string, mixed>
     */
    public function nilaiDiaudit(array $atribut): array
    {
        return array_intersect_key($atribut, array_flip($this->kolomDiaudit()));
    }

    /**
     * @param  array<string, mixed>|null  $sebelum
     * @param  array<string, mixed>|null  $sesudah
     */
    protected function tulisAudit(string $aksi, ?array $sebelum, ?array $sesudah): void
    {
        AuditLog::catat($aksi, static::class, (int) $this->getKey(), $sebelum, $sesudah, $this->alasanAudit);

        $this->alasanAudit = null;
    }
}
