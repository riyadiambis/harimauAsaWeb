<?php

namespace App\Models;

use Database\Factories\MateriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * BR-20: video jurus khusus Warga, disimpan di YouTube sebagai unlisted.
 */
#[Fillable(['kategori_id', 'judul', 'slug', 'deskripsi', 'youtube_id', 'urutan', 'terbit', 'dibuat_oleh'])]
class Materi extends Model
{
    /** @use HasFactory<MateriFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'materi';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['terbit' => 'boolean', 'urutan' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $materi): void {
            $materi->slug ??= self::slugUnik($materi->judul, self::class);
        });

        static::creating(function (self $materi): void {
            $materi->dibuat_oleh ??= auth()->id();
        });
    }

    /**
     * Slug tidak berubah saat judulnya disunting, supaya tautan yang sudah
     * dibagikan tetap jalan.
     *
     * @param  class-string<Model>  $model
     */
    public static function slugUnik(string $judul, string $model): string
    {
        $dasar = Str::slug(Str::limit($judul, 100, '')) ?: 'materi';
        $slug = $dasar;

        for ($i = 2; $model::withoutGlobalScopes()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$dasar}-{$i}";
        }

        return $slug;
    }

    /**
     * Mengambil ID video dari tautan YouTube bentuk apa pun, atau dari ID-nya
     * langsung. Null kalau bukan keduanya.
     */
    public static function idYoutube(?string $tautan): ?string
    {
        $tautan = trim((string) $tautan);

        if (preg_match('/^[\w-]{11}$/', $tautan) === 1) {
            return $tautan;
        }

        $pola = '~^(?:https?://)?(?:www\.|m\.)?(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/))([\w-]{11})(?![\w-])~';

        return preg_match($pola, $tautan, $cocok) === 1 ? $cocok[1] : null;
    }

    /**
     * @return BelongsTo<KategoriMateri, $this>
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMateri::class, 'kategori_id');
    }
}
