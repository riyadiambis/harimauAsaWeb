<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            // C-3: disalin dari settings.nominal_iuran saat periode dibuat.
            $table->unsignedInteger('nominal_dasar');
            $table->date('tanggal_buka');
            $table->date('tanggal_tutup');
            $table->enum('status', ['draft', 'aktif', 'ditutup'])->default('draft');
            $table->timestamps();

            // C-2: penjaganya di sini, bukan di kode. Job penerbitan boleh
            // jalan dua kali tanpa melahirkan periode kembar.
            $table->unique(['bulan', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periods');
    }
};
