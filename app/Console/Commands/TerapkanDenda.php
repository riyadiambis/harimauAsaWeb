<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Period;
use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * BR-3, BR-5, BR-24, BR-25, dan BR-31: denda keterlambatan.
 *
 * Berjalan setiap hari dan hanya menambah kekurangannya: jumlah denda yang
 * seharusnya dihitung dari tanggal, lalu dibandingkan dengan yang sudah ada.
 * Karena itu server yang mati beberapa hari tidak membuat denda terlewat, dan
 * menjalankannya dua kali tidak membuat denda ganda.
 */
class TerapkanDenda extends Command
{
    /** Batas keras BR-3. Pengaturan boleh lebih kecil, tidak boleh lebih besar. */
    public const BATAS = 3;

    /** BR-24: tenggang sesudah bukti ditolak, sekali per tagihan. */
    public const TENGGANG_HARI = 3;

    protected $signature = 'kas:terapkan-denda';

    protected $description = 'Tambahkan denda untuk tagihan kas yang lewat jatuh tempo';

    public function handle(): int
    {
        if (! Setting::nilai('denda_aktif')) {
            $this->info('Denda sedang dimatikan di pengaturan. Tidak ada yang ditambahkan.');

            return self::SUCCESS;
        }

        $nominal = (int) Setting::nilai('denda_nominal');
        $batas = min(self::BATAS, (int) Setting::nilai('denda_batas'));
        $jumlah = 0;

        Invoice::query()
            ->where('tipe', 'kas')
            // BR-24: yang sedang diperiksa tidak didenda karena pengurus lambat.
            ->where('status', 'pending')
            // BR-5: nominal yang sedang dibekukan kode bayar tidak disentuh.
            ->where(fn (Builder $query) => $query
                ->whereNull('kode_expired_at')
                ->orWhere('kode_expired_at', '<=', now()))
            // BR-34: begitu juga nominal yang sudah tertulis di QRIS yang berlaku.
            ->whereDoesntHave('qris', fn (Builder $query) => $query->berlaku())
            ->whereHas('period', fn (Builder $query) => $query
                ->where('kena_denda', true)
                ->whereDate('tanggal_tutup', '<', today()))
            ->select('id')
            ->chunkById(200, function ($tagihan) use ($nominal, $batas, &$jumlah): void {
                foreach ($tagihan as $satu) {
                    $jumlah += $this->tambahKekurangan($satu->id, $nominal, $batas);
                }
            });

        $this->info("Selesai. Denda baru: {$jumlah}.");

        return self::SUCCESS;
    }

    private function tambahKekurangan(int $invoiceId, int $nominal, int $batas): int
    {
        try {
            return DB::transaction(function () use ($invoiceId, $nominal, $batas): int {
                // Dikunci dan diperiksa ulang: anggotanya bisa saja mengambil
                // kode atau mengirim bukti di sela daftar di atas dibaca.
                $invoice = Invoice::query()->with('period')->lockForUpdate()->findOrFail($invoiceId);

                if ($invoice->status !== 'pending' || $invoice->kodeAktif() || $invoice->qris()->berlaku()->exists() || $this->masihTenggang($invoice)) {
                    return 0;
                }

                $seharusnya = min($batas, $this->kaliTerlewat($invoice->period));
                // Yang sudah dibebaskan ikut dihitung, supaya tidak lahir lagi.
                $sudahAda = $invoice->items()->where('tipe', 'denda')->pluck('urutan_denda')->all();
                $baru = 0;

                for ($ke = 1; $ke <= $seharusnya; $ke++) {
                    if (in_array($ke, $sudahAda, true)) {
                        continue;
                    }

                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'tipe' => 'denda',
                        'deskripsi' => "Denda telat ke-{$ke}",
                        'nominal' => $nominal,
                        'urutan_denda' => $ke,
                    ]);
                    $baru++;
                }

                return $baru;
            });
        } catch (UniqueConstraintViolationException) {
            // Dua eksekusi bersamaan. Unique index menahan yang kedua (BR-3).
            return 0;
        }
    }

    /**
     * Berapa kali "sehari sesudah tanggal tutup" sudah lewat sejak bulan
     * tagihannya. Dengan tanggal tutup 5, itu banyaknya tanggal 6.
     */
    private function kaliTerlewat(Period $periode): int
    {
        $hari = $periode->tanggal_tutup->day + 1;
        $bulanBerjalan = Carbon::today()->startOfMonth();
        $selisih = (int) $periode->tanggal_tutup->copy()->startOfMonth()->diffInMonths($bulanBerjalan);

        // Tanggal tutup di akhir bulan pendek jatuh ke hari terakhirnya.
        $jatuh = min($hari, $bulanBerjalan->daysInMonth);

        return $selisih + (Carbon::today()->day >= $jatuh ? 1 : 0);
    }

    private function masihTenggang(Invoice $invoice): bool
    {
        // "Sekali per tagihan": hanya penolakan pertama yang memberi tenggang.
        // Persetujuan yang dibatalkan ikut, karena kelirunya di pihak pengurus.
        $ditolak = $invoice->payments()->whereIn('status', ['ditolak', 'dibatalkan'])->oldest('diperiksa_at')->first();

        return $ditolak !== null
            && $ditolak->diperiksa_at->copy()->addDays(self::TENGGANG_HARI)->isFuture();
    }
}
