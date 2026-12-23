<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MasukRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasukController extends Controller
{
    private const GAGAL_PER_JAM = 30;

    private static function hashKosong(): string
    {
        return Cache::rememberForever('hash-kosong', fn (): string => Hash::make(Str::random(40)));
    }

    public function create(): View
    {
        return view('auth.masuk', [
            'tautanPengurus' => Setting::tautanPengurus('Halo, saya lupa kata sandi web Harimau Asa. Mohon dibantu.'),
        ]);
    }

    public function store(MasukRequest $request): RedirectResponse
    {
        $username = $request->validated('username');
        $kunci = 'masuk-gagal:'.$username;

        // A-9: berlaku untuk nama akun mana pun, terdaftar atau tidak, jadi
        // pesannya tidak membocorkan apa-apa.
        if (RateLimiter::tooManyAttempts($kunci, self::GAGAL_PER_JAM)) {
            throw ValidationException::withMessages([
                'username' => 'Terlalu banyak percobaan masuk ke akun ini. Coba lagi '.max(1, (int) ceil(RateLimiter::availableIn($kunci) / 60)).' menit lagi.',
            ]);
        }

        $user = User::where('username', $username)->first();

        // A-5: "username tidak terdaftar" dan "kata sandi salah" harus menghasilkan
        // pesan yang sama persis. Digabung dalam satu cabang supaya tidak mungkin
        // tanpa sengaja jadi dua pesan berbeda saat kode ini diubah nanti.
        // Hash tetap dihitung walau akunnya tidak ada, supaya lama jawabannya sama.
        $cocok = Hash::check($request->validated('password'), $user->password ?? self::hashKosong());

        if (! $user || ! $cocok) {
            RateLimiter::hit($kunci, 3600);

            throw ValidationException::withMessages([
                'username' => 'Username atau kata sandi salah.',
            ]);
        }

        // A-6 dan status tidak aktif. Diperiksa setelah kata sandi benar, jadi
        // bukan alat menebak username mana yang terdaftar.
        $penolakan = $user->member?->alasanTidakBolehMasuk();

        if ($penolakan !== null) {
            throw ValidationException::withMessages(['username' => $penolakan]);
        }

        Auth::login($user, $request->boolean('ingat_saya'));

        $request->session()->regenerate();

        // Kalau harus_ganti_sandi true, middleware PastikanSandiSudahDiganti yang
        // membelokkan ke /ganti-sandi pada request berikutnya (A-8).
        return redirect()->intended($user->halamanAwal());
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }
}
