<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Rules\GambarAsli;
use App\Support\GambarPublik;
use App\Support\Sabuk;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * BR-44: kartu anggota. QR-nya membuka halaman pemeriksaan, jadi foto kartu
 * lama tidak bisa mengaku aktif sesudah orangnya keluar.
 */
class KartuController extends Controller
{
    public function punyaku(Request $request): View
    {
        $member = $request->user()->member;
        abort_if($member === null, 404);

        return $this->lihat($member);
    }

    /** Kartu satu orang, dibuka pemiliknya atau pengurus anggota. */
    public function lihat(Member $member): View
    {
        $member->load(['ranting.wilayah', 'user']);
        abort_unless($member->berhakKartu(), 404);

        return view('portal.kartu', [
            'member' => $member,
            'milikku' => $member->user_id === auth()->id(),
            'sabuk' => Sabuk::ke($member->tingkatan_urutan),
            'qr' => (new QRCode)->render(route('kartu.periksa', $member->kodeKartu())),
        ]);
    }

    public function foto(Member $member): StreamedResponse
    {
        abort_if($member->foto_kartu === null || ! Storage::disk('local')->exists($member->foto_kartu), 404);

        return Storage::disk('local')->response($member->foto_kartu, 'foto-kartu.webp', ['Cache-Control' => 'private, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function pasangFoto(Request $request, Member $member): RedirectResponse
    {
        abort_unless($member->berhakKartu(), 404);
        $request->validate(['foto' => ['required', 'file', 'max:8192', new GambarAsli]], [
            'foto.required' => 'Pilih fotonya dulu.',
            'foto.uploaded' => 'Fotonya terlalu besar. Pilih yang di bawah 2 MB.',
            'foto.max' => 'Fotonya terlalu besar. Pilih yang di bawah 2 MB.',
        ]);

        $lama = $member->foto_kartu;
        $member->foto_kartu = GambarPublik::simpan($request->file('foto'), 'foto-kartu', 600, 'local', 0.65);
        $member->save();

        if ($lama !== null) {
            Storage::disk('local')->delete($lama);
        }

        return $this->kembali($member)->with('status', 'Foto terpasang di kartu.');
    }

    public function hapusFoto(Member $member): RedirectResponse
    {
        if ($member->foto_kartu !== null) {
            Storage::disk('local')->delete($member->foto_kartu);
            $member->foto_kartu = null;
            $member->save();
        }

        return $this->kembali($member)->with('status', 'Foto dihapus dari kartu.');
    }

    private function kembali(Member $member): RedirectResponse
    {
        return $member->user_id === auth()->id() ? redirect()->route('kartu') : redirect()->route('kartu.lihat', $member);
    }

    public function ganti(Request $request): RedirectResponse
    {
        $member = $request->user()->member;
        abort_unless($member?->berhakKartu() ?? false, 404);
        $member->kodeKartu(baru: true);

        return redirect()->route('kartu')->with('status', 'Kode QR diganti. Yang lama tidak berlaku lagi.');
    }

    public function periksa(string $kode): Response
    {
        $member = Member::with(['user', 'ranting'])->where('kode_kartu', $kode)->first();
        $sah = $member?->berhakKartu() ?? false;

        return response()
            ->view('publik.kartu', ['member' => $sah ? $member : null, 'sabuk' => $sah ? Sabuk::ke($member->tingkatan_urutan) : null], $sah ? 200 : 404)
            ->withHeaders(['X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store, private']);
    }
}
