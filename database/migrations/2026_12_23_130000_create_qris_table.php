<?php

use App\Models\Payment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BR-32 sampai BR-35: QRIS Midtrans. Satu baris untuk satu kode QR yang
     * pernah ditampilkan, termasuk yang tidak jadi dibayar.
     */
    public function up(): void
    {
        Schema::create('qris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('order_id', 50)->unique();
            // Dibekukan saat kodenya dibuat. Uang yang masuk harus sama persis.
            $table->unsignedInteger('nominal');
            $table->text('isi');
            $table->enum('status', ['menunggu', 'dibayar', 'hangus'])->default('menunggu');
            // Dibuat dalam mode uji Midtrans, tanpa uang sungguhan.
            $table->boolean('uji');
            // Alamat gambar yang diminta simulator Midtrans. Hanya diisi di mode uji.
            $table->string('url_uji')->nullable();
            $table->dateTime('habis_at');
            $table->timestamps();

            $table->index(['status', 'habis_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('metode', ['transfer', 'tunai', 'subsidi', 'qris'])->change();
        });

        Schema::table('mutasi_kas', function (Blueprint $table) {
            $table->enum('kategori', ['saldo_awal', 'setoran_tunai', 'donasi', 'pengeluaran', 'biaya_bank', 'koreksi', 'pencairan_qris', 'potongan_qris'])->change();
        });
    }

    public function down(): void
    {
        // BR-8: riwayat uang tidak dibuang demi mundur satu versi.
        if (Payment::withTrashed()->where('metode', 'qris')->exists()
            || DB::table('mutasi_kas')->whereIn('kategori', ['pencairan_qris', 'potongan_qris'])->exists()) {
            throw new RuntimeException('Sudah ada pembayaran QRIS. Kembalikan dari cadangan, jangan lewat rollback.');
        }

        Schema::table('mutasi_kas', function (Blueprint $table) {
            $table->enum('kategori', ['saldo_awal', 'setoran_tunai', 'donasi', 'pengeluaran', 'biaya_bank', 'koreksi'])->change();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('metode', ['transfer', 'tunai', 'subsidi'])->change();
        });

        Schema::dropIfExists('qris');
    }
};
