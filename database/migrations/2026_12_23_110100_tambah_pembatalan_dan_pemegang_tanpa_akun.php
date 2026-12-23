<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BR-8: persetujuan yang keliru dibatalkan, barisnya tetap ada.
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak', 'dibatalkan'])->default('menunggu')->change();
        });

        // Pengurus yang belum punya akun tetap bisa tampil di bagan, dan jabatan
        // yang belum ada orangnya tampil sebagai "Belum diisi".
        Schema::table('jabatan', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('nama_pemegang', 150)->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        DB::table('payments')->where('status', 'dibatalkan')->update(['status' => 'ditolak']);
        DB::table('jabatan')->whereNull('user_id')->delete();

        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropColumn('nama_pemegang');
            $table->foreignId('user_id')->nullable(false)->change();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status', ['menunggu', 'disetujui', 'ditolak'])->default('menunggu')->change();
        });
    }
};
