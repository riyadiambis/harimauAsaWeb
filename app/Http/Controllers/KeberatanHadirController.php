<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\Latihan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** BR-68: orangnya sendiri bisa bilang catatan hadirnya salah. */
class KeberatanHadirController extends Controller
{
    public function __invoke(Request $request, Latihan $latihan): RedirectResponse
    {
        $data = $request->validate(['keberatan' => ['required', 'string', 'max:200']], [
            'keberatan.required' => 'Tulis dulu apa yang salah.',
            'keberatan.max' => 'Paling panjang 200 huruf.',
        ]);
        $member = $request->user()->member;
        $catatan = $member === null ? null : $latihan->kehadiran()->where('member_id', $member->id)->first();

        // Yang belum ditandai sama sekali hanya bisa dibantah di rantingnya sendiri.
        abort_if($member === null || ($catatan === null && ! $latihan->untuk($member)), 404);

        if ($latihan->terkunci() || $catatan?->keberatan !== null) {
            return redirect()->route('latihan')->with('galat', $latihan->terkunci()
                ? 'Catatan ini sudah lebih dari '.Latihan::HARI_KUNCI.' hari. Hubungi pengurus langsung.'
                : 'Catatan ini sudah pernah kamu bantah.');
        }

        $catatan ??= new Kehadiran(['latihan_id' => $latihan->id, 'member_id' => $member->id, 'status' => 'tidak']);
        $catatan->fill(['keberatan' => trim($data['keberatan']), 'keberatan_pada' => now()])->save();

        return redirect()->route('latihan')->with('status', 'Terkirim ke pelatih. Hasilnya muncul di sini.');
    }
}
