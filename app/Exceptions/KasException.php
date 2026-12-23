<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Penolakan urusan kas yang kalimatnya boleh dibaca pengurus dan anggota apa
 * adanya. Panel menampilkannya sebagai notifikasi, bukan halaman galat.
 */
class KasException extends RuntimeException
{
    public static function tagihanSudahDiputus(string $status): self
    {
        return new self("Tagihan ini berstatus \"{$status}\", jadi tidak bisa menerima pembayaran.");
    }

    public static function masihDiperiksa(): self
    {
        return new self('Tagihan ini masih punya bukti yang menunggu diperiksa. Putuskan bukti itu lebih dulu.');
    }

    public static function pembayaranSudahDiputus(string $status): self
    {
        return new self("Pembayaran ini sudah {$status}. Muat ulang halaman untuk melihat keadaan terbaru.");
    }

    public static function uangKurang(int $diterima, int $tagihan): self
    {
        return new self(sprintf(
            'Uang yang diterima Rp%s, kurang dari tagihan Rp%s. Tolak buktinya, atau bebaskan dendanya kalau kekurangannya karena denda (BR-26).',
            number_format($diterima, 0, ',', '.'),
            number_format($tagihan, 0, ',', '.'),
        ));
    }

    public static function kodeHabis(): self
    {
        return new self('Sedang banyak yang membayar, coba lagi beberapa menit lagi.');
    }

    public static function qrisGagal(): self
    {
        return new self('QRIS belum bisa dibuat sekarang. Coba lagi sebentar lagi, atau hubungi pengurus.');
    }

    public static function alasanKosong(): self
    {
        return new self('Alasannya wajib diisi.');
    }

    public static function tidakAdaDenda(): self
    {
        return new self('Tagihan ini tidak punya denda yang bisa dibebaskan.');
    }

    public static function kumpulan(string $pesan): self
    {
        return new self($pesan);
    }

    public static function belumDisetujui(): self
    {
        return new self('Hanya pembayaran yang sudah disetujui yang bisa dibatalkan.');
    }

    public static function catatanBukuKas(string $pesan): self
    {
        return new self($pesan);
    }
}
