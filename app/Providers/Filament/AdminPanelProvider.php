<?php

namespace App\Providers\Filament;

use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\PastikanDuaLangkah;
use App\Http\Middleware\PastikanSandiSudahDiganti;
use App\Support\AvatarInisial;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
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
            ])
            ->brandName('Harimau Asa')
            ->sidebarWidth('17rem')
            ->maxContentWidth(Width::Full)
            ->favicon(asset('gambar/logo.png'))
            ->defaultAvatarProvider(AvatarInisial::class)
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->navigationGroups(['Konten', 'Kas', 'Latihan', 'Struktur', 'Cabang & ranting', 'Sistem'])
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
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
            // Kolom angka memakai ->fontFamily(FontFamily::Mono), yang membaca
            // var(--mono-font-family). Sejak desain baru aplikasi ini tidak lagi
            // memuat font mono, jadi variabelnya diarahkan ke font isi yang
            // berkasnya memang ada. Tanpa ini angkanya jatuh ke font bawaan browser.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('@fonts')
                    .'<style>:root{'
                    ."--mono-font-family:'Plus Jakarta Sans',ui-sans-serif,system-ui,sans-serif;"
                    // Teks panel bawaannya 14px dan 12px, terlalu kecil untuk dibaca.
                    .'--text-sm:1rem;--text-xs:.9375rem}'
                    // Abu-abu bawaannya di bawah kontras 4,5 banding 1.
                    .'.fi-ta-placeholder,.fi-in-placeholder{color:#52525c}.dark .fi-ta-placeholder,.dark .fi-in-placeholder{color:#b4b4be}'
                    .'.fi-font-mono{font-variant-numeric:tabular-nums}</style>',
            )
            ->userMenuItems([
                'logout' => fn (Action $action): Action => $action->url(route('keluar')),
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
