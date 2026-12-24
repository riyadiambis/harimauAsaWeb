<?php

namespace App\Providers\Filament;

use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\PastikanDuaLangkah;
use App\Http\Middleware\PastikanSandiSudahDiganti;
use App\Support\AvatarInisial;
use Filament\Actions\Action;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // ->login() SENGAJA TIDAK DIPASANG. Aplikasi ini sudah punya satu
            // pintu masuk di /masuk, dan pintu itu yang memegang A-6 (akun
            // pending), A-12 (non_aktif & alumni), A-9 (batas percobaan), serta
            // A-8 (paksa ganti sandi). Mengaktifkan halaman masuk milik Filament
            // membuat pintu kedua yang tidak memeriksa satu pun dari itu, dan
            // sesi yang lahir di sana berlaku untuk seluruh aplikasi.
            //
            // Tamu yang membuka /admin diarahkan ke /masuk oleh
            // redirectGuestsTo() di bootstrap/app.php.
            ->colors([
                'primary' => Color::hex('#f2913d'),
                // Abu-abunya kebiruan, sama dengan warna tulisan di halaman anggota.
                'gray' => [
                    50 => '#f4f7fd', 100 => '#edf1fb', 200 => '#dbe4f8', 300 => '#c5d1ee', 400 => '#5f6f9c', 500 => '#46547c',
                    600 => '#3a476c', 700 => '#2f3b60', 800 => '#1a2d66', 900 => '#12214f', 950 => '#14214a',
                ],
            ])
            // Hurufnya sudah dibawa situs ini, jadi Inter bawaan tidak ikut diunduh.
            ->font('Plus Jakarta Sans', provider: LocalFontProvider::class)
            // Pindah menu hanya menukar isinya. Skrip dan gaya tidak dimuat ulang.
            ->spa()
            ->spaUrlExceptions(fn (): array => [url('/'), url('/dashboard'), url('/profil-saya'), url('/dua-langkah'), url('/keluar'), url('/laporan-kas*'), url('/buku-kas*'), url('/kas*')])
            ->darkMode(false)
            ->viteTheme('resources/css/panel.css')
            ->brandName('Harimau Asa')
            ->brandLogo(fn () => view('filament.logo'))
            ->sidebarWidth('17rem')
            ->maxContentWidth(Width::Full)
            ->favicon(asset('gambar/ikon-48.png'))
            ->defaultAvatarProvider(AvatarInisial::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // Tabnya sudah menunjukkan sedang di mana.
            ->breadcrumbs(false)
            // AccountWidget SENGAJA TIDAK dipasang. Widget bawaan itu merender
            // tombol keluarnya sendiri langsung ke filament()->getLogoutUrl()
            // di dalam view-nya, jadi ia tidak ikut override userMenuItems di
            // bawah dan menjadi pintu keluar kedua lewat POST /admin/logout.
            // getLogoutUrl() dipatok ke rute auth.logout panel dan tidak punya
            // hook konfigurasi, jadi mencabut widgetnya yang paling bersih.
            // Tombol keluar di panel memakai /keluar milik aplikasi, bukan
            // POST /admin/logout bawaan Filament. Keduanya sama-sama mengakhiri
            // sesi hari ini, tapi jalur Filament memanggil controller-nya
            // sendiri — begitu MasukController::destroy() dapat tambahan
            // (audit log keluar, pembersihan kode unik pembayaran), panel akan
            // diam-diam melewatinya.
            //
            // Closure-nya menerima Action bawaan dan hanya menukar URL-nya,
            // jadi label, ikon, dan ->postToUrl() Filament tetap terpakai.
            // Hurufnya dari situs ini sendiri. Warna dan bentuknya di resources/css/panel.css.
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => Blade::render('@fonts')
                ."<script data-navigate-once>navigator.serviceWorker?.register('/sw.js').catch(() => {})</script>")
            // Satu-satunya jalan ke halaman umum. Isinya tidak dicampur ke dasbor.
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => view('filament.lihat-web')->render())
            ->renderHook(PanelsRenderHook::CONTENT_START, fn (): string => view('filament.tab-menu')->render())
            ->userMenuItems([
                Action::make('portal')->label('Beranda saya')->icon(Heroicon::OutlinedHome)->url(fn (): string => route('dasbor')),
                Action::make('akun')->label('Profil dan kata sandi')->icon(Heroicon::OutlinedKey)->url(fn (): string => route('profil-saya')),
                // BR-62: Keluar hanya ada di Beranda saya, dengan konfirmasi.
                'logout' => fn (Action $action): Action => $action->url(route('keluar'))->hidden(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // A-8 berlaku di panel juga, bukan hanya di zona anggota.
            //
            // Sandi sementara dari A-7 disampaikan lewat WhatsApp — ia melewati
            // pihak ketiga dan bisa tertinggal di riwayat chat. A-8 memperpendek
            // umur sandi itu, dan justru pemegang hak akses yang paling berbahaya
            // kalau akunnya diambil orang. Tanpa baris ini pengurus yang sandinya
            // baru direset bisa langsung bekerja di /admin tanpa menggantinya.
            //
            // PastikanSandiSudahDiganti mengecualikan rute bernama `ganti-sandi.*`
            // dan `keluar`, jadi jalan keluarnya tetap terbuka. POST /admin/logout
            // tidak terpengaruh sama sekali: rutenya hidup di routes/web.php di
            // luar grup panel, dengan middleware `auth` saja.
            ->authMiddleware([
                Authenticate::class,
                PastikanAkunAktif::class,
                PastikanDuaLangkah::class,
                PastikanSandiSudahDiganti::class,
            ]);
    }
}
