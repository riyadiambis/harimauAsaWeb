<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Google;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * BR-45: Google hanya pintu masuk untuk akun yang sudah ada. Akun baru tetap
 * lewat pendaftaran dan persetujuan pengurus.
 */
class GoogleController extends Controller
{
    public function masuk(): RedirectResponse
    {
        abort_unless(Google::aktif(), 404);

        return redirect()->away(Google::mulai('masuk'));
    }

    public function atur(Request $request): View
    {
        abort_unless(Google::aktif() || $request->user()->google_id !== null, 404);

        return view('portal.google', ['user' => $request->user()]);
    }

    /** Sandi diminta dulu, supaya HP yang tertinggal terbuka tidak bisa dipasangi pintu masuk orang lain. */
    public function tautkan(Request $request): RedirectResponse
    {
        abort_unless(Google::aktif(), 404);
        $this->periksaSandi($request);

        return redirect()->away(Google::mulai('tautkan', $request->user()->id));
    }

    public function lepas(Request $request): RedirectResponse
    {
        $this->periksaSandi($request);
        $request->user()->tautkanGoogle(null);

        return redirect()->route('google')->with('status', 'Akun Google sudah dilepas. Masuknya pakai username dan kata sandi.');
    }

    public function kembali(Request $request): RedirectResponse
    {
        abort_unless(Google::aktif(), 404);
        $sesi = Google::ambilSesi($request->string('state')->value());
        $tautkan = $sesi !== null && $sesi['tujuan'] === 'tautkan';
        $gagal = fn (string $pesan): RedirectResponse => $tautkan
            ? redirect()->route('google')->withErrors(['sandi' => $pesan])
            : redirect()->route('masuk')->withErrors(['username' => $pesan]);

        if ($sesi === null) {
            return $gagal('Waktunya habis atau halamannya sudah dipakai. Coba lagi dari awal.');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            return $gagal('Masuk dengan Google dibatalkan.');
        }

        $identitas = Google::identitas($request->string('code')->value(), $sesi);

        if ($identitas === null) {
            return $gagal('Google sedang tidak bisa dipakai. Coba lagi, atau pakai username dan kata sandi.');
        }

        $pemilik = User::where('google_id', $identitas['id'])->first();

        return $tautkan ? $this->simpanTautan($request, $sesi, $identitas, $pemilik, $gagal) : $this->masukkan($request, $pemilik, $gagal);
    }

    /**
     * @param  array{user: ?int}  $sesi
     * @param  array{id: string, email: ?string}  $identitas
     */
    private function simpanTautan(Request $request, array $sesi, array $identitas, ?User $pemilik, callable $gagal): RedirectResponse
    {
        $user = $request->user();

        if ($user === null || $user->id !== $sesi['user']) {
            return redirect()->route('masuk')->withErrors(['username' => 'Masuk dulu, lalu tautkan lagi akun Googlenya.']);
        }

        if (User::withTrashed()->where('google_id', $identitas['id'])->whereKeyNot($user->id)->exists()) {
            return $gagal('Akun Google itu sudah dipakai anggota lain. Pilih akun Google yang berbeda.');
        }

        $user->tautkanGoogle($identitas['id'], $identitas['email']);

        return redirect()->route('google')->with('status', 'Akun Google sudah ditautkan. Lain kali kamu bisa masuk dengan Google.');
    }

    private function masukkan(Request $request, ?User $user, callable $gagal): RedirectResponse
    {
        if ($user === null) {
            return $gagal('Akun Google ini belum ditautkan. Masuk dulu pakai username, lalu tautkan di Profil saya.');
        }

        $penolakan = $user->member?->alasanTidakBolehMasuk();

        if ($penolakan !== null) {
            return $gagal($penolakan);
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Kode dua langkah dan wajib ganti sandi tetap berlaku lewat middleware.
        return redirect()->intended($user->halamanAwal());
    }

    private function periksaSandi(Request $request): void
    {
        $request->validate(['sandi' => ['required', 'string', 'current_password']], [
            'sandi.required' => 'Isi kata sandimu dulu.',
            'sandi.current_password' => 'Kata sandinya salah.',
        ]);
    }
}
