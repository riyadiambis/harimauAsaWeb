<?php

namespace App\Models;

use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Artikel dan pengumuman, dikelola Editor.
 */
#[Fillable(['tipe', 'judul', 'slug', 'ringkasan', 'konten', 'cover_path', 'status', 'visibilitas', 'penting', 'expired_at', 'published_at', 'author_id'])]
class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['penting' => 'boolean', 'expired_at' => 'date', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $post): void {
            $post->slug ??= Materi::slugUnik($post->judul, self::class);

            // Tanggal terbit yang pertama tidak bergeser saat tulisannya disunting.
            if ($post->status === 'terbit') {
                $post->published_at ??= now();
            }
        });

        static::creating(function (self $post): void {
            $post->author_id ??= auth()->id();
        });
    }

    /**
     * Yang boleh dibaca. Tamu hanya mendapat yang publik, dan pengumuman yang
     * sudah lewat tanggalnya hilang sendiri.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTampil(Builder $query, bool $sudahMasuk): void
    {
        $query->where('status', 'terbit')
            ->when(! $sudahMasuk, fn (Builder $q) => $q->where('visibilitas', 'publik'))
            ->where(fn (Builder $q) => $q->whereNull('expired_at')->orWhereDate('expired_at', '>=', today()))
            ->orderByDesc('published_at');
    }

    public function alamat(): string
    {
        return route($this->tipe === 'pengumuman' ? 'pengumuman' : 'artikel', $this->slug);
    }

    public function urlCover(): ?string
    {
        return $this->cover_path === null ? null : Storage::disk('public')->url($this->cover_path);
    }
}
