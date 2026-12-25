<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\Latihan;
use App\Models\Member;
use App\Rules\GambarAsli;
use App\Support\GambarPublik;
use App\Support\KodeLangsung;
use App\Support\Pengesahan;
use chillerlan\QRCode\QRCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * BR-44: kartu anggota. QR-nya membuka halaman pemeriksaan, jadi foto kartu
 * lama tidak bisa mengaku aktif sesudah orangnya keluar.
 */
class KartuController extends Controller
{
    /** Halaman pindai tidak disimpan browser dan tidak masuk mesin pencari. */
    private const KEPALA = ['X-Robots-Tag' => 'noindex, nofollow', 'Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store, private'];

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
            'sah' => Pengesahan::sah($member),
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
        $member->dipindai_kali = 0;
        $member->dipindai_terakhir = null;
        $member->kodeKartu(baru: true);

        return redirect()->route('kartu')->with('status', 'Kode QR diganti. Yang lama tidak berlaku lagi.');
    }

    /** BR-64: QR berumur pendek untuk layar pemiliknya. */
    public function langsung(Request $request): JsonResponse
    {
        $member = $request->user()->member;
        abort_unless($member !== null && ($member->berkartuWarga() ? Pengesahan::sah($member) : $member->bisaDiperiksa()), 404);

        return response()
            ->json(['qr' => (new QRCode)->render(KodeLangsung::alamat($member)), 'detik' => KodeLangsung::GANTI])
            ->header('Cache-Control', 'no-store, private');
    }

    public function periksa(Request $request, string $kode): Response
    {
        $member = Member::with(['user', 'ranting'])->where('kode_kartu', $kode)->first();
        $sah = $member?->bisaDiperiksa() ?? false;
        $langsung = $sah ? KodeLangsung::berlaku($member, $request->query('l')) : null;

        if ($sah) {
            $this->catatPindai($request, $member);
        }

        // BR-65: siswa tidak berkartu, jadi datanya hanya terbuka dari QR yang
        // masih hidup di layar akunnya, atau untuk pengurus yang memegangnya.
        if ($sah && ! $member->berkartuWarga() && $langsung !== true && ! ($request->user()?->canAny(['kelolaKartu', 'catatHadir'], $member) ?? false)) {
            return response()->view('publik.qr-lewat')->withHeaders(self::KEPALA);
        }

        return response()
            ->view('publik.kartu', [
                'member' => $sah ? $member : null,
                'disahkan' => $sah && Pengesahan::sah($member),
                'langsung' => $langsung,
                'hadir' => $sah && $member->ranting_id !== null && Kehadiran::where('member_id', $member->id)->where('status', 'hadir')
                    ->whereHas('latihan', fn ($q) => $q->where('ranting_id', $member->ranting_id)->whereDate('tanggal', today()))->exists(),
            ], $sah ? 200 : 404)
            ->withHeaders(self::KEPALA);
    }

    /** BR-64: pelatih memindai kartu di tempat latihan, orangnya langsung tercatat hadir. */
    public function hadir(Request $request, string $kode): RedirectResponse
    {
        $member = Member::where('kode_kartu', $kode)->firstOrFail();
        abort_unless($request->user()->can('catatHadir', $member), 403);

        DB::transaction(function () use ($request, $member): void {
            $latihan = Latihan::firstOrCreate(['ranting_id' => $member->ranting_id, 'tanggal' => today()->toDateString()], ['dicatat_oleh' => $request->user()->id]);
            Kehadiran::updateOrCreate(['latihan_id' => $latihan->id, 'member_id' => $member->id], ['status' => 'hadir']);
        });

        return redirect()->route('kartu.periksa', $kode)->with('status', 'Tercatat hadir hari ini.');
    }

    /** Sekali per orang tiap sepuluh menit. Pemiliknya sendiri tidak dihitung. */
    private function catatPindai(Request $request, Member $member): void
    {
        $kunci = 'pindai.'.$member->id;

        if ($member->user_id === $request->user()?->id || $request->session()->get($kunci, 0) > now()->subMinutes(10)->getTimestamp()) {
            return;
        }

        $request->session()->put($kunci, now()->getTimestamp());
        DB::table('members')->where('id', $member->id)->update(['dipindai_kali' => DB::raw('dipindai_kali + 1'), 'dipindai_terakhir' => now()]);
    }
}
