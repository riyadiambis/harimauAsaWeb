<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use App\Models\Member;
use App\Models\PeriodeKepengurusan;
use App\Models\Ranting;
use App\Models\RiwayatGuruBesar;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Fitur 09: halaman publik tentang perguruan dan pengurusnya.
 */
class StrukturController extends Controller
{
    public function profil(): View
    {
        return view('publik.profil', [
            'biaya' => Setting::nilai('biaya_publik') ? $this->biaya() : null,
            'guruBesar' => RiwayatGuruBesar::orderBy('urutan')->orderBy('tahun_mulai')->get(),
        ]);
    }

    /**
     * Diambil dari Pengaturan, jadi hasil rapat langsung tampil tanpa mengubah kode.
     *
     * @return array<string, string>
     */
    private function biaya(): array
    {
        $rupiah = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.');
        $wajib = Setting::nilai('tingkat_wajib_iuran');

        return array_filter([
            'Kas bulanan' => $rupiah(Setting::nilai('nominal_iuran')).' per orang',
            'Yang membayar' => in_array('anggota', $wajib, true) ? 'Semua anggota' : 'Warga, yaitu anggota yang sudah disahkan',
            'Waktu membayar' => 'Tanggal '.Setting::nilai('tanggal_buka').' sampai '.Setting::nilai('tanggal_tutup').' tiap bulan',
            'Denda terlambat' => Setting::nilai('denda_aktif')
                ? $rupiah(Setting::nilai('denda_nominal')).' per bulan, paling banyak '.Setting::nilai('denda_batas').' kali'
                : 'Tidak ada',
            'Kegiatan khusus' => 'Dana ujian atau acara diumumkan terpisah sebelum ditagih',
        ]);
    }

    public function struktur(Request $request): View
    {
        $semuaPeriode = PeriodeKepengurusan::orderByDesc('aktif')->orderByDesc('tahun_mulai')->get();
        $periode = $semuaPeriode->firstWhere('id', $request->integer('periode')) ?? $semuaPeriode->first();

        // Nama dan sabuk saja (BR-22). Untuk umum bisa dimatikan di Pengaturan.
        $bolehLihat = auth()->check() || Setting::nilai('daftar_anggota_publik');

        return view('publik.struktur', [
            'semuaPeriode' => $semuaPeriode,
            'periode' => $periode,
            'bagan' => $periode === null ? collect() : $this->bagan($periode),
            'ranting' => Ranting::with('wilayah')->orderBy('urutan')->get()->sortBy('wilayah.urutan')->values(),
            'anggota' => $bolehLihat
                ? Member::query()
                    ->where('status', 'aktif')
                    ->whereHas('user')
                    ->with('user:id,nama')
                    ->orderByDesc('tingkatan_urutan')
                    ->get(['id', 'user_id', 'ranting_id', 'tingkat_keanggotaan', 'tingkatan', 'tingkatan_urutan'])
                    ->sortBy([['tingkatan_urutan', 'desc'], ['user.nama', 'asc']])
                    ->groupBy(fn (Member $m): int => $m->ranting_id ?? 0)
                : null,
        ]);
    }

    /**
     * Seluruh jabatan diambil sekali lalu dirangkai di memori, jadi kedalaman
     * bagannya tidak menambah query.
     *
     * @return Collection<int, Jabatan>
     */
    private function bagan(PeriodeKepengurusan $periode): Collection
    {
        $semua = Jabatan::where('periode_id', $periode->id)
            ->with('user:id,nama')
            ->orderBy('urutan')->orderBy('id')
            ->get();
        $perAtasan = $semua->groupBy(fn (Jabatan $j): int => $j->parent_id ?? 0);

        $semua->each(fn (Jabatan $j) => $j->setRelation('children', $perAtasan->get($j->id, collect())));

        return $perAtasan->get(0, collect());
    }
}
