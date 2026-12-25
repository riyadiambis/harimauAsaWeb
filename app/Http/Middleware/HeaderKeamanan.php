<?php

namespace App\Http\Middleware;

use App\Support\Google;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Batas untuk browser: skrip hanya dari situs ini, halamannya tidak bisa
 * dibingkai situs lain, dan halaman orang yang sudah masuk tidak tersimpan di
 * browser. HSTS sengaja tidak dipasang selama alamatnya masih menumpang nama
 * host yang juga dipakai layanan lain tanpa https.
 */
class HeaderKeamanan
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $jawaban = $next($request);
        $kepala = $jawaban->headers;

        // Filament dan Livewire menulis skrip di dalam halaman. Halaman lain
        // tidak, jadi skrip yang terselip di sana tidak jalan.
        $skrip = $request->is('admin', 'admin/*') ? "'self' 'unsafe-inline' 'unsafe-eval'" : "'self' 'unsafe-eval' 'inline-speculation-rules'";

        $kepala->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            "script-src {$skrip}",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self' blob:",
            "worker-src 'self' blob:",
            "media-src 'self' blob:",
            'frame-src https://www.youtube-nocookie.com',
            "object-src 'none'",
            "base-uri 'self'",
            // Tombol tautkan Google berakhir di halaman Google.
            "form-action 'self'".(Google::aktif() ? ' https://accounts.google.com' : ''),
            "frame-ancestors 'self'",
        ]));
        $kepala->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Kamera hanya untuk panel. Panelnya satu dokumen (spa), jadi izinnya ikut
        // halaman panel mana pun yang pertama dibuka, bukan hanya halaman Pindai.
        $kamera = $request->is('admin', 'admin/*') ? '(self)' : '()';
        $kepala->set('Permissions-Policy', "camera={$kamera}, microphone=(), geolocation=(), payment=()");
        $kepala->set('X-Content-Type-Options', 'nosniff');
        $kepala->set('X-Frame-Options', 'SAMEORIGIN');

        // Sesudah keluar di HP pinjaman, tombol kembali tidak boleh memunculkan
        // lagi halaman kasnya.
        if (Auth::hasUser()) {
            $kepala->set('Cache-Control', 'no-store, private');
        }

        return $jawaban;
    }
}
