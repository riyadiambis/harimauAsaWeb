<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ranting', function (Blueprint $table) {
            $table->string('jadwal_latihan', 150)->nullable()->after('nama');
            $table->string('tempat_latihan', 200)->nullable()->after('jadwal_latihan');
        });
    }

    public function down(): void
    {
        Schema::table('ranting', function (Blueprint $table) {
            $table->dropColumn(['jadwal_latihan', 'tempat_latihan']);
        });
    }
};
