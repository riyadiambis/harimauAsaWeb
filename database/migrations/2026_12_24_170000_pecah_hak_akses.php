<?php

use App\Support\Hak;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BR-52 dan BR-53. Hak yang sudah dipegang orang dipindah apa adanya: tidak
     * ada yang bertambah atau berkurang karena migrasi ini.
     */
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->json('hak')->nullable()->after('is_admin'));

        Schema::table('jabatan', function (Blueprint $table) {
            $table->json('boleh_beri')->nullable();
            $table->foreignId('wilayah_id')->nullable()->constrained('wilayah')->nullOnDelete();
            $table->foreignId('serah_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('serah_sampai')->nullable();
        });

        $rinci = fn (array $lama): ?string => ($baru = Hak::rapikan(collect($lama)->flatMap(fn (string $k): array => Hak::PAKET[$k] ?? [])->unique())) ? json_encode($baru) : null;

        foreach (DB::table('jabatan')->whereNotNull('hak')->get(['id', 'hak']) as $j) {
            DB::table('jabatan')->where('id', $j->id)->update(['hak' => $rinci(json_decode($j->hak, true) ?? [])]);
        }

        foreach (DB::table('users')->get(['id', 'is_sekben', 'is_editor', 'is_pelatih', 'hak_dari_jabatan']) as $u) {
            $jabatan = json_decode($u->hak_dari_jabatan ?? '[]', true) ?? [];
            $langsung = array_diff(array_filter(array_keys(Hak::PAKET), fn (string $k): bool => (bool) $u->{$k}), $jabatan);
            DB::table('users')->where('id', $u->id)->update(['hak' => $rinci($langsung), 'hak_dari_jabatan' => $rinci($jabatan)]);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_sekben', 'is_editor', 'is_pelatih']));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_sekben')->default(false);
            $table->boolean('is_editor')->default(false);
            $table->boolean('is_pelatih')->default(false);
        });

        // Hanya paket yang lengkap yang bisa dikembalikan.
        $paket = fn (?string $hak): array => array_keys(array_filter(Hak::PAKET, fn (array $isi): bool => array_diff($isi, json_decode($hak ?? '[]', true) ?? []) === []));

        foreach (DB::table('users')->get(['id', 'hak', 'hak_dari_jabatan']) as $u) {
            $jabatan = $paket($u->hak_dari_jabatan);
            DB::table('users')->where('id', $u->id)->update([
                ...array_fill_keys([...$paket($u->hak), ...$jabatan], true),
                'hak_dari_jabatan' => $jabatan ? json_encode($jabatan) : null,
            ]);
        }

        foreach (DB::table('jabatan')->whereNotNull('hak')->get(['id', 'hak']) as $j) {
            $lama = $paket($j->hak);
            DB::table('jabatan')->where('id', $j->id)->update(['hak' => $lama ? json_encode($lama) : null]);
        }

        Schema::table('jabatan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wilayah_id');
            $table->dropConstrainedForeignId('serah_user_id');
            $table->dropColumn(['boleh_beri', 'serah_sampai']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('hak'));
    }
};
