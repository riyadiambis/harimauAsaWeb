<?php

namespace App\Policies;

use App\Models\MutasiKas;
use App\Models\User;

/**
 * Buku kas. Menulis hanya Sekben (C-12). Guru Besar boleh membaca, sejalan
 * dengan hak bacanya di tagihan dan AD Pasal 22 yang mengharuskan pengeluaran
 * diketahui Ketua Perguruan atau Guru Besar.
 */
class MutasiKasPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_guru_besar || $user->punya('tagihan') || $user->punya('kas') || $user->punya('lihat_kas');
    }

    public function view(User $user, MutasiKas $mutasi): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->punya('kas');
    }

    /** Catatan keliru dibatalkan dengan alasan, tidak disunting. */
    public function update(User $user, MutasiKas $mutasi): bool
    {
        return false;
    }

    public function delete(User $user, MutasiKas $mutasi): bool
    {
        return $user->punya('kas');
    }
}
