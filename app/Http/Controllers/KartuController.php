<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Support\Sabuk;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * BR-44: kartu anggota. QR-nya membuka halaman pemeriksaan, jadi foto kartu
 * lama tidak bisa mengaku aktif sesudah orangnya keluar.
 */
class KartuController extends Controller
{
    public function punyaku(Request $request): View
    {
        $member = $request->user()->member?->load(['ranting.wilayah', 'user']);
        abort_unless($member?->berhakKartu() ?? false, 404);

        return view('portal.kartu', [
            'member' => $member,
            'sabuk' => Sabuk::ke($member->tingkatan_urutan),
            'qr' => (new QRCode)->render(route('kartu.periksa', $member->kodeKartu())),
        ]);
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
