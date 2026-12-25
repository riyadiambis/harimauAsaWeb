<?php

use App\Http\Controllers\Auth\CekUsernameController;
use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\Auth\DuaLangkahController;
use App\Http\Controllers\Auth\GantiSandiController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\MasukController;
use App\Http\Controllers\Auth\PerangkatController;
use App\Http\Controllers\BayarController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BuktiBayarController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\KabarAnggotaController;
use App\Http\Controllers\KabarController;
use App\Http\Controllers\KartuController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\KeberatanHadirController;
use App\Http\Controllers\KumpulanController;
use App\Http\Controllers\LaporanAnggotaController;
use App\Http\Controllers\LatihanSayaController;
use App\Http\Controllers\MateriController;
use App\Http\Controllers\PengingatController;
use App\Http\Controllers\PetaSitusController;
use App\Http\Controllers\ProfilSayaController;
use App\Http\Controllers\QrisController;
use App\Http\Controllers\StrukturController;
use App\Http\Controllers\UnduhLaporanController;
use App\Models\Materi;
use Illuminate\Support\Facades\Route;

// Beranda PUBLIK. Tidak ada middleware auth di sini, dan jangan ditambahkan.
//
// Aplikasi ini web profil perguruan yang sekaligus memuat portal anggota —
// sisi publiknya separuh alasan project ini ada (PRD bagian 1 dan bagian 3
// nomor 4), bukan pelengkap di belakang login. Peta situs PRD bagian 7 menaruh
// /, /profil, /struktur, /artikel, /pengumuman, /galeri, /daftar, dan /masuk
// di zona publik. Zona anggota dan /admin yang butuh login, bukan sebaliknya.
//
// Tidak ada pengalihan otomatis ke /admin bagi pemegang hak akses: semua orang
// melihat halaman yang sama, dan panel dicapai lewat tautan. Melempar orang
// keluar dari halaman publik menanamkan asumsi bahwa aplikasi ini tertutup, dan
// asumsi itu akan merembet saat halaman publik lain dikerjakan.
//
Route::get('/', BerandaController::class)->name('beranda');

// Kabar dan galeri. Tulisan khusus anggota disaring di Post::scopeTampil().
Route::get('/artikel', [KabarController::class, 'index'])->name('kabar');
Route::get('/artikel/{slug}', [KabarController::class, 'artikel'])->name('artikel');
Route::redirect('/pengumuman', '/artikel#pengumuman');
Route::redirect('/pengumuman-internal', '/artikel#pengumuman');
Route::get('/pengumuman/{slug}', [KabarController::class, 'pengumuman'])->name('pengumuman');
Route::get('/galeri', [KabarController::class, 'galeri'])->name('galeri');

// Fitur 09. Isi /profil dari AD/ART, isi /struktur dari panel.
Route::get('/profil', [StrukturController::class, 'profil'])->name('profil');
Route::view('/privasi', 'publik.privasi')->name('privasi');
Route::get('/peta-situs.xml', PetaSitusController::class)->name('peta-situs');
Route::get('/struktur', [StrukturController::class, 'struktur'])->name('struktur');

// BR-44: dibuka orang yang memindai kartu, jadi tanpa login.
Route::get('/kartu/{kode}', [KartuController::class, 'periksa'])->where('kode', '[A-Za-z0-9]{32}')->middleware('throttle:30,1')->name('kartu.periksa');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [DaftarController::class, 'create'])->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'store'])->middleware('throttle:daftar');

    Route::get('/masuk', [MasukController::class, 'create'])->name('masuk');
    Route::post('/masuk', [MasukController::class, 'store'])->middleware('throttle:masuk');
});

// BR-45. Kembalinya dipakai untuk masuk dan untuk menautkan, jadi di luar grup guest.
Route::get('/masuk/google', [GoogleController::class, 'masuk'])->middleware(['guest', 'throttle:20,1'])->name('google.masuk');
Route::get('/masuk/google/kembali', [GoogleController::class, 'kembali'])->middleware('throttle:20,1')->name('google.kembali');

// Di luar grup guest: halaman konfirmasi setelah daftar (A-4, tanpa auto-login).
Route::get('/daftar/selesai', [DaftarController::class, 'selesai'])->name('daftar.selesai');

// Tanpa sesi: kalau jalan bersamaan dengan kiriman formulirnya, ia ikut
// menghabiskan pesan galat yang seharusnya dibaca pendaftar.
Route::get('/cek-username', CekUsernameController::class)
    ->withoutMiddleware('web')
    ->middleware('throttle:cek-username')
    ->name('cek-username');

// 'sandi.diganti' (A-8) hanya di zona yang butuh login. Rute ganti sandi dan
// keluar dikecualikan di dalam middleware-nya sendiri supaya tidak terkunci.
Route::middleware(['auth', 'auth.session', 'dua.langkah', 'sandi.diganti'])->group(function () {
    // A-13: kode masuk dua langkah.
    Route::get('/kode-masuk', [DuaLangkahController::class, 'tanya'])->name('kode-masuk');
    Route::post('/kode-masuk', [DuaLangkahController::class, 'periksa'])->middleware('throttle:kode-masuk')->name('kode-masuk.periksa');
    Route::get('/dua-langkah', [DuaLangkahController::class, 'atur'])->name('dua-langkah');
    Route::get('/perangkat', [PerangkatController::class, 'index'])->name('perangkat');
    Route::delete('/perangkat', [PerangkatController::class, 'keluarkan'])->middleware('throttle:sandi')->name('perangkat.keluarkan');
    Route::post('/dua-langkah', [DuaLangkahController::class, 'pasang'])->middleware('throttle:kode-masuk')->name('dua-langkah.pasang');
    Route::delete('/dua-langkah', [DuaLangkahController::class, 'matikan'])->middleware('throttle:kode-masuk')->name('dua-langkah.matikan');

    Route::get('/google', [GoogleController::class, 'atur'])->name('google');
    Route::post('/google', [GoogleController::class, 'tautkan'])->middleware('throttle:sandi');
    Route::delete('/google', [GoogleController::class, 'lepas'])->middleware('throttle:sandi');

    Route::get('/ganti-sandi', [GantiSandiController::class, 'edit'])->name('ganti-sandi.edit');
    Route::put('/ganti-sandi', [GantiSandiController::class, 'update'])->middleware('throttle:sandi')->name('ganti-sandi.update');

    Route::post('/keluar', [MasukController::class, 'destroy'])->name('keluar');

    Route::get('/dashboard', DasborController::class)->name('dasbor');
    Route::view('/menjadi-warga', 'portal.menjadi-warga')->name('menjadi-warga');
    Route::get('/kumpulan', KumpulanController::class)->name('kumpulan');
    Route::get('/latihan', LatihanSayaController::class)->name('latihan');
    Route::post('/latihan/{latihan}/keberatan', KeberatanHadirController::class)->whereNumber('latihan')->middleware('throttle:10,1')->name('latihan.keberatan');
    Route::get('/pedoman', [MateriController::class, 'pedoman'])->name('pedoman');
    Route::get('/kartu', [KartuController::class, 'punyaku'])->name('kartu');
    Route::get('/kartu/langsung', [KartuController::class, 'langsung'])->middleware('throttle:30,1')->name('kartu.langsung');
    Route::post('/kartu/{kode}/hadir', [KartuController::class, 'hadir'])->where('kode', '[A-Za-z0-9]{32}')->middleware('throttle:60,1')->name('kartu.hadir');
    Route::post('/kartu', [KartuController::class, 'ganti'])->middleware('throttle:6,1')->name('kartu.ganti');

    // BR-57: Kartu Tanda Warga. Fotonya di disk privat.
    Route::get('/kartu-warga/{member}', [KartuController::class, 'lihat'])->whereNumber('member')->can('kelolaKartu', 'member')->name('kartu.lihat');
    Route::get('/kartu-warga/{member}/foto', [KartuController::class, 'foto'])->whereNumber('member')->can('kelolaKartu', 'member')->name('kartu.foto');
    Route::post('/kartu-warga/{member}/foto', [KartuController::class, 'pasangFoto'])->whereNumber('member')->can('kelolaKartu', 'member')->middleware('throttle:12,1')->name('kartu.foto.pasang');
    Route::delete('/kartu-warga/{member}/foto', [KartuController::class, 'hapusFoto'])->whereNumber('member')->can('kelolaKartu', 'member')->name('kartu.foto.hapus');

    Route::get('/profil-saya', [ProfilSayaController::class, 'edit'])->name('profil-saya');
    Route::put('/profil-saya', [ProfilSayaController::class, 'update'])->name('profil-saya.simpan');
    Route::get('/lengkapi-data', [ProfilSayaController::class, 'lengkapi'])->name('lengkapi-data');

    // BR-20: Warga dan pengelolanya. Anggota mendapat 403.
    Route::middleware('can:tonton,'.Materi::class)->group(function () {
        Route::get('/materi', [MateriController::class, 'index'])->name('materi');
        Route::get('/materi/{slug}', [MateriController::class, 'show'])->name('materi.baca');
    });

    Route::post('/pengingat', [PengingatController::class, 'nyalakan'])->middleware('throttle:12,1')->name('pengingat');
    Route::delete('/pengingat', [PengingatController::class, 'matikan'])->middleware('throttle:12,1');
    Route::get('/pengingat/isi', [PengingatController::class, 'isi'])->name('pengingat.isi');
    // Kabar di bingkai anggota. Halaman umumnya /artikel.
    Route::get('/kabar', [KabarAnggotaController::class, 'index'])->name('kabar-anggota');
    Route::get('/kabar/{slug}', [KabarAnggotaController::class, 'baca'])->name('kabar-anggota.baca');
    Route::get('/laporan-kas', LaporanAnggotaController::class)->name('laporan');
    Route::get('/laporan-kas/unduh', UnduhLaporanController::class)->name('laporan.unduh');

    // Kas milik sendiri. Siapa boleh membuka tagihan mana: InvoicePolicy::bayar().
    Route::get('/kas', [KasController::class, 'index'])->name('kas');
    Route::get('/kas/qris', [KasController::class, 'qris'])->name('kas.qris');
    Route::get('/kas/{invoice}/bayar', [BayarController::class, 'show'])->whereNumber('invoice')->name('kas.bayar');
    Route::get('/kas/{invoice}/kuitansi', [BayarController::class, 'kuitansi'])->whereNumber('invoice')->name('kas.kuitansi');
    Route::post('/kas/{invoice}/kode', [BayarController::class, 'kode'])->whereNumber('invoice')->middleware('throttle:bayar')->name('kas.kode');
    Route::post('/kas/{invoice}/bukti', [BayarController::class, 'bukti'])->whereNumber('invoice')->middleware('throttle:bayar')->name('kas.bukti.kirim');

    // QRIS otomatis lewat Midtrans.
    Route::post('/kas/{invoice}/qris', [QrisController::class, 'buat'])->whereNumber('invoice')->middleware('throttle:bayar')->name('kas.qris.buat');
    Route::get('/kas/qris/{qris}/gambar', [QrisController::class, 'gambar'])->whereNumber('qris')->name('kas.qris.gambar');
    Route::get('/kas/qris/{qris}/status', [QrisController::class, 'status'])->whereNumber('qris')->middleware('throttle:qris-status')->name('kas.qris.status');

    // Bukti transfer di disk privat. Yang boleh membukanya diputuskan PaymentPolicy.
    Route::get('/kas/bukti/{payment}', BuktiBayarController::class)->name('kas.bukti');
    Route::get('/buku-kas/nota/{mutasi}', [BuktiBayarController::class, 'nota'])->whereNumber('mutasi')->name('kas.nota');
});

Route::post('/midtrans/kabar', [QrisController::class, 'kabar'])->middleware('throttle:120,1')->name('midtrans.kabar');

// Menimpa POST /admin/logout milik Filament dengan jalur keluar aplikasi.
//
// Menu pengguna panel sudah diarahkan ke /keluar lewat userMenuItems(), tapi
// rute Filament-nya tetap terdaftar dan menganggur — jalur keluar kedua yang
// memanggil controllernya sendiri. Nama rutenya sengaja disamakan supaya
// filament()->getLogoutUrl() ikut menunjuk ke sini, termasuk dari view bawaan
// Filament yang memanggilnya langsung.
//
// Didaftarkan paling akhir: rute yang belakangan menang, baik untuk pencocokan
// URI maupun untuk route() berdasarkan nama.
Route::post('/admin/logout', [MasukController::class, 'destroy'])
    ->middleware('auth')
    ->name('filament.admin.auth.logout');
