<?php

namespace App\Models;

use Database\Factories\GalleryItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable(['path', 'path_thumb', 'keterangan', 'urutan', 'uploaded_by'])]
class GalleryItem extends Model
{
    /** @use HasFactory<GalleryItemFactory> */
    use HasFactory, SoftDeletes;

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function urlKecil(): string
    {
        return Storage::disk('public')->url($this->path_thumb);
    }
}
