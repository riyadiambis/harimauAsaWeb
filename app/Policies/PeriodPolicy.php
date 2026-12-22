<?php

namespace App\Policies;

use App\Models\Period;
use App\Models\User;

/**
 * C-12: yang berhak mengelola periode kas **`is_sekben` saja**.
 *
 * PERHATIKAN: ini berbeda dari semua policy lain di panel. B-2, B-4, B-5, dan
 * B-16 semuanya memberi wewenang ke Guru Besar DAN Sekben bersama; di sini Guru
 * Besar tidak ikut, kecuali ia kebetulan juga memegang `is_sekben`. Admin juga
 * tidak — sama seperti B-2, status admin bukan jalan masuk ke urusan isi.
 *
 * Turunannya PRD bagian 5.2: seluruh urusan kas ada pada Sekben Umum. Jangan
 * disamakan dengan policy tetangganya hanya karena bentuk kelasnya mirip.
 */
class PeriodPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->kelola($user);
    }

    public function view(User $user, Period $period): bool
    {
        return $this->kelola($user);
    }

    /**
     * C-1: jalur manual untuk menambal bulan yang terlewat saat server mati
     * tanggal 1.
     */
    public function create(User $user): bool
    {
        return $this->kelola($user);
    }

    /**
     * Berhak mengubah tidak berarti boleh mengubah apa saja: `nominal_dasar`
     * periode yang sudah `aktif` atau `ditutup` ditolak pagar di model (C-11),
     * bukan di sini. Policy menjawab "siapa", pagar model menjawab "kapan".
     */
    public function update(User $user, Period $period): bool
    {
        return $this->kelola($user);
    }

    /**
     * Sama seperti B-9 untuk periode kepengurusan: periode yang masih punya
     * tagihan ditolak pagar di model dan foreign key, bukan oleh policy ini.
     */
    public function delete(User $user, Period $period): bool
    {
        return $this->kelola($user);
    }

    /**
     * C-12. Satu-satunya bendera yang dibaca. Guru Besar yang juga Sekben lolos
     * lewat `is_sekben`-nya, bukan lewat status Guru Besar-nya.
     */
    private function kelola(User $user): bool
    {
        return (bool) $user->is_sekben;
    }
}
