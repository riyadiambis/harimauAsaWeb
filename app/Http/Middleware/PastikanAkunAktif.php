<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class PastikanAkunAktif
{
    /**
     * A-14: A-6 dan A-12 juga berlaku bagi yang sudah telanjur masuk. Begitu
     * dinonaktifkan, sesinya berakhir di permintaan berikutnya, tidak menunggu
     * orangnya keluar sendiri.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pesan = $request->user()?->member?->alasanTidakBolehMasuk();

        if ($pesan === null) {
            return $next($request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        abort_if($request->expectsJson(), 401, $pesan);

        return redirect()->route('masuk')->withErrors(['username' => $pesan]);
    }
}
