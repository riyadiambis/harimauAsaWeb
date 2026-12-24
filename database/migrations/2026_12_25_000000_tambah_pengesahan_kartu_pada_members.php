<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // BR-60: paraf digital Guru Besar di Kartu Tanda Warga.
        Schema::table('members', function (Blueprint $tabel): void {
            $tabel->string('disahkan_oleh')->nullable()->after('foto_kartu');
            $tabel->dateTime('disahkan_pada')->nullable()->after('disahkan_oleh');
            $tabel->char('paraf', 64)->nullable()->after('disahkan_pada');
        });
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $tabel) => $tabel->dropColumn(['disahkan_oleh', 'disahkan_pada', 'paraf']));
    }
};
