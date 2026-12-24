<?php

namespace App\Http\Controllers;

use App\Models\KategoriMateri;
use App\Models\Materi;
use App\Support\Pedoman;
use Illuminate\View\View;

/**
 * Fitur 13: pustaka video jurus. Pintunya dijaga `can:tonton` di rute (BR-20).
 */
class MateriController extends Controller
{
    public function index(): View
    {
        return view('portal.materi', [
            'kategori' => KategoriMateri::query()
                ->whereHas('materi', fn ($q) => $q->where('terbit', true))
                ->with(['materi' => fn ($q) => $q->where('terbit', true)->orderBy('urutan')->orderBy('id')])
                ->orderBy('urutan')->orderBy('id')
                ->get(),
        ]);
    }

    /** BR-59: materi tiap kenaikan sabuk, untuk semua anggota yang masuk. */
    public function pedoman(): View
    {
        return view('portal.pedoman', [
            'jenjang' => Pedoman::ada() ? Pedoman::semua() : [],
            'kini' => auth()->user()->member?->tingkatan_urutan,
        ]);
    }

    public function show(string $slug): View
    {
        $materi = Materi::where('terbit', true)->where('slug', $slug)->with('kategori')->firstOrFail();

        $sekategori = Materi::where('terbit', true)->where('kategori_id', $materi->kategori_id)
            ->orderBy('urutan')->orderBy('id')->get();
        $ke = $sekategori->search(fn (Materi $m): bool => $m->is($materi));

        return view('portal.materi-baca', [
            'materi' => $materi,
            'berikutnya' => $sekategori->slice($ke + 1, 3)->values(),
        ]);
    }
}
