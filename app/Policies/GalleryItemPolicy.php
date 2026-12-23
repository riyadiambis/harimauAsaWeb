<?php

namespace App\Policies;

use App\Models\GalleryItem;
use App\Models\User;

/**
 * Foto galeri: Editor saja (PRD 5.2). Pengurus lain yang perlu ikut mengisi
 * tinggal diberi hak Editor oleh Admin.
 */
class GalleryItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_editor;
    }

    public function view(User $user, GalleryItem $foto): bool
    {
        return $user->is_editor;
    }

    public function create(User $user): bool
    {
        return $user->is_editor;
    }

    public function update(User $user, GalleryItem $foto): bool
    {
        return $user->is_editor;
    }

    public function delete(User $user, GalleryItem $foto): bool
    {
        return $user->is_editor;
    }
}
