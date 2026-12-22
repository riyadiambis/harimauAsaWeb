<?php

namespace App\Support;

/**
 * Tally satu eksekusi `kas:terbitkan-tagihan`.
 *
 * Perintahnya menaruh objek ini di container (`app()->instance(...)`) sesudah
 * selesai, supaya pemanggil selain konsol — tombol "terbitkan tagihan" di panel
 * — bisa melaporkan angkanya tanpa mengurai teks keluaran perintah, dan tanpa
 * menyalin ulang logika penerbitannya.
 *
 * Kalau belum pernah ada eksekusi, container membuat instance bawaan yang
 * semuanya nol — bukan null yang harus dijaga di setiap pemanggil.
 */
class HasilPenerbitanTagihan
{
    public function __construct(
        public string $periode = '',
        public int $baru = 0,
        public int $dilewati = 0,
        public int $bentrok = 0,
    ) {}
}
