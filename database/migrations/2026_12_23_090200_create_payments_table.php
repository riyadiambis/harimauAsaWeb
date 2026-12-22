<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // BR-8: data pembayaran tidak pernah hilang, jadi tagihan yang punya
            // pembayaran tidak bisa dihapus permanen, lewat akun sekali pun.
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();

            $table->enum('metode', ['transfer', 'tunai', 'subsidi']);

            // Nominal yang seharusnya ditransfer saat bukti dikirim, termasuk
            // angka kode. Disalin supaya acuannya tetap ada walau kodenya sudah
            // dilepas dari tagihan (BR-26).
            $table->unsignedInteger('nominal_diharapkan');
            // BR-28: uang yang benar-benar masuk. Null selama belum diperiksa.
            $table->unsignedInteger('nominal_diterima')->nullable();

            $table->string('bukti_path')->nullable();
            $table->char('bukti_hash', 64)->nullable();

            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu');
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diperiksa_at')->nullable();
            $table->text('catatan')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('bukti_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
