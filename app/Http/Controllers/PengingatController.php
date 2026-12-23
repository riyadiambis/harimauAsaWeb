<?php

namespace App\Http\Controllers;

use App\Models\LanggananPengingat;
use App\Support\Pengingat;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * BR-40: anggota menyalakan pengingat di perangkatnya sendiri.
 */
class PengingatController extends Controller
{
    private const PERANGKAT_MAKS = 8;

    public function nyalakan(Request $request, Pengingat $pengingat): JsonResponse
    {
        abort_unless(Pengingat::aktif(), 404);
        $alamat = $this->alamat($request);
        $user = $request->user();

        // Perangkat yang dipakai bergantian ikut orang yang terakhir menyalakan.
        $langganan = LanggananPengingat::updateOrCreate(['sidik' => LanggananPengingat::sidik($alamat)], ['user_id' => $user->id, 'alamat' => $alamat]);

        $simpan = LanggananPengingat::where('user_id', $user->id)->latest('updated_at')->latest('id')->limit(self::PERANGKAT_MAKS)->pluck('id');
        LanggananPengingat::where('user_id', $user->id)->whereNotIn('id', $simpan)->delete();

        // Langsung diketuk sekali, supaya ketahuan jalan atau tidak.
        return response()->json(['terkirim' => $pengingat->ketuk($langganan)]);
    }

    public function matikan(Request $request): JsonResponse
    {
        LanggananPengingat::where('user_id', $request->user()->id)->where('sidik', LanggananPengingat::sidik($this->alamat($request)))->delete();

        return response()->json(['mati' => true]);
    }

    public function isi(Request $request): JsonResponse
    {
        return response()->json(Pengingat::tulisan($request->user()));
    }

    private function alamat(Request $request): string
    {
        return $request->validate(['alamat' => ['required', 'string', 'max:2000', function (string $kolom, mixed $isi, Closure $gagal): void {
            if (! is_string($isi) || ! Pengingat::alamatSah($isi)) {
                $gagal('Layanan notifikasi browser ini belum didukung.');
            }
        }]])['alamat'];
    }
}
