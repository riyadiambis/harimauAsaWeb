<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** BR-55: tiga jabatan pucuk, dan usulan pergantiannya. */
    public function up(): void
    {
        Schema::table('jabatan', function (Blueprint $table) {
            $table->string('pucuk', 20)->nullable();
            $table->unique(['periode_id', 'pucuk']);
        });

        Schema::create('usulan_jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jabatan_id')->constrained('jabatan')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('diusulkan_oleh')->constrained('users')->cascadeOnDelete();
            $table->boolean('serah_terima')->default(false);
            $table->string('status', 20)->default('menunggu')->index();
            $table->json('suara')->nullable();
            $table->string('alasan', 500)->nullable();
            $table->date('berlaku_sampai');
            $table->timestamp('selesai_pada')->nullable();
            $table->timestamps();
        });

        // Yang sudah ada di masa yang aktif ditandai dari nama dan haknya.
        $aktif = DB::table('periode_kepengurusan')->where('aktif', true)->value('id');

        foreach (['guru_besar' => 'Guru Besar%', 'ketua' => 'Ketua Perguruan%'] as $pucuk => $nama) {
            DB::table('jabatan')->where('id', DB::table('jabatan')->where('periode_id', $aktif)->where('nama_jabatan', 'like', $nama)->min('id'))->update(['pucuk' => $pucuk]);
        }

        foreach (DB::table('jabatan')->whereJsonContains('hak', 'admin')->orderBy('id')->get(['id', 'periode_id', 'hak']) as $j) {
            $hak = array_values(array_diff(json_decode($j->hak, true), ['admin']));
            DB::table('jabatan')->where('id', $j->id)->update([
                'hak' => $hak ? json_encode($hak) : null,
                'pucuk' => DB::table('jabatan')->where('periode_id', $j->periode_id)->where('pucuk', 'admin')->exists() ? null : 'admin',
            ]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('jabatan')->where('pucuk', 'admin')->get(['id', 'hak']) as $j) {
            DB::table('jabatan')->where('id', $j->id)->update(['hak' => json_encode([...(json_decode($j->hak ?? '[]', true) ?? []), 'admin'])]);
        }

        Schema::dropIfExists('usulan_jabatan');
        // Foreign key periode_id menumpang di indeks unik ini, jadi diberi indeks sendiri dulu.
        Schema::table('jabatan', fn (Blueprint $table) => $table->index('periode_id'));
        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropUnique(['periode_id', 'pucuk']);
            $table->dropColumn('pucuk');
        });
    }
};
