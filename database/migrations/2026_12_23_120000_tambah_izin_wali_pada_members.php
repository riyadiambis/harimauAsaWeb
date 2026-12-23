<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Persetujuan data pribadi (UU 27/2022). Yang disimpan hanya siapa yang
     * menyetujui, bukan tanggal lahir atau umurnya. Null untuk akun lama.
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->enum('persetujuan', ['sendiri', 'wali'])->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('persetujuan');
        });
    }
};
