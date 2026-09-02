<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * C-10: `nominal_tagihan` tidak pernah diisi langsung.
 *
 * Dilempar supaya percobaan mengisinya berhenti keras dan terlihat, bukan
 * diam-diam menghasilkan angka yang tidak cocok dengan itemnya.
 */
class NominalTagihanException extends RuntimeException
{
    public static function diisiLangsung(): self
    {
        return new self(
            'nominal_tagihan tidak boleh diisi langsung (C-10). '
            .'Ubah invoice_items-nya, lalu panggil Invoice::segarkanNominal().'
        );
    }
}
