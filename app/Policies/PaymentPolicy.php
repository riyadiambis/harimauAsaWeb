<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

/**
 * Verifikasi pembayaran: hak `tagihan` saja, sama seperti C-12. Guru Besar dan
 * Admin tidak, kecuali mereka juga memegang bendera itu.
 */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->punya('tagihan');
    }

    /**
     * Pemilik tagihan boleh melihat buktinya sendiri.
     */
    public function view(User $user, Payment $payment): bool
    {
        return $user->punya('tagihan') || $payment->invoice?->user_id === $user->getKey();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    /** BR-8: pembayaran tidak pernah dihapus. */
    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }

    /** Membatalkan persetujuan yang keliru. Sekben saja, alasannya wajib. */
    public function batalkan(User $user, Payment $payment): bool
    {
        return $user->punya('tagihan') && $payment->status === 'disetujui';
    }

    public function putuskan(User $user, Payment $payment): bool
    {
        return $user->punya('tagihan') && $payment->status === 'menunggu';
    }
}
