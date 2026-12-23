<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\Post;
use App\Models\Ranting;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(): View
    {
        return view('beranda', [
            'kabar' => Post::tampil(auth()->check())->limit(3)->get(),
            'tempatLatihan' => Ranting::where(fn ($q) => $q->whereNotNull('jadwal_latihan')->orWhereNotNull('tempat_latihan'))->orderBy('urutan')->get(),
            'galeri' => GalleryItem::orderBy('urutan')->limit(4)->get(),
        ]);
    }
}
