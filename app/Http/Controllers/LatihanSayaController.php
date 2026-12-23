<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** BR-42: catatan hadir milik sendiri. */
class LatihanSayaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $member = $request->user()->member?->load('ranting');

        $catatan = Kehadiran::query()
            ->join('latihan', 'latihan.id', '=', 'kehadiran.latihan_id')
            ->where('kehadiran.member_id', $member?->id)
            ->where('latihan.tanggal', '>=', today()->subMonths(5)->startOfMonth())
            ->orderByDesc('latihan.tanggal')
            ->select('kehadiran.*')
            ->with('latihan.ranting')
            ->get();

        return view('portal.latihan', [
            'member' => $member,
            'hitung' => $catatan->countBy('status'),
            'jumlah' => $catatan->count(),
            'perBulan' => $catatan->groupBy(fn (Kehadiran $k): string => $k->latihan->tanggal->translatedFormat('F Y')),
        ]);
    }
}
