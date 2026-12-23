<?php

namespace App\Http\Controllers;

use App\Exceptions\KasException;
use App\Models\Invoice;
use App\Models\Qris;
use App\Support\Kas\PembayaranQris;
use App\Support\Midtrans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * Bayar lewat QRIS Midtrans: buat kodenya, tampilkan gambarnya, tunggu uangnya.
 */
class QrisController extends Controller
{
    public function buat(Request $request, Invoice $invoice, PembayaranQris $layanan, Midtrans $midtrans): RedirectResponse
    {
        Gate::authorize('bayar', $invoice);
        abort_unless($midtrans->tersediaUntuk($request->user()), 404);

        try {
            $layanan->buat($invoice);
        } catch (KasException $e) {
            return redirect()->route('kas.bayar', $invoice)->with('galat', $e->getMessage());
        }

        return redirect()->route('kas.bayar', $invoice);
    }

    public function gambar(Qris $qris): Response
    {
        Gate::authorize('bayar', $qris->invoice);
        abort_unless($qris->status === 'menunggu' && $qris->habis_at->isFuture(), 404);

        return response($qris->gambar(), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="qris-harimau-asa.png"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Ditanya halaman bayar tiap beberapa detik selama QR-nya tampil. */
    public function status(Qris $qris, PembayaranQris $layanan): JsonResponse
    {
        Gate::authorize('bayar', $qris->invoice);

        return response()->json(['status' => $layanan->periksa($qris)->status])->header('Cache-Control', 'no-store');
    }

    /**
     * Kabar dari Midtrans. Isinya hanya dipakai untuk tahu QR mana yang perlu
     * ditanyakan, jadi kabar palsu paling jauh memicu satu pertanyaan.
     */
    public function kabar(Request $request, PembayaranQris $layanan): JsonResponse
    {
        $orderId = $request->input('order_id');
        $qris = is_string($orderId) ? Qris::firstWhere('order_id', $orderId) : null;

        if ($qris !== null) {
            $layanan->periksa($qris);
        }

        return response()->json(['diterima' => true]);
    }
}
