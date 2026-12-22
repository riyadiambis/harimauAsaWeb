<?php

namespace App\Models;

use App\Exceptions\HapusIndukException;
use Database\Factories\KategoriMateriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'slug', 'urutan'])]
class KategoriMateri extends Model
{
    /** @use HasFactory<KategoriMateriFactory> */
    use HasFactory;

    protected $table = 'kategori_materi';

    protected static function booted(): void
    {
        static::saving(function (self $kategori): void {
            $kategori->slug ??= Materi::slugUnik($kategori->nama, self::class);
        });

        static::deleting(function (self $kategori): void {
            $jumlah = $kategori->materi()->withTrashed()->count();

            if ($jumlah > 0) {
                throw HapusIndukException::kategoriMasihPunyaMateri($kategori->nama, $jumlah);
            }
        });
    }

    /**
     * @return HasMany<Materi, $this>
     */
    public function materi(): HasMany
    {
        return $this->hasMany(Materi::class, 'kategori_id');
    }
}
