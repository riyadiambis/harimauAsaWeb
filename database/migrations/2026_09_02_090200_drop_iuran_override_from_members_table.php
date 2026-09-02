<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Iuran seragam untuk semua Warga — alasannya di docs/fitur/03-kas-periode.md,
     * bagian "Perubahan pada fitur sebelumnya".
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('iuran_override');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->unsignedInteger('iuran_override')->nullable()->after('tanggal_naik_warga');
        });
    }
};
