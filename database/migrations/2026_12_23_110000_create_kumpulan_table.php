<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur 08: pengumpulan dana di luar kas bulanan. Tagihannya memakai tabel
     * `invoices` yang sama, jadi alur bayar dan verifikasinya tidak ditulis ulang.
     */
    public function up(): void
    {
        Schema::create('kumpulan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('deskripsi', 500)->nullable();
            $table->unsignedInteger('nominal');
            $table->enum('target', ['semua', 'anggota', 'warga', 'pilih'])->default('semua');
            // Id akun yang ditagih. Hanya terisi kalau target = pilih.
            $table->json('peserta')->nullable();
            $table->date('tanggal_tutup')->nullable();
            $table->enum('status', ['draft', 'aktif', 'ditutup'])->default('draft');
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('kumpulan_id')->nullable()->after('period_id')->constrained('kumpulan')->restrictOnDelete();

            // Penjaga yang sama dengan (user_id, period_id): ditagihkan dua kali
            // tidak melahirkan tagihan kembar.
            $table->unique(['user_id', 'kumpulan_id']);
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Foreign key user_id bisa menumpang index ini, jadi urutannya penting.
            $table->dropForeign(['kumpulan_id']);
            $table->dropUnique(['user_id', 'kumpulan_id']);
            $table->dropColumn('kumpulan_id');
        });

        Schema::dropIfExists('kumpulan');
    }
};
