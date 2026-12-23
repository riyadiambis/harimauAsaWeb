<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Kabar di dalam bingkai anggota. Pengumuman didahulukan, karena anggota datang
 * mencari yang perlu diketahui. Halaman umumnya tetap di /artikel.
 */
class KabarAnggotaController extends Controller
{
    private const PILIHAN = ['semua' => 'Semua', 'pengumuman' => 'Pengumuman', 'artikel' => 'Artikel', 'anggota' => 'Khusus anggota'];

    public function index(Request $request): View
    {
        $isi = $request->query('isi');
        $isi = is_string($isi) && isset(self::PILIHAN[$isi]) ? $isi : 'semua';

        return view('portal.kabar', [
            'pilihan' => self::PILIHAN,
            'isi' => $isi,
            'daftar' => Post::tampil(true)
                ->when(in_array($isi, ['pengumuman', 'artikel'], true), fn ($q) => $q->where('tipe', $isi))
                ->when($isi === 'anggota', fn ($q) => $q->where('visibilitas', 'anggota'))
                ->reorder()->orderByDesc('penting')->orderByDesc('published_at')->orderByDesc('id')
                ->paginate(12)->withQueryString(),
        ]);
    }

    public function baca(string $slug): View
    {
        $post = Post::tampil(true)->where('slug', $slug)->firstOrFail();

        return view('portal.kabar-baca', [
            'post' => $post,
            'lain' => Post::tampil(true)->whereKeyNot($post->id)->limit(4)->get(),
        ]);
    }
}
