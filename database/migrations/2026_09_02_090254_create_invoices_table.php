<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();

            // Akun dihapus permanen → tagihannya ikut. Soft delete akun tidak
            // menyentuh apa pun di sini.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->enum('tipe', ['kas', 'kumpulan'])->default('kas');

            // C-13 + tabel hapus induk: periode yang masih punya tagihan
            // ditolak, bukan ikut menghapus tagihannya.
            $table->foreignId('period_id')->nullable()->constrained()->restrictOnDelete();

            // C-10: tidak pernah diisi langsung, selalu hasil hitung ulang item.
            $table->unsignedInteger('nominal_tagihan');
            $table->unsignedInteger('nominal_bayar')->nullable();

            $table->enum('status', ['pending', 'menunggu_verifikasi', 'lunas', 'dibatalkan'])
                ->default('pending');

            $table->string('kode_unik')->nullable();
            $table->dateTime('kode_expired_at')->nullable();
            $table->dateTime('paid_at')->nullable();

            $table->timestamps();
            // C-13: tagihan tidak pernah dihapus permanen.
            $table->softDeletes();

            // C-6: penjaga idempotensi. Job boleh jalan dua kali tanpa
            // melahirkan tagihan kembar untuk orang dan periode yang sama.
            $table->unique(['user_id', 'period_id']);

            // Fitur 05 menyapu kode unik yang kedaluwarsa lewat dua kolom ini.
            $table->index(['status', 'kode_expired_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
