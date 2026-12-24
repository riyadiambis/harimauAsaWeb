<?php

namespace App\Providers;

use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->batasiPercobaan();

        // BR-56: dibaca dan dihapus DasborController.
        Event::listen(Login::class, fn () => session()->put('tawari_lengkapi', true));
    }

    /**
     * Batas laju untuk alur autentikasi.
     */
    private function batasiPercobaan(): void
    {
        TrustProxies::at(config('app.proxy_tepercaya'));
        TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        // Longgar untuk satu ranting yang mendaftar ramai-ramai dari wifi yang
        // sama, sempit untuk mesin yang membuat akun palsu.
        RateLimiter::for('daftar', function (Request $request) {
            return Limit::perHour(20)->by($request->ip())->response(function () {
                return back()->withInput(request()->except('password', 'password_confirmation'))->withErrors([
                    'username' => 'Terlalu banyak pendaftaran dari jaringan ini. Coba lagi satu jam lagi.',
                ]);
            });
        });

        RateLimiter::for('masuk', function (Request $request) {
            $tolak = fn () => back()->withErrors(['username' => 'Terlalu banyak percobaan masuk. Coba lagi dalam satu menit.']);
            $username = $request->input('username');

            // A-9: sempit per akun, longgar per jaringan, karena satu ranting
            // sering memakai wifi yang sama. Yang menebak satu akun dari banyak
            // jaringan ditahan MasukController.
            return [
                Limit::perMinute(5)->by('akun-'.(is_string($username) ? Str::lower($username) : '').'-'.$request->ip())->response($tolak),
                Limit::perMinute(30)->by('jaringan-'.$request->ip())->response($tolak),
            ];
        });

        // Menebak sandi lama dari perangkat yang sudah terbuka.
        RateLimiter::for('sandi', fn (Request $request) => Limit::perMinute(5)->by('sandi-'.($request->user()?->id ?: $request->ip()))
            ->response(fn () => back()->withErrors(['sandi' => 'Terlalu banyak percobaan. Coba lagi satu menit lagi.', 'sandi_lama' => 'Terlalu banyak percobaan. Coba lagi satu menit lagi.'])));

        // Endpoint cek ketersediaan username memang harus menjawab "sudah dipakai
        // atau belum" (A-1), jadi ia membocorkan username mana yang terdaftar.
        // Dibatasi supaya tidak praktis dipakai memanen daftar username.
        // Kode bayar cuma 99 yang bisa aktif bersamaan (BR-6), jadi satu orang
        // tidak boleh bisa menghabiskannya dengan menekan tombol berulang-ulang.
        RateLimiter::for('bayar', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip())->response(function () {
                return back()->with('galat', 'Terlalu sering dicoba. Tunggu satu menit, lalu coba lagi.');
            });
        });

        // A-13: enam angka hanya aman kalau tidak bisa ditebak beruntun.
        RateLimiter::for('kode-masuk', fn (Request $request) => Limit::perMinute(5)->by('kode-'.($request->user()?->id ?: $request->ip()))
            ->response(fn () => back()->withErrors(['kode' => 'Terlalu banyak percobaan. Coba lagi satu menit lagi.'])));

        // Halaman bayar bertanya tiap lima detik, jadi dua tab pun masih muat.
        RateLimiter::for('qris-status', fn (Request $request) => Limit::perMinute(40)->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('cek-username', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
