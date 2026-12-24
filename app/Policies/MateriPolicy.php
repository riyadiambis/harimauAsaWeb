<?php

namespace App\Policies;

use App\Models\Materi;
use App\Models\User;

/**
 * Materi jurus dikelola Guru Besar, Sekben Umum, dan Admin (ROADMAP fitur 13).
 * Editor tidak.
 */
class MateriPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->kelola($user);
    }

    public function view(User $user, Materi $materi): bool
    {
        return $this->kelola($user);
    }

    public function create(User $user): bool
    {
        return $this->kelola($user);
    }

    public function update(User $user, Materi $materi): bool
    {
        return $this->kelola($user);
    }

    public function delete(User $user, Materi $materi): bool
    {
        return $this->kelola($user);
    }

    /**
     * BR-20: menonton. Warga aktif, ditambah yang memang mengelolanya.
     */
    public function tonton(User $user): bool
    {
        return $this->kelola($user)
            || ($user->member?->tingkat_keanggotaan === 'warga' && $user->member->status === 'aktif');
    }

    private function kelola(User $user): bool
    {
        return $user->is_guru_besar || $user->punya('materi') || $user->is_admin;
    }
}
