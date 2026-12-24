<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Ranting;
use App\Models\User;
use App\Support\Sabuk;
use chillerlan\QRCode\QRCode;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Data diri. Yang boleh diubah sendiri hanya nomor WhatsApp, nomor warga
 * (B-13), dan ranting selama masih kosong (B-21). Sisanya urusan pengurus.
 */
class ProfilSayaController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['member.ranting.wilayah', 'member.riwayatSabuk']);

        return view('portal.profil-saya', [
            'user' => $user,
            'member' => $user->member,
            'ranting' => $this->pilihanRanting($user),
            'sabuk' => $user->member?->berhakKartu() ? Sabuk::ke($user->member->tingkatan_urutan) : null,
            'qr' => $user->member?->berhakKartu() ? (new QRCode)->render(route('kartu.periksa', $user->member->kodeKartu())) : null,
        ]);
    }

    /** BR-56: ditawarkan sekali tiap masuk selama nomor WhatsApp atau rantingnya kosong. */
    public function lengkapi(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        return $user->perluMelengkapi()
            ? view('portal.lengkapi-data', ['user' => $user, 'ranting' => $this->pilihanRanting($user)])
            : redirect()->route('dasbor');
    }

    /** @return Collection<int, Ranting>|null */
    private function pilihanRanting(User $user): ?Collection
    {
        return $user->member !== null && $user->member->ranting_id === null
            ? Ranting::with('wilayah')->orderBy('nama')->get()
            : null;
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $member = $user->member;

        // Formulir Lengkapi datamu tidak memuat nomor warga. Yang tidak dikirim
        // jangan sampai terhapus.
        $isiWarga = $member?->tingkat_keanggotaan === 'warga' && $request->has('no_warga');
        $isiRanting = $member !== null && $member->ranting_id === null;

        $data = $request->validate([
            'no_hp' => ['nullable', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            ...($isiWarga ? ['no_warga' => Member::aturanNoWarga($member->id)] : []),
            ...($isiRanting ? ['ranting_id' => ['nullable', Rule::exists('ranting', 'id')]] : []),
        ], [
            'no_hp.regex' => 'Tulis nomor HP seperti 081234567890, tanpa spasi.',
            'no_warga.digits' => 'Nomor warga harus tepat 8 angka, sama seperti di kartu.',
            'no_warga.unique' => 'Nomor warga ini sudah dipakai orang lain. Cek lagi kartumu, atau hubungi pengurus.',
            'ranting_id.exists' => 'Pilih ranting dari daftar.',
        ]);

        DB::transaction(function () use ($user, $member, $data, $isiWarga, $isiRanting): void {
            $user->update(['no_hp' => $data['no_hp'] ?? null]);

            if ($isiWarga) {
                $member->no_warga = $data['no_warga'] ?? null;
            }

            if ($isiRanting && ! empty($data['ranting_id'])) {
                $member->ranting_id = (int) $data['ranting_id'];
            }

            $member?->save();
        });

        if ($request->input('dari') === 'lengkapi') {
            return redirect()->route('dasbor')->with('status', 'Datamu sudah disimpan. Terima kasih.');
        }

        return redirect()->route('profil-saya')->with('status', 'Data dirimu sudah disimpan.');
    }
}
