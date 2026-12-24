<?php

namespace App\Exceptions;

use RuntimeException;

/** BR-55. Pesannya ditampilkan ke pengurus apa adanya. */
class PucukException extends RuntimeException
{
    public static function harusDisetujui(string $jabatan): self
    {
        return new self("Pergantian {$jabatan} harus lewat persetujuan jabatan pusat lainnya.");
    }

    public static function tidakBisaDihapus(string $jabatan): self
    {
        return new self("Jabatan {$jabatan} tidak bisa dihapus.");
    }
}
