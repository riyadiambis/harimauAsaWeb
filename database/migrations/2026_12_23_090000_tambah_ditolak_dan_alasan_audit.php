<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * B-18: status `ditolak` untuk pendaftar, dan tempat mencatat alasannya.
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->enum('status', ['pending', 'aktif', 'non_aktif', 'alumni', 'ditolak'])
                ->default('pending')
                ->change();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->text('alasan')->nullable()->after('after');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn('alasan');
        });

        // Enum lama tidak mengenal `ditolak`. Dikembalikan ke `pending`, satu-
        // satunya status lama yang sama-sama belum pernah jadi anggota.
        DB::table('members')->where('status', 'ditolak')->update(['status' => 'pending']);

        Schema::table('members', function (Blueprint $table) {
            $table->enum('status', ['pending', 'aktif', 'non_aktif', 'alumni'])
                ->default('pending')
                ->change();
        });
    }
};
