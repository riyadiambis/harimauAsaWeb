<?php

namespace App\Policies;

use App\Models\Jabatan;
use App\Models\User;
use App\Support\Pucuk;
use App\Support\WewenangJabatan;

/**
 * B-4: yang berhak mengisi/mengubah jabatan hanya Guru Besar dan Sekben Umum.
 */
class JabatanPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->create($user) || Pucuk::dipegang($user) !== null;
    }

    public function view(User $user, Jabatan $jabatan): bool
    {
        return $this->create($user);
    }

    /**
     * Melihat dan mengatur bagan. Yang boleh disimpan tiap orang diperiksa lagi
     * per kotak (BR-53).
     */
    public function create(User $user): bool
    {
        return $user->is_guru_besar || $user->is_admin || $user->punya('struktur')
            || $user->jabatanBerlaku()->contains(fn (Jabatan $j): bool => filled($j->boleh_beri));
    }

    public function update(User $user, Jabatan $jabatan): bool
    {
        return WewenangJabatan::bolehUbah($user, $jabatan->exists ? $jabatan->tersimpan() : $jabatan);
    }

    /** Menggeser kotak dan merapikan bagan. Hanya tampilan. */
    public function tata(User $user): bool
    {
        return $user->is_guru_besar || $user->is_admin || $user->punya('struktur');
    }

    public function delete(User $user, Jabatan $jabatan): bool
    {
        return $jabatan->pucuk === null && $this->update($user, $jabatan);
    }
}
