<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-51: letak kotak di bagan. Kosong berarti diatur otomatis. */
    public function up(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->integer('pos_x')->nullable();
            $table->integer('pos_y')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('jabatan', fn (Blueprint $table) => $table->dropColumn(['pos_x', 'pos_y']));
    }
};
