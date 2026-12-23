<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\DuaLangkah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * A-13: memasang, mematikan, dan meminta kode masuk dua langkah.
 */
class DuaLangkahController extends Controller
{
    public function __construct(private DuaLangkah $duaLangkah) {}

    public function tanya(Request $request): View|RedirectResponse
    {
        return $this->duaLangkah->perluKode($request->user()) ? view('auth.kode-masuk') : redirect($request->user()->halamanAwal());
    }

    public function periksa(Request $request): RedirectResponse
    {
        $kode = $this->kode($request);

        if (! $this->duaLangkah->cocok($request->user(), $kode)) {
            throw $this->salah();
        }

        $request->session()->regenerate();
        $this->duaLangkah->tandaiLulus($request->user()->refresh());

        return redirect()->intended($request->user()->halamanAwal());
    }

    public function atur(Request $request): View
    {
        $user = $request->user();

        return view('portal.dua-langkah', [
            'sejak' => $user->dua_langkah_sejak,
            'gambar' => $user->dua_langkah_sejak === null ? $this->duaLangkah->gambarCalon($user) : null,
            'tautan' => $user->dua_langkah_sejak === null ? $this->duaLangkah->tautanCalon($user) : null,
            'kunci' => $user->dua_langkah_sejak === null ? $this->duaLangkah->calon() : null,
        ]);
    }

    public function pasang(Request $request): RedirectResponse
    {
        $kode = $this->kode($request);
        abort_if($request->user()->dua_langkah_sejak !== null, 409);

        if (! $this->duaLangkah->pasang($request->user(), $kode)) {
            throw $this->salah();
        }

        return redirect()->route('dua-langkah')->with('status', 'Kode masuk dua langkah sudah menyala.');
    }

    public function matikan(Request $request): RedirectResponse
    {
        $kode = $this->kode($request);

        if (! $this->duaLangkah->cocok($request->user(), $kode)) {
            throw $this->salah();
        }

        DuaLangkah::matikan($request->user()->refresh());

        return redirect()->route('dua-langkah')->with('status', 'Kode masuk dua langkah sudah dimatikan.');
    }

    /** Aplikasi autentikator sering menampilkannya dengan spasi di tengah. */
    private function kode(Request $request): string
    {
        $request->merge(['kode' => preg_replace('/\s+/', '', is_string($request->input('kode')) ? $request->input('kode') : '')]);

        return $request->validate(['kode' => ['required', 'digits:6']], [
            'kode.required' => 'Isi enam angka dari aplikasi autentikator.',
            'kode.digits' => 'Kodenya enam angka.',
        ])['kode'];
    }

    private function salah(): ValidationException
    {
        return ValidationException::withMessages(['kode' => 'Kodenya tidak cocok atau sudah dipakai. Tunggu kode berikutnya, lalu coba lagi.']);
    }
}
