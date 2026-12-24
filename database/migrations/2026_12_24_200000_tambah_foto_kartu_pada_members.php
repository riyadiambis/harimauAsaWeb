<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BR-57: foto kartu warga, disimpan di disk privat.
        Schema::table('members', fn (Blueprint $tabel) => $tabel->string('foto_kartu')->nullable()->after('kode_kartu'));
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $tabel) => $tabel->dropColumn('foto_kartu'));
    }
};
