<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BR-28: uang masuk dan keluar kantong di luar pembayaran tagihan.
     */
    public function up(): void
    {
        Schema::create('mutasi_kas', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['masuk', 'keluar']);
            $table->enum('kategori', ['saldo_awal', 'setoran_tunai', 'donasi', 'pengeluaran', 'biaya_bank', 'koreksi']);
            $table->unsignedInteger('nominal');
            $table->date('tanggal');
            $table->string('keterangan');
            $table->string('bukti_path')->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            // AD Pasal 22: pemakaian dana diketahui Ketua Perguruan atau Guru Besar.
            $table->foreignId('diketahui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_kas');
    }
};
