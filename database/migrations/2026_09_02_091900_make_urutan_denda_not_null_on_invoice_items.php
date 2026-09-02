<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menutup lubang unique index pada invoice_items.
 *
 * MySQL menganggap dua NULL berbeda, jadi unique (invoice_id, tipe, urutan_denda)
 * tidak menahan apa pun untuk item iuran yang `urutan_denda`-nya null. Satu
 * tagihan bisa punya dua baris iuran dan nominalnya berlipat tanpa galat.
 *
 * Perbaikannya: urutan_denda jadi NOT NULL DEFAULT 0. Item bertipe iuran
 * memakai nilai 0, denda memakai 1..3 (fitur 04). Sejalan dengan BR-3:
 * dijaga di level database, bukan hanya di kode.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Isi NULL yang sudah ada dengan 0 sebelum menambah constraint.
        DB::table('invoice_items')
            ->whereNull('urutan_denda')
            ->update(['urutan_denda' => 0]);

        Schema::table('invoice_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('urutan_denda')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('invoice_items', function (Blueprint $table) {
            $table->unsignedTinyInteger('urutan_denda')->nullable()->change();
        });

        // Kembalikan item iuran ke null.
        DB::table('invoice_items')
            ->where('tipe', 'iuran')
            ->where('urutan_denda', 0)
            ->update(['urutan_denda' => null]);
    }
};
