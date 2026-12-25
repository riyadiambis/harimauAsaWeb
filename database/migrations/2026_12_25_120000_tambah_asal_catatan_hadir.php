<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kehadiran', function (Blueprint $table): void {
            // Kosong untuk catatan lama, yang asalnya memang tidak diketahui.
            $table->string('cara', 10)->nullable();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('dicatat_pada')->nullable();
            $table->string('keberatan', 200)->nullable();
            $table->dateTime('keberatan_pada')->nullable();
            $table->dateTime('keberatan_selesai')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kehadiran', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('dicatat_oleh');
            $table->dropColumn(['cara', 'dicatat_pada', 'keberatan', 'keberatan_pada', 'keberatan_selesai']);
        });
    }
};
