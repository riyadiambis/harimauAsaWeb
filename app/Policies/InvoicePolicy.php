<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

/**
 * Siapa yang boleh MEMBACA daftar tagihan: Guru Besar dan Sekben Umum.
 *
 * Tidak ada aturan bernomor yang mengaturnya — C-12 mengatur siapa boleh
 * MENGELOLA periode kas (hak tagihan saja), bukan siapa boleh membaca tagihan.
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
     * Tagihan tidak pernah disunting bebas. Pemutihan denda dan pencatatan
     * pembayaran punya aturannya sendiri di bawah, tidak lewat pintu ini.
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

    /**
     * Fitur 05: halaman bayar. Hanya pemilik tagihannya, pengurus sekali pun
     * tidak. Kode bayar orang lain bukan urusan siapa-siapa.
     */
    public function bayar(User $user, Invoice $invoice): bool
    {
        return $invoice->user_id === $user->getKey();
    }

    /** Tanda terima: pemiliknya, dan Sekben kalau diminta mencetakkan. */
    public function kuitansi(User $user, Invoice $invoice): bool
    {
        return $this->bayar($user, $invoice) || $user->punya('tagihan');
    }

    /**
     * Fitur 04: membebaskan denda. Sekben saja, sejalan dengan C-12.
     */
    public function bebaskanDenda(User $user, Invoice $invoice): bool
    {
        return $user->punya('tagihan') && ! in_array($invoice->status, ['lunas', 'dibatalkan'], true);
    }

    /**
     * Fitur 06: mencatat pembayaran yang tidak lewat halaman anggota.
     */
    public function catatPembayaran(User $user, Invoice $invoice): bool
    {
        return $user->punya('tagihan') && $invoice->status === 'pending';
    }

    private function baca(User $user): bool
    {
        return $user->is_guru_besar || $user->punya('tagihan') || $user->punya('kas') || $user->punya('lihat_kas');
    }
}
