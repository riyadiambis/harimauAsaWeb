<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * PRD 12: unggahan divalidasi MIME asli, bukan ekstensi.
 *
 * Aturan bawaan `mimetypes` tidak cukup. Ia memanggil getMimeType(), dan itu
 * mengembalikan tipe yang DILAPORKAN pengunggah — baik pada UploadedFile
 * (yang di mode uji langsung memakai client mime type) maupun pada
 * TemporaryUploadedFile milik Livewire (yang menyimpulkannya dari nama berkas).
 * Berkas PHP bernama foto.jpg lolos keduanya.
 *
 * Yang di sini membaca byte pertama berkasnya lewat fileinfo.
 */
class GambarAsli implements ValidationRule
{
    private const MAKS_PIKSEL = 51_000_000;

    /**
     * @param  array<int, string>  $tipeDiizinkan
     */
    public function __construct(
        private array $tipeDiizinkan = ['image/jpeg', 'image/png', 'image/webp'],
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (is_array($value) ? $value : [$value] as $berkas) {
            if (! $berkas instanceof UploadedFile) {
                continue;
            }

            if (! in_array($this->tipeAsli($berkas), $this->tipeDiizinkan, true)) {
                $fail('Berkas :attribute bukan gambar JPEG, PNG, atau WebP.');

                return;
            }

            [$lebar, $tinggi] = @getimagesize($berkas->getRealPath()) ?: [0, 0];

            // Berkas kecil bisa berisi gambar raksasa yang menghabiskan memori
            // server begitu dibuka.
            if ($lebar * $tinggi > self::MAKS_PIKSEL) {
                $fail('Ukuran gambar :attribute terlalu besar. Kirim yang paling besar 50 megapiksel.');

                return;
            }
        }
    }

    private function tipeAsli(UploadedFile $berkas): ?string
    {
        $isi = @file_get_contents($berkas->getRealPath(), length: 4096);

        if ($isi === false || $isi === '') {
            return null;
        }

        $pengenal = finfo_open(FILEINFO_MIME_TYPE);

        if ($pengenal === false) {
            return null;
        }

        try {
            return finfo_buffer($pengenal, $isi) ?: null;
        } finally {
            finfo_close($pengenal);
        }
    }
}
