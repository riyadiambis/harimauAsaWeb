<?php

namespace App\Http\Controllers;

use App\Models\GalleryItem;
use App\Models\Post;
use Illuminate\View\View;

/**
 * Halaman publik untuk tulisan Editor dan foto kegiatan.
 */
class KabarController extends Controller
{
    public function index(): View
    {
        return view('kabar.index', [
            'pengumuman' => Post::tampil(auth()->check())->where('tipe', 'pengumuman')->reorder()
                ->orderByDesc('penting')->orderByDesc('published_at')->limit(20)->get(),
            'artikel' => Post::tampil(auth()->check())->where('tipe', 'artikel')->paginate(9),
        ]);
    }

    public function artikel(string $slug): View
    {
        return $this->tampilkan('artikel', $slug);
    }

    public function pengumuman(string $slug): View
    {
        return $this->tampilkan('pengumuman', $slug);
    }

    public function galeri(): View
    {
        return view('kabar.galeri', ['foto' => GalleryItem::orderBy('urutan')->paginate(24)]);
    }

    /**
     * Draf, yang kedaluwarsa, dan yang khusus anggota sama-sama 404 bagi yang
     * tidak berhak, jadi keberadaannya tidak bocor lewat kode jawabannya.
     */
    private function tampilkan(string $tipe, string $slug): View
    {
        $post = Post::tampil(auth()->check())->where('tipe', $tipe)->where('slug', $slug)->firstOrFail();

        return view('kabar.baca', [
            'post' => $post,
            'lain' => Post::tampil(auth()->check())->whereKeyNot($post->id)->limit(3)->get(),
        ]);
    }
}
