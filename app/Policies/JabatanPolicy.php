<?php

namespace App\Policies;

use App\Models\Jabatan;
use App\Models\User;

/**
 * B-4: yang berhak mengisi/mengubah jabatan hanya Guru Besar dan Sekben Umum.
 */
class JabatanPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->create($user);
    }

    public function view(User $user, Jabatan $jabatan): bool
    {
        return $this->create($user);
    }

    public function create(User $user): bool
    {
        return $user->is_guru_besar || $user->is_sekben;
    }

    /**
     * BR-50: jabatan yang membawa hak akses hanya diurus Guru Besar. Kalau
     * tidak, Sekben bisa mengangkat pengurus dengan mengganti pemegangnya.
     */
    public function update(User $user, Jabatan $jabatan): bool
    {
        return $this->create($user) && (blank($jabatan->hak) || $this->aturHak($user));
    }

    public function aturHak(User $user): bool
    {
        return $user->is_guru_besar || ($user->is_admin && $this->create($user));
    }

    public function delete(User $user, Jabatan $jabatan): bool
    {
        return $this->update($user, $jabatan);
    }
}
