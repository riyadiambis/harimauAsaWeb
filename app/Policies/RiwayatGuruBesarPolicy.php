<?php

namespace App\Policies;

use App\Models\RiwayatGuruBesar;
use App\Models\User;

/**
 * Riwayat Guru Besar: Guru Besar dan Sekben Umum, sejalan dengan B-4 dan B-16.
 *
 * Isinya sejarah kepemimpinan perguruan, bukan hak akses sistem, jadi Admin
 * tidak ikut — kecuali dia juga memegang salah satu bendera itu.
 */
class RiwayatGuruBesarPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->kelola($user);
    }

    public function view(User $user, RiwayatGuruBesar $riwayat): bool
    {
        return $this->kelola($user);
    }

    public function create(User $user): bool
    {
        return $this->kelola($user);
    }

    public function update(User $user, RiwayatGuruBesar $riwayat): bool
    {
        return $this->kelola($user);
    }

    public function delete(User $user, RiwayatGuruBesar $riwayat): bool
    {
        return $this->kelola($user);
    }

    private function kelola(User $user): bool
    {
        return $user->is_guru_besar || $user->punya('struktur');
    }
}
