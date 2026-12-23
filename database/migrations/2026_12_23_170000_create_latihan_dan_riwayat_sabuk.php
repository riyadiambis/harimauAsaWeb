<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-42 absensi, BR-43 riwayat sabuk, BR-44 kartu anggota. */
    public function up(): void
    {
        Schema::create('latihan', function (Blueprint $table) {
            $table->id();
            // Ranting boleh dihapus, catatan hadir orangnya tetap ada.
            $table->foreignId('ranting_id')->nullable()->constrained('ranting')->nullOnDelete();
            $table->date('tanggal');
            $table->string('catatan', 200)->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // Satu ranting satu absensi per hari.
            $table->unique(['ranting_id', 'tanggal']);
        });

        Schema::create('kehadiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('latihan_id')->constrained('latihan')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['hadir', 'izin', 'tidak']);
            $table->unique(['latihan_id', 'member_id']);
        });

        Schema::create('riwayat_sabuk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('tingkatan', 30);
            $table->date('tanggal');
            $table->timestamps();
            $table->unique(['member_id', 'tingkatan']);
        });

        Schema::table('members', function (Blueprint $table) {
            $table->string('kode_kartu', 32)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('members', fn (Blueprint $table) => $table->dropColumn('kode_kartu'));
        Schema::dropIfExists('riwayat_sabuk');
        Schema::dropIfExists('kehadiran');
        Schema::dropIfExists('latihan');
    }
};
