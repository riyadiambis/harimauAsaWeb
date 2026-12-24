<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Post;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Fitur 07: halaman pertama sesudah masuk. Warga melihat rumah kas, Anggota
 * melihat arah latihannya.
 */
class DasborController extends Controller
{
    public function __invoke(Request $request): View|RedirectResponse
    {
        $user = $request->user()->load('member.ranting');

        if ($request->session()->pull('tawari_lengkapi') && $user->perluMelengkapi()) {
            return redirect()->route('lengkapi-data');
        }

        $tagihan = Invoice::query()
            ->where('user_id', $user->id)
            ->where('status', '!=', 'dibatalkan')
            ->with(['period', 'kumpulan', 'items', 'payments' => fn ($bayar) => $bayar->latest('id')])
            ->oldest('id')
            ->get();

        return view('portal.dasbor', [
            'user' => $user,
            'member' => $user->member,
            'qr' => $user->member?->berhakKartu() ? (new QRCode)->render(route('kartu.periksa', $user->member->kodeKartu())) : null,
            'belum' => $tagihan->where('status', 'pending')->values(),
            'diperiksa' => $tagihan->where('status', 'menunggu_verifikasi')->values(),
            'adaTagihan' => $tagihan->isNotEmpty(),
            'pengumuman' => Post::tampil(true)->where('tipe', 'pengumuman')->reorder()
                ->orderByDesc('penting')->orderByDesc('published_at')->limit(3)->get(),
        ]);
    }
}
