<?php

namespace App\Policies;

use App\Models\Kumpulan;
use App\Models\User;

/**
 * Kumpulan termasuk urusan kas: Sekben mengelola (C-12), Guru Besar membaca.
 */
class KumpulanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_sekben || $user->is_guru_besar;
    }

    public function view(User $user, Kumpulan $kumpulan): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->is_sekben;
    }

    /** Hanya selama draf. Sesudah ditagihkan, jumlahnya terkunci di model juga. */
    public function update(User $user, Kumpulan $kumpulan): bool
    {
        return $user->is_sekben && $kumpulan->status === 'draft';
    }

    public function delete(User $user, Kumpulan $kumpulan): bool
    {
        return $user->is_sekben && $kumpulan->status === 'draft';
    }

    /** Menagihkan, menutup, dan membatalkan. */
    public function jalankan(User $user, Kumpulan $kumpulan): bool
    {
        return $user->is_sekben && $kumpulan->status !== 'ditutup';
    }
}
