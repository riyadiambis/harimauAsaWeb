<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Support\Kas\Laporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan sebagai CSV. Pemisahnya titik koma karena Excel berbahasa Indonesia
 * memakai koma untuk desimal.
 */
class UnduhLaporanController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Invoice::class);

        $data = $request->validate([
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'triwulan' => ['required', 'integer', 'between:1,4'],
        ]);

        $laporan = new Laporan((int) $data['tahun'], (int) $data['triwulan']);
        $arus = $laporan->arus();

        $baris = [
            ['Laporan kas Pertalian Silat Harimau Asa'],
            [$laporan->label()],
            ['Dibuat '.now()->translatedFormat('j F Y, H:i')],
            [],
            ['Arus uang', 'Jumlah'],
            ['Dana awal', $arus['awal']],
            ...array_map(fn (string $k, int $n): array => ['Masuk: '.$k, $n], array_keys($arus['masuk']), $arus['masuk']),
            ...array_map(fn (string $k, int $n): array => ['Keluar: '.$k, $n], array_keys($arus['keluar']), $arus['keluar']),
            ['Dana akhir', $arus['akhir']],
            [],
            ['Tagihan', 'Orang', 'Lunas', 'Nilai tagihan', 'Terbayar', 'Belum terbayar'],
            ...$laporan->tagihan()->concat($laporan->kumpulan())->map(fn (array $b): array => array_values($b))->all(),
            [],
            ['Belum membayar per hari ini', 'Ranting', 'Untuk', 'Banyak tagihan', 'Total'],
            ...Laporan::penunggak()->map(fn (array $p): array => [$p['nama'], $p['ranting'] ?? '', $p['untuk'], $p['jumlah'], $p['total']])->all(),
        ];

        return response()->streamDownload(function () use ($baris): void {
            $keluar = fopen('php://output', 'w');
            // Penanda UTF-8, supaya Excel tidak salah membaca huruf beraksen.
            fwrite($keluar, "\xEF\xBB\xBF");

            foreach ($baris as $satu) {
                fputcsv($keluar, array_map(self::aman(...), $satu), ';', '"', '');
            }

            fclose($keluar);
        }, "laporan-kas-{$laporan->tahun}-triwulan-{$laporan->triwulan}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Nama diketik sendiri oleh pendaftar. Teks yang diawali tanda rumus akan
     * dijalankan Excel saat berkasnya dibuka, jadi diberi tanda petik.
     */
    private static function aman(mixed $isi): mixed
    {
        return is_string($isi) && preg_match('/^[=+\-@\t\r]/', $isi) === 1 ? "'".$isi : $isi;
    }
}
