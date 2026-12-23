<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fitur 08: kumpulan yang ditagihkan ke orang yang sedang masuk.
 */
class KumpulanController extends Controller
{
    public function __invoke(Request $request): View
    {
        $tagihan = Invoice::query()
            ->where('user_id', $request->user()->id)
            ->where('tipe', 'kumpulan')
            ->where('status', '!=', 'dibatalkan')
            ->with(['kumpulan', 'payments' => fn ($bayar) => $bayar->latest('id')])
            ->latest('id')
            ->get();

        return view('portal.kumpulan', [
            'belum' => $tagihan->where('status', 'pending'),
            'lainnya' => $tagihan->where('status', '!=', 'pending'),
        ]);
    }
}
