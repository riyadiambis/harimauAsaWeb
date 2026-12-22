<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periods', function (Blueprint $table) {
            // BR-30: disalin dari settings saat periode dibuat, sama seperti
            // nominal_dasar (C-3). Null berarti periode lama, dibaca ["warga"].
            $table->json('tingkat_wajib')->nullable()->after('nominal_dasar');

            // BR-31: denda hanya untuk periode yang terbit saat dendanya
            // sudah menyala. Periode lama tidak pernah kena mundur.
            $table->boolean('kena_denda')->default(false)->after('tingkat_wajib');
        });

        Schema::table('invoices', function (Blueprint $table) {
            // BR-6: dua tagihan tidak boleh menunggu nominal transfer yang sama.
            // Kolomnya dikosongkan begitu kodenya lepas atau tagihannya diputus,
            // jadi yang tersisa di sini selalu nominal yang sedang dipakai.
            $table->unique('nominal_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropUnique(['nominal_bayar']);
        });

        Schema::table('periods', function (Blueprint $table) {
            $table->dropColumn(['tingkat_wajib', 'kena_denda']);
        });
    }
};
