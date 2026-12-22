<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/**
 * Siapa yang boleh MEMBACA daftar tagihan: Guru Besar dan Sekben Umum.
 *
 * Tidak ada aturan bernomor yang mengaturnya — C-12 mengatur siapa boleh
 * MENGELOLA periode kas (is_sekben saja), bukan siapa boleh membaca tagihan.
 * Keputusan ini diambil sadar oleh pemilik produk pada sesi fitur 03, mengikuti
 * pola B-2/B-4/B-5: Guru Besar boleh melihat keadaan kas tanpa bisa menyentuh
 * periodenya. Admin dan Editor tidak.
 *
 * PERHATIKAN: sengaja BERBEDA dari PeriodPolicy yang bersebelahan dengannya di
 * menu Kas. Membaca tagihan lebih longgar daripada mengelola periode, dan itu
 * memang maksudnya. Jangan disamakan.
 */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->baca($user);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->baca($user);
    }

    /**
     * Tagihan lahir dari perintah `kas:terbitkan-tagihan`, tidak pernah diketik
     * pengurus. Tidak ada jalur membuatnya lewat panel, jadi jangan dibuka.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Fitur 03 baca saja. Verifikasi pembayaran (fitur 06) dan pemutihan denda
     * (fitur 04) yang akan membuka jalurnya, dengan aturannya sendiri — bukan
     * dengan melonggarkan yang ini diam-diam.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        return false;
    }

    /**
     * C-13: tagihan tidak pernah dihapus permanen, dan fitur ini tidak punya
     * jalur menghapusnya sama sekali.
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    private function baca(User $user): bool
    {
        return $user->is_guru_besar || $user->is_sekben;
    }
}
