<?php

namespace App\Support\Kas;

use App\Models\Invoice;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Period;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan keuangan per triwulan (BR-23, AD Pasal 23).
 *
 * Dua sudut pandang yang sengaja tidak dicampur:
 * - tagihan() menghitung kewajiban per bulan iuran, memakai nominal_tagihan (BR-2)
 * - arus() menghitung uang yang benar-benar bergerak, menurut tanggalnya (BR-28)
 *
 * Dana di sini berarti isi kantong, ditambah uang tunai yang masih dipegang
 * Sekben dan uang QRIS yang belum dicairkan Midtrans. Setoran dan pencairan hanya
 * memindahkan uang di antaranya, jadi tidak dihitung sebagai pemasukan.
 */
class Laporan
{
    public readonly Carbon $mulai;

    public readonly Carbon $selesai;

    public function __construct(public readonly int $tahun, public readonly int $triwulan)
    {
        $this->mulai = Carbon::create($tahun, ($triwulan - 1) * 3 + 1, 1)->startOfDay();
        $this->selesai = $this->mulai->copy()->addMonths(2)->endOfMonth();
    }

    public function label(): string
    {
        return $this->mulai->translatedFormat('F').' sampai '.$this->selesai->translatedFormat('F Y');
    }

    /**
     * @return Collection<int, array{bulan: string, tagihan: int, lunas: int, nominal: int, terbayar: int, belum: int}>
     */
    public function tagihan(): Collection
    {
        return Period::query()
            ->where('tahun', $this->tahun)
            ->whereBetween('bulan', [$this->mulai->month, $this->selesai->month])
            ->orderBy('bulan')
            ->with(['invoices' => fn ($q) => $q->where('status', '!=', 'dibatalkan')])
            ->get()
            ->map(fn (Period $p): array => ['bulan' => $p->label(), ...$this->hitung($p->invoices)]);
    }

    /**
     * Kumpulan yang ditagihkan dalam triwulan ini.
     *
     * @return Collection<int, array{bulan: string, tagihan: int, lunas: int, nominal: int, terbayar: int, belum: int}>
     */
    public function kumpulan(): Collection
    {
        return Invoice::query()
            ->whereNotNull('kumpulan_id')
            ->where('status', '!=', 'dibatalkan')
            ->whereBetween('created_at', [$this->mulai, $this->selesai])
            ->with('kumpulan')
            ->get()
            ->groupBy('kumpulan_id')
            ->map(fn (Collection $satu): array => ['bulan' => $satu->first()->kumpulan->nama, ...$this->hitung($satu)])
            ->values();
    }

    /**
     * @return array{awal: int, masuk: array<string, int>, keluar: array<string, int>, akhir: int}
     */
    public function arus(): array
    {
        $awal = $this->danaSebelum($this->mulai);

        $terima = fn (string $metode): int => (int) Payment::where('status', 'disetujui')
            ->where('metode', $metode)
            ->whereBetween('diperiksa_at', [$this->mulai, $this->selesai])
            ->sum('nominal_diterima');

        $mutasi = MutasiKas::query()
            ->whereDate('tanggal', '>=', $this->mulai)
            ->whereDate('tanggal', '<=', $this->selesai)
            ->whereNotIn('kategori', MutasiKas::PINDAHAN)
            ->get();

        $perKategori = fn (string $jenis): array => $mutasi->where('jenis', $jenis)
            ->groupBy(fn (MutasiKas $m): string => MutasiKas::LABEL_KATEGORI[$m->kategori] ?? $m->kategori)
            ->map(fn (Collection $isi): int => (int) $isi->sum('nominal'))
            ->all();

        $masuk = array_filter([
            'Iuran dan kumpulan lewat transfer' => $terima('transfer'),
            'Iuran dan kumpulan lewat QRIS' => $terima('qris'),
            'Iuran dan kumpulan tunai' => $terima('tunai'),
        ]) + $perKategori('masuk');
        $keluar = $perKategori('keluar');

        return [
            'awal' => $awal,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'akhir' => $awal + array_sum($masuk) - array_sum($keluar),
        ];
    }

    /**
     * Yang masih punya tagihan belum dibayar, sampai hari ini, bukan hanya
     * triwulan ini: yang ditagih orangnya, bukan laporannya.
     *
     * @return Collection<int, array{nama: string, no_hp: string|null, ranting: string|null, untuk: string, jumlah: int, total: int}>
     */
    public static function penunggak(): Collection
    {
        return Invoice::query()
            ->where('status', 'pending')
            ->whereHas('user')
            ->with(['user.member.ranting', 'period', 'kumpulan'])
            ->oldest('id')
            ->get()
            ->groupBy('user_id')
            ->map(fn (Collection $tagihan): array => [
                'nama' => $tagihan->first()->user->nama,
                'no_hp' => $tagihan->first()->user->no_hp,
                'ranting' => $tagihan->first()->user->member?->ranting?->nama,
                'untuk' => $tagihan->map(fn (Invoice $i): string => $i->labelUntuk())->implode(', '),
                'jumlah' => $tagihan->count(),
                'total' => (int) $tagihan->sum('nominal_tagihan'),
            ])
            ->sortBy([['total', 'desc'], ['nama', 'asc']])
            ->values();
    }

    /** Tahun yang ada isinya, ditambah tahun ini. @return array<int, int> */
    public static function tahunAda(): array
    {
        return Period::query()->distinct()->pluck('tahun')
            ->push(now()->year)
            ->unique()->sortDesc()->mapWithKeys(fn (int $t): array => [$t => $t])->all();
    }

    private function danaSebelum(Carbon $saat): int
    {
        $mutasi = fn (string $jenis): int => (int) MutasiKas::where('jenis', $jenis)
            ->whereNotIn('kategori', MutasiKas::PINDAHAN)
            ->whereDate('tanggal', '<', $saat)
            ->sum('nominal');

        return (int) Payment::where('status', 'disetujui')->where('diperiksa_at', '<', $saat)->sum('nominal_diterima')
            + $mutasi('masuk') - $mutasi('keluar');
    }

    /**
     * @param  Collection<int, Invoice>  $tagihan
     * @return array{tagihan: int, lunas: int, nominal: int, terbayar: int, belum: int}
     */
    private function hitung(Collection $tagihan): array
    {
        $lunas = $tagihan->where('status', 'lunas');

        return [
            'tagihan' => $tagihan->count(),
            'lunas' => $lunas->count(),
            'nominal' => (int) $tagihan->sum('nominal_tagihan'),
            'terbayar' => (int) $lunas->sum('nominal_tagihan'),
            'belum' => (int) $tagihan->where('status', '!=', 'lunas')->sum('nominal_tagihan'),
        ];
    }
}
