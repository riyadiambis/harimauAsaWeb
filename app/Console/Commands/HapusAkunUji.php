<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Latihan;
use App\Models\Member;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\Qris;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Dijalankan sekali, tepat sebelum dipakai untuk uang sungguhan: membuang akun
 * uji beserta tagihan, pembayaran, dan catatan kas yang mereka buat.
 *
 * Satu-satunya tempat pembayaran dihapus permanen (pengecualian BR-8), karena
 * uangnya memang tidak pernah ada.
 */
class HapusAkunUji extends Command
{
    protected $signature = 'akun-uji:hapus {--ya : Jalankan tanpa bertanya}';

    protected $description = 'Hapus semua akun uji dan datanya sebelum dipakai sungguhan';

    public function handle(): int
    {
        $uji = User::withTrashed()->whereIn('username', array_keys(config('akun_uji.sandi')))->pluck('id');

        if ($uji->isEmpty()) {
            $this->info('Tidak ada akun uji.');

            return self::SUCCESS;
        }

        $admin = User::where('is_admin', true)->whereNotIn('id', $uji)
            ->whereHas('member', fn ($q) => $q->where('status', 'aktif'))->exists();

        if (! $admin) {
            $this->error('Belum ada Admin sungguhan. Buat dulu dengan akun:buat-pengurus, supaya panel tidak terkunci.');

            return self::FAILURE;
        }

        // Orang sungguhan yang pembayarannya diputuskan akun uji: jangan dihapus diam-diam.
        $campur = Payment::withTrashed()->whereIn('diperiksa_oleh', $uji)
            ->whereHas('invoice', fn ($q) => $q->withTrashed()->whereNotIn('user_id', $uji))->count();

        if ($campur > 0) {
            $this->error("{$campur} pembayaran anggota sungguhan diputuskan oleh akun uji. Periksa dulu, tidak ada yang dihapus.");

            return self::FAILURE;
        }

        if (! $this->option('ya') && ! $this->confirm("Hapus permanen {$uji->count()} akun uji beserta datanya?")) {
            return self::FAILURE;
        }

        $berkas = DB::transaction(function () use ($uji): array {
            $tagihan = Invoice::withTrashed()->whereIn('user_id', $uji)->pluck('id');
            $bayar = Payment::withTrashed()->whereIn('invoice_id', $tagihan);
            $mutasi = MutasiKas::withTrashed()->whereIn('dicatat_oleh', $uji);
            $berkas = [...$bayar->clone()->pluck('bukti_path'), ...$mutasi->clone()->pluck('bukti_path')];

            // Langsung ke tabel: penghapusan data uji tidak perlu melahirkan audit.
            Qris::whereIn('invoice_id', $tagihan)->toBase()->delete();
            $bayar->toBase()->delete();
            $mutasi->toBase()->delete();
            InvoiceItem::whereIn('invoice_id', $tagihan)->toBase()->delete();
            Invoice::withTrashed()->whereIn('id', $tagihan)->toBase()->delete();
            AuditLog::whereIn('actor_id', $uji)->toBase()->delete();
            // Absensi contoh, asal tidak memuat orang sungguhan.
            Latihan::whereIn('dicatat_oleh', $uji)
                ->whereDoesntHave('kehadiran', fn ($q) => $q->whereNotIn('member_id', Member::whereIn('user_id', $uji)->select('id')))
                ->toBase()->delete();
            DB::table('sessions')->whereIn('user_id', $uji)->delete();
            User::withTrashed()->whereIn('id', $uji)->toBase()->delete();

            return array_filter($berkas);
        });

        Storage::disk('local')->delete($berkas);
        $this->info("{$uji->count()} akun uji dan datanya sudah dihapus.");

        return self::SUCCESS;
    }
}
