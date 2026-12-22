<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * C-11: `nominal_dasar` hanya boleh diubah selama periode masih `draft`.
 *
 * Begitu tagihannya terbit, nominal itu sudah tersalin ke `invoice_items` dan
 * jadi dasar laporan. Mengubahnya belakangan membuat angka periode dan angka
 * tagihannya berbeda pendapat tanpa satu pun jejak.
 *
 * Pagarnya di model, bukan hanya di panel: tombol yang disembunyikan tidak
 * menahan Tinker, seeder, maupun panel berikutnya.
 */
class PeriodeKasTerkunciException extends RuntimeException
{
    public static function nominalDasarSetelahTerbit(string $label, string $status): self
    {
        return new self(
            "Nominal dasar periode \"{$label}\" tidak bisa diubah karena statusnya {$status} (C-11). "
            .'Nominal hanya bisa diubah selama periode masih draft, sebelum tagihannya terbit. '
            .'Kalau tagihannya memang perlu berubah, tambahkan barisnya lewat invoice_items.'
        );
    }

    /**
     * C-11: hanya periode `draft` yang masih boleh dihapus. Begitu tagihannya
     * terbit, periodenya jadi arsip — ditutup, bukan dihapus.
     */
    public static function hapusSetelahTerbit(string $label, string $status): self
    {
        return new self(
            "Periode \"{$label}\" tidak bisa dihapus karena statusnya {$status} (C-11). "
            .'Hanya periode draft yang masih boleh dihapus. '
            .'Periode yang tagihannya sudah terbit ditutup saja kalau sudah selesai.'
        );
    }
}
