<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-51: pendamping atasan, misalnya Sekretaris. Tidak sebaris dengan Ketua Cabang. */
    public function up(): void
    {
        Schema::table('jabatan', fn (Blueprint $table) => $table->boolean('pendamping')->default(false));
        DB::table('jabatan')->whereNotNull('parent_id')
            ->where(fn ($q) => $q->where('nama_jabatan', 'like', 'Sekretaris%')->orWhere('nama_jabatan', 'like', 'Bendahara%'))
            ->update(['pendamping' => true, 'pos_x' => null, 'pos_y' => null]);
    }

    public function down(): void
    {
        Schema::table('jabatan', fn (Blueprint $table) => $table->dropColumn('pendamping'));
    }
};
