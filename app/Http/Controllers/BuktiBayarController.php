<?php

namespace App\Http\Controllers;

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

        abort_if($payment->bukti_path === null || ! Storage::disk('local')->exists($payment->bukti_path), 404);

        return Storage::disk('local')->response($payment->bukti_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
