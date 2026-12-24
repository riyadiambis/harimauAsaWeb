<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-55: hak pucuk pasti, jadi centang yang tersimpan tidak dipakai lagi. */
    public function up(): void
    {
        Schema::table('jabatan', fn (Blueprint $table) => $table->date('diangkat_pada')->nullable());
        Schema::table('users', fn (Blueprint $table) => $table->timestamp('sandi_direset_pada')->nullable());
        DB::table('jabatan')->whereNotNull('pucuk')->update(['hak' => null, 'boleh_beri' => null]);
    }

    public function down(): void
    {
        Schema::table('jabatan', fn (Blueprint $table) => $table->dropColumn('diangkat_pada'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('sandi_direset_pada'));
    }
};
