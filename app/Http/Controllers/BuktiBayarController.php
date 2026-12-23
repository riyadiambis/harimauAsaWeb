<?php

namespace App\Http\Controllers;

use App\Models\MutasiKas;
use App\Models\Payment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bukti transfer memuat nama dan nomor rekening orang, jadi berkasnya di disk
 * privat dan hanya keluar lewat sini, sesudah policy menjawab boleh.
 */
class BuktiBayarController extends Controller
{
    public function __invoke(Payment $payment): StreamedResponse
    {
        Gate::authorize('view', $payment);

        return $this->kirim($payment->bukti_path);
    }

    /** Nota di buku kas. Yang boleh membukanya diputuskan MutasiKasPolicy. */
    public function nota(MutasiKas $mutasi): StreamedResponse
    {
        Gate::authorize('view', $mutasi);

        return $this->kirim($mutasi->bukti_path);
    }

    private function kirim(?string $path): StreamedResponse
    {
        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
