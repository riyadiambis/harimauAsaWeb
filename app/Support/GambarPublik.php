<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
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
    /** @return string path di disk `public` */
    public static function simpan(UploadedFile $berkas, string $folder, int $lebarMaks): string
    {
        $gambar = self::buka($berkas);
        $kecil = imagesx($gambar) > $lebarMaks ? imagescale($gambar, $lebarMaks) : $gambar;

        imagepalettetotruecolor($kecil);
        imagesavealpha($kecil, true);

        ob_start();
        imagewebp($kecil, null, 80);
        $isi = (string) ob_get_clean();

        $path = $folder.'/'.Str::ulid()->toBase32().'.webp';

        if ($isi === '' || ! Storage::disk('public')->put($path, $isi)) {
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

        // Foto HP sering disimpan miring dengan catatan arah di EXIF. Catatannya
        // ikut hilang, jadi gambarnya diputar sungguhan.
        $arah = function_exists('exif_read_data') && $berkas->getMimeType() === 'image/jpeg'
            ? (@exif_read_data($berkas->getRealPath())['Orientation'] ?? 1)
            : 1;

        $putar = [3 => 180, 6 => -90, 8 => 90][$arah] ?? 0;

        return $putar === 0 ? $gambar : (imagerotate($gambar, $putar, 0) ?: $gambar);
    }
}
