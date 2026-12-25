<?php

namespace App\Http\Controllers;

use App\Models\Kehadiran;
use App\Models\Latihan;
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
            ->with(['latihan.ranting', 'pencatat'])
            ->get();

        return view('portal.latihan', [
            'member' => $member,
            // Latihan di rantingnya yang belum menandainya, selama masih bisa dibantah.
            'terlewat' => $member?->ranting_id === null ? collect() : Latihan::where('ranting_id', $member->ranting_id)
                ->whereDate('tanggal', '>=', today()->subDays(Latihan::HARI_KUNCI))
                ->whereDoesntHave('kehadiran', fn ($q) => $q->where('member_id', $member->id))
                ->latest('tanggal')->get()->filter->untuk($member),
            'hitung' => $catatan->countBy('status'),
            'jumlah' => $catatan->count(),
            'perBulan' => $catatan->groupBy(fn (Kehadiran $k): string => $k->latihan->tanggal->translatedFormat('F Y')),
        ]);
    }
}
