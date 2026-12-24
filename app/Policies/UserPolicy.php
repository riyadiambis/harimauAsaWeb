<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * B-6: memberi dan mencabut hak akses langsung ke orangnya.
     *
     * BR-49: Guru Besar boleh mengangkat semua hak rinci, tetapi
     * bukan untuk dirinya sendiri dan tidak menyentuh Admin atau Guru Besar.
     * Yang boleh diubahnya dibatasi User::hakYangBolehDiberi().
     */
    public function ubahHakAkses(User $user, User $target): bool
    {
        return $user->is_admin
            || ($user->is_guru_besar && ! $user->is($target) && ! $target->is_admin && ! $target->is_guru_besar);
    }

    /**
     * B-14: pencabutan hak admin punya dua pagar tambahan di atas B-6 — tidak
     * boleh mencabut milik sendiri, dan admin terakhir tidak boleh dicabut.
     */
    public function cabutHakAdmin(User $user, User $target): bool
    {
        if (! $user->is_admin) {
            return false;
        }

        if ($user->getKey() === $target->getKey()) {
            return false;
        }

        return ! $target->adminTerakhir();
    }

    /**
     * A-13: membantu yang kehilangan HP. Admin saja, dan bukan untuk dirinya
     * sendiri: itu lewat halamannya, yang meminta kodenya dulu.
     */
    public function matikanDuaLangkah(User $user, User $target): bool
    {
        return $user->is_admin && $target->dua_langkah_sejak !== null && ! $user->is($target);
    }

    /**
     * A-7: reset kata sandi anggota: Guru Besar, Sekben Umum, atau Admin.
     *
     * Sandi sementaranya terbaca oleh yang mereset. Karena itu akun yang punya
     * hak akses hanya boleh direset Admin: kalau tidak, Sekben bisa masuk
     * sebagai Admin atau sebagai Guru Besar yang mengawasi kasnya.
     */
    public function resetSandi(User $user, User $target): bool
    {
        if ($target->punyaHakAkses() && ! $user->is($target)) {
            return $user->is_admin;
        }

        return $user->is_guru_besar || $user->is_admin || $user->punya('anggota', $target->member);
    }
}
