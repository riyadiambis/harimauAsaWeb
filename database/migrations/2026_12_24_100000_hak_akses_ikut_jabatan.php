<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-49 dan BR-50. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_pelatih')->default(false);
            // Hak yang menyala karena jabatannya, supaya hanya itu yang dicabut
            // saat jabatannya selesai. Yang diberikan langsung tidak ikut.
            $table->json('hak_dari_jabatan')->nullable();
        });

        Schema::table('jabatan', function (Blueprint $table) {
            $table->json('hak')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', fn (Blueprint $table) => $table->dropColumn('hak'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_pelatih', 'hak_dari_jabatan']));
    }
};
