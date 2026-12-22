<?php

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\User;

/**
 * Riwayat perubahan: Admin saja, dan hanya dibaca. Tidak ada satu pun orang yang
 * boleh mengubah atau menghapus barisnya (BR-17).
 */
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_admin;
    }

    public function view(User $user, AuditLog $log): bool
    {
        return $user->is_admin;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $log): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $log): bool
    {
        return false;
    }
}
