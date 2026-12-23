<?php

namespace App\Http\Controllers;

use App\Support\Kas\BukuKas;
use App\Support\Kas\Laporan;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * BR-36: ringkasan kas yang bisa dilihat anggota. Hanya jumlah. Nama orang,
 * keterangan transaksi, dan nota sengaja tidak dikirim ke tampilannya.
 */
class LaporanAnggotaController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()->bolehLihatLaporan(), 403);

        $tahunAda = Laporan::tahunAda();
        $tahun = $request->integer('tahun');
        $tahun = isset($tahunAda[$tahun]) ? $tahun : now()->year;
        $triwulan = $request->integer('triwulan');
        $triwulan = $triwulan >= 1 && $triwulan <= 4 ? $triwulan : now()->quarter;

        $laporan = new Laporan($tahun, $triwulan);

        return view('portal.laporan', [
            'tahunAda' => $tahunAda,
            'tahun' => $tahun,
            'triwulan' => $triwulan,
            'label' => $laporan->label(),
            'arus' => $laporan->arus(),
            'tagihan' => $laporan->tagihan()->concat($laporan->kumpulan()),
            'cocok' => app(BukuKas::class)->pencocokanTerakhir(),
        ]);
    }
}
