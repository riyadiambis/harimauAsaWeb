<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;
use App\Support\CatatHadir;
use App\Support\Pengesahan;
use App\Support\Pucuk;

class MemberPolicy
{
    /**
     * B-17: melihat daftar dan rincian anggota.
     *
     * Membaca dipisah tegas dari mengubah. Siapa pun yang lolos gerbang panel
     * (B-15) boleh membacanya — termasuk Editor. Yang boleh MENGUBAH tetap
     * ditentukan B-2, B-5, dan B-6 di bawah, dan tidak ikut melonggar.
     */
    public function viewAny(User $user): bool
    {
        return $user->punyaHakAkses();
    }

    public function view(User $user, Member $member): bool
    {
        return $user->punyaHakAkses();
    }

    /**
     * B-2: mengubah tingkat keanggotaan, sabuk, dan no warga.
     *
     * Admin sengaja TIDAK cukup. Kalau seorang Admin juga memegang salah satu
     * bendera Guru Besar / Sekben, dia lolos lewat bendera itu — bukan lewat
     * status adminnya.
     */
    public function ubahTingkatDanSabuk(User $user, ?Member $member = null): bool
    {
        return $user->is_guru_besar || $user->punya('tingkat', $member);
    }

    /**
     * B-13 dan BR-62: nomor warga hanya diisi pengurus, tidak oleh pemiliknya.
     * Hanya relevan untuk tingkat `warga`.
     */
    public function isiNoWarga(User $user, Member $member): bool
    {
        return $member->tingkat_keanggotaan === 'warga' && $this->ubahTingkatDanSabuk($user, $member);
    }

    /**
     * B-21: menentukan ranting.
     *
     * Pengurus kapan saja; anggota hanya SELAMA rantingnya masih kosong.
     * Sesudah terisi, perpindahan harus lewat pengurus supaya diketahui —
     * ranting dipakai sebagai dasar pengelompokan.
     *
     * Cabang "anggota sendiri" belum punya jalur di kode; halaman
     * /profil-saya belum ada, sama seperti B-13.
     */
    public function ubahRanting(User $user, Member $member): bool
    {
        if ($user->is_guru_besar || $user->punya('anggota', $member)) {
            return true;
        }

        return $user->getKey() === $member->user_id && $member->ranting_id === null;
    }

    /**
     * B-5: mengubah status anggota. Status non-aktif menutup akses masuk, jadi
     * Admin tidak bisa dikunci keluar lewat sini: hak Admin-nya dicabut dulu,
     * dan itu menjaga selalu tersisa satu Admin (B-14).
     */
    public function ubahStatus(User $user, ?Member $member = null): bool
    {
        if ($member?->user !== null && ($member->user->is_admin || in_array($member->user_id, once(fn (): array => Pucuk::kotak()->pluck('user_id')->all()), true))) {
            return false;
        }

        return $user->is_guru_besar || $user->punya('anggota', $member);
    }

    /**
     * B-5: menyetujui pendaftar. Hanya masuk akal untuk yang masih pending.
     */
    public function setujui(User $user, Member $member): bool
    {
        return $this->ubahStatus($user, $member) && $member->status === 'pending';
    }

    /**
     * Membetulkan nama dan nomor WhatsApp. Yang mengurus anggota, ditambah
     * Admin yang juga mereset sandi mereka. Editor tidak.
     */
    public function ubahData(User $user, Member $member): bool
    {
        return $user->is_guru_besar || $user->is_admin || $user->punya('anggota', $member);
    }

    /**
     * B-18: menolak pendaftar. Orang yang sama dengan yang berhak menyetujui,
     * dan sama-sama hanya selama masih pending.
     */
    public function tolak(User $user, Member $member): bool
    {
        return $this->setujui($user, $member);
    }

    /**
     * BR-60: mengesahkan Warga hanya Guru Besar. Admin pun tidak bisa. Sesudah
     * sandinya direset orang lain, ia menunggu dulu seperti saat memberi suara.
     */
    public function sahkan(User $user, ?Member $member = null): bool
    {
        return $user->is_guru_besar && Pucuk::siap($user) && ($member === null || Pengesahan::siap($member));
    }

    /** BR-57: melihat, mengunduh, dan mengganti foto kartu. Pemiliknya, ditambah yang mengurus anggota. */
    public function kelolaKartu(User $user, Member $member): bool
    {
        return $user->getKey() === $member->user_id || $this->ubahData($user, $member);
    }

    /** BR-64: mencatat hadir lewat pindai kartu, hanya di ranting yang dipegangnya. */
    public function catatHadir(User $user, Member $member): bool
    {
        return $member->status === 'aktif' && $member->ranting_id !== null
            && CatatHadir::boleh($user, $member->ranting_id);
    }
}
