<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

/**
 * Artikel dan pengumuman: Editor saja (PRD 5.2). Pengurus lain yang perlu ikut mengisi
 * tinggal diberi hak Editor oleh Admin.
 */
class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->punya('kabar');
    }

    public function view(User $user, Post $post): bool
    {
        return $user->punya('kabar');
    }

    public function create(User $user): bool
    {
        return $user->punya('kabar');
    }

    public function update(User $user, Post $post): bool
    {
        return $user->punya('kabar');
    }

    public function delete(User $user, Post $post): bool
    {
        return $user->punya('kabar');
    }
}
