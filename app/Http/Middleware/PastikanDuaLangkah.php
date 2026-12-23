<?php

namespace App\Http\Middleware;

use App\Support\DuaLangkah;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanDuaLangkah
{
    public function __construct(private DuaLangkah $duaLangkah) {}

    /**
     * A-13: yang memasang kode dua langkah belum dianggap masuk sampai kodenya
     * benar. Termasuk yang masuk lagi lewat "Ingat saya".
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $this->duaLangkah->perluKode($user) && ! $request->routeIs('kode-masuk*', 'keluar')) {
            abort_if($request->expectsJson(), 403, 'Masukkan kode masuk dulu.');

            return redirect()->guest(route('kode-masuk'));
        }

        return $next($request);
    }
}
