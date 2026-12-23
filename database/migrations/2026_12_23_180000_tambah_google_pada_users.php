<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-45: akun Google yang ditautkan untuk masuk. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Nomor tetap dari Google. Alamat emailnya bisa ganti, nomor ini tidak.
            $table->string('google_id', 64)->nullable()->unique();
            $table->string('google_email')->nullable();
            $table->timestamp('google_sejak')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['google_id', 'google_email', 'google_sejak']));
    }
};
