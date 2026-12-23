<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Setting;
use App\Support\Kas\RumahKas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fitur 05: riwayat kas milik sendiri. Id orang tidak pernah diterima dari
 * alamatnya, jadi tidak ada yang bisa membuka riwayat orang lain dari sini.
 */
class KasController extends Controller
{
    public function index(Request $request): View
    {
        $tagihan = Invoice::query()
            ->where('user_id', $request->user()->id)
            ->where('status', '!=', 'dibatalkan')
            ->with(['period', 'items', 'payments' => fn ($bayar) => $bayar->latest('id')])
            ->get()
            ->sortByDesc(fn (Invoice $i): string => $i->period
                ? sprintf('%04d-%02d', $i->period->tahun, $i->period->bulan)
                : $i->created_at->format('Y-m'))
            ->values();

        $tahunAda = $tagihan->pluck('period.tahun')->filter()->push(now()->year)->unique()->sort()->values();
        $tahun = $request->integer('tahun');
        $tahun = $tahunAda->contains($tahun) ? $tahun : now()->year;

        // Yang paling lama menunggak ditawarkan lebih dulu.
        $belum = $tagihan->where('status', 'pending')->last();
        $dipilih = $tagihan->firstWhere('id', $request->integer('tagihan')) ?? $belum ?? $tagihan->first();

        return view('kas.index', [
            'tagihan' => $tagihan,
            'dipilih' => $dipilih,
            'belum' => $belum,
            'tahun' => $tahun,
            'tahunAda' => $tahunAda,
            'jendela' => RumahKas::jendela($tagihan, $tahun),
            'wajibIuran' => in_array(
                $request->user()->member?->tingkat_keanggotaan,
                Setting::nilai('tingkat_wajib_iuran'),
                true,
            ),
        ]);
    }

    /**
     * QRIS di disk privat: hanya yang sudah masuk yang bisa mengambilnya.
     */
    public function qris(): StreamedResponse
    {
        $berkas = Setting::nilai('qris_path');

        abort_if($berkas === null || ! Storage::disk('local')->exists($berkas), 404);

        return Storage::disk('local')->response($berkas, 'qris-harimau-asa.'.pathinfo($berkas, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
