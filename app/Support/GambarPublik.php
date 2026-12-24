<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mengecilkan foto sebelum dipajang di halaman publik.
 *
 * Dua alasan. Foto HP 4 MB terlalu berat untuk dikirim dari server rumahan ke
 * setiap pengunjung. Dan foto asli membawa lokasi GPS tempatnya diambil, yang
 * hilang karena gambarnya digambar ulang di sini.
 */
class GambarPublik
{
    /**
     * Foto 50 MP butuh sekitar 200 MB saat dibuka, di atas jatah PHP di server.
     * Jatahnya dinaikkan sebentar, dan hanya satu foto yang diolah pada satu
     * waktu, supaya server 1 GB tidak kehabisan memori.
     *
     * @param  float|null  $rasio  lebar dibagi tinggi. Sisanya dipotong, bagian atas diutamakan
     * @return string path di disk yang diminta
     */
    public static function simpan(UploadedFile $berkas, string $folder, int $lebarMaks, string $disk = 'public', ?float $rasio = null): string
    {
        return Cache::lock('olah-foto', 60)->block(45, function () use ($berkas, $folder, $lebarMaks, $disk, $rasio): string {
            $jatah = ini_set('memory_limit', '320M');

            try {
                return self::olah($berkas, $folder, $lebarMaks, $disk, $rasio);
            } finally {
                gc_collect_cycles();

                if ($jatah !== false) {
                    @ini_set('memory_limit', $jatah);
                }
            }
        });
    }

    private static function olah(UploadedFile $berkas, string $folder, int $lebarMaks, string $disk, ?float $rasio): string
    {
        $gambar = self::buka($berkas);
        $putar = self::putaran($berkas);

        // Dikecilkan dulu baru diputar. Memutar foto ukuran penuh butuh memori
        // dua kali lipat, dan hampir semua foto tegak dari HP perlu diputar.
        $lebarAkhir = in_array($putar, [90, -90], true) ? imagesy($gambar) : imagesx($gambar);

        if ($lebarAkhir > $lebarMaks) {
            $gambar = imagescale($gambar, max(1, (int) round(imagesx($gambar) * $lebarMaks / $lebarAkhir)));
        }

        $kecil = $putar === 0 ? $gambar : (imagerotate($gambar, $putar, 0) ?: $gambar);

        if ($rasio !== null) {
            $l = min(imagesx($kecil), (int) round(imagesy($kecil) * $rasio));
            $t = min(imagesy($kecil), (int) round($l / $rasio));
            $kecil = imagecrop($kecil, ['x' => intdiv(imagesx($kecil) - $l, 2), 'y' => intdiv(imagesy($kecil) - $t, 5), 'width' => max(1, $l), 'height' => max(1, $t)]) ?: $kecil;
        }

        imagepalettetotruecolor($kecil);
        imagesavealpha($kecil, true);

        ob_start();
        imagewebp($kecil, null, 80);
        $isi = (string) ob_get_clean();

        $path = $folder.'/'.Str::ulid()->toBase32().'.webp';

        if ($isi === '' || ! Storage::disk($disk)->put($path, $isi)) {
            throw new RuntimeException('Gambar gagal disimpan.');
        }

        return $path;
    }

    private static function buka(UploadedFile $berkas): GdImage
    {
        $gambar = @imagecreatefromstring((string) $berkas->get());

        if ($gambar === false) {
            throw new RuntimeException('Gambar tidak bisa dibaca.');
        }

        return $gambar;
    }

    /**
     * Foto HP sering disimpan miring dengan catatan arah di EXIF. Catatannya
     * ikut hilang, jadi gambarnya diputar sungguhan.
     */
    private static function putaran(UploadedFile $berkas): int
    {
        $arah = function_exists('exif_read_data') && $berkas->getMimeType() === 'image/jpeg'
            ? (@exif_read_data($berkas->getRealPath())['Orientation'] ?? 1)
            : 1;

        return [3 => 180, 6 => -90, 8 => 90][$arah] ?? 0;
    }
}
