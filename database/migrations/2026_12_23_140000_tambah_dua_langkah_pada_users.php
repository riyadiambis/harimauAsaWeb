<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A-13: kode masuk dua langkah. Kuncinya disimpan terenkripsi. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('dua_langkah_kunci')->nullable();
            $table->dateTime('dua_langkah_sejak')->nullable();
            // Kode yang sudah dipakai tidak boleh dipakai lagi.
            $table->unsignedBigInteger('dua_langkah_terakhir')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['dua_langkah_kunci', 'dua_langkah_sejak', 'dua_langkah_terakhir']);
        });
    }
};
