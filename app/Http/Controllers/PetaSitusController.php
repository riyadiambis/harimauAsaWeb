<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

/**
 * Peta situs untuk mesin pencari. Halaman anggota tidak pernah masuk sini.
 */
class PetaSitusController extends Controller
{
    public function __invoke(): Response
    {
        $alamat = collect(['beranda', 'profil', 'struktur', 'kabar', 'galeri', 'daftar', 'privasi'])
            ->map(fn (string $nama): array => [route($nama), null])
            ->concat(Post::tampil(false)->get()->map(fn (Post $p): array => [$p->alamat(), $p->updated_at]));

        $isi = $alamat->map(fn (array $a): string => '<url><loc>'.e($a[0]).'</loc>'
            .($a[1] ? '<lastmod>'.$a[1]->toDateString().'</lastmod>' : '').'</url>')->implode('');

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$isi.'</urlset>')
            ->header('Content-Type', 'application/xml');
    }
}
