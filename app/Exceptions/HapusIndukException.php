<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Penolakan hapus induk yang masih punya anak, sesuai tabel "Aturan hapus induk"
 * di docs/fitur/02-anggota-struktur.md.
 *
 * Foreign key `restrictOnDelete` sudah menjaga di level database, tapi galatnya
 * berupa SQLSTATE[23000] yang tidak bisa dibaca pengurus. Pagar di model ini
 * yang mengubahnya jadi kalimat, dan database tetap jadi jaring terakhir kalau
 * suatu saat ada jalur yang melewati Eloquent.
 */
class HapusIndukException extends RuntimeException
{
    public static function periodeMasihPunyaJabatan(string $nama, int $jumlah): self
    {
        return new self(
            "Periode \"{$nama}\" masih punya {$jumlah} jabatan. "
            .'Hapus jabatannya lebih dulu, atau nonaktifkan periodenya saja — '
            .'periode lama memang disimpan sebagai arsip (B-9).'
        );
    }

    /**
     * Tabel "Aturan hapus induk" fitur 03: periode kas yang masih punya invoice
     * ditolak (restrict).
     */
    public static function periodeKasMasihPunyaTagihan(string $label, int $jumlah): self
    {
        return new self(
            "Periode kas \"{$label}\" masih punya {$jumlah} tagihan. "
            .'Tagihan yang sudah terbit tidak dihapus bersama periodenya — '
            .'tutup periodenya saja kalau sudah selesai (C-11).'
        );
    }

    public static function kategoriMasihPunyaMateri(string $nama, int $jumlah): self
    {
        return new self(
            "Kategori \"{$nama}\" masih punya {$jumlah} materi, termasuk yang sudah dihapus dari daftar. "
            .'Pindahkan materinya ke kategori lain lebih dulu.'
        );
    }

    public static function wilayahMasihPunyaRanting(string $nama, int $jumlah): self
    {
        return new self(
            "Wilayah \"{$nama}\" masih punya {$jumlah} ranting. "
            .'Pindahkan atau hapus rantingnya lebih dulu.'
        );
    }
}
