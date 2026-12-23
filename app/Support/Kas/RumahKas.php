<?php

namespace App\Support\Kas;

use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Dua belas jendela rumah lamin di halaman kas, satu untuk tiap bulan.
 */
class RumahKas
{
    /**
     * @param  Collection<int, Invoice>  $tagihan
     * @return array<int, array{bulan: string, keadaan: string, tagihan: Invoice|null, keterangan: string}>
     */
    public static function jendela(Collection $tagihan, int $tahun): array
    {
        $perBulan = $tagihan
            ->filter(fn (Invoice $i): bool => $i->period?->tahun === $tahun)
            ->keyBy(fn (Invoice $i): int => $i->period->bulan);

        return array_map(function (int $bulan) use ($perBulan, $tahun): array {
            $satu = $perBulan->get($bulan);
            $tanggal = Carbon::create($tahun, $bulan, 1);

            return [
                'bulan' => $tanggal->translatedFormat('F'),
                'keadaan' => match ($satu?->status) {
                    'lunas' => 'lunas',
                    'menunggu_verifikasi' => 'diperiksa',
                    'pending' => 'belum',
                    default => 'kosong',
                },
                'tagihan' => $satu,
                'keterangan' => $satu === null
                    ? ($tanggal->isFuture() ? 'belum terbit' : 'tidak ada tagihan')
                    : self::keterangan($satu),
            ];
        }, range(1, 12));
    }

    /** Satu kalimat pendek tentang keadaan sebuah tagihan. */
    public static function keterangan(Invoice $tagihan): string
    {
        $nominal = 'Rp'.number_format($tagihan->nominal_tagihan, 0, ',', '.');
        $bayar = $tagihan->payments->first();

        return match ($tagihan->status) {
            'lunas' => $bayar?->metode === 'subsidi'
                ? 'Ditanggung perguruan'
                : $nominal.($tagihan->paid_at ? ', dibayar '.$tagihan->paid_at->translatedFormat('j F') : ''),
            'menunggu_verifikasi' => $nominal.($bayar ? ', dikirim '.$bayar->created_at->translatedFormat('j F') : ''),
            default => $nominal.($tagihan->totalDenda() > 0 ? ', dengan denda' : ''),
        };
    }
}
