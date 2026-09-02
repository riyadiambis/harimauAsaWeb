<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();

            // Tagihan di-soft-delete, jadi jalur ini praktis hanya terpakai saat
            // akun dihapus permanen dan tagihannya ikut terhapus.
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();

            $table->enum('tipe', ['iuran', 'denda']);
            $table->string('deskripsi');
            $table->unsignedInteger('nominal');

            // Fitur 04. Item iuran memakai 0 — lihat migration
            // make_urutan_denda_not_null_on_invoice_items yang menutup lubang
            // unique index di bawah (dua NULL dianggap berbeda oleh MySQL).
            $table->unsignedTinyInteger('urutan_denda')->nullable();
            $table->boolean('dihapuskan')->default(false);
            $table->string('alasan_penghapusan')->nullable();

            $table->timestamps();

            // Batas 3 denda per tagihan (fitur 04) dijaga di sini, bukan di job.
            $table->unique(['invoice_id', 'tipe', 'urutan_denda']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
