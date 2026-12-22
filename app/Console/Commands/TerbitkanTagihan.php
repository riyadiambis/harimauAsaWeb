<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\Period;
use App\Models\Setting;
use App\Support\HasilPenerbitanTagihan;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * C-1, C-6, C-7, C-8, C-14: penerbitan tagihan kas bulanan.
 *
 * Boleh dijalankan kapan saja, termasuk di tengah bulan. Idempoten — dijalankan
 * dua kali menghasilkan keadaan akhir yang sama. Warga baru yang muncul setelah
 * periode terbit ditambal pada eksekusi berikutnya.
 *
 * Audit (C-15) tidak ditulis di sini. Ia menempel di model lewat trait
 * MencatatAudit, jadi pelakunya null sendiri saat perintah jalan di konsol.
 *
 * `--bulan` dan `--tahun` ada untuk C-1: menambal bulan yang terlewat, dan
 * dipakai tombol "terbitkan tagihan" di panel periode kas. Tanpa keduanya
 * perintah selalu memakai bulan berjalan, persis seperti saat dijadwalkan.
 */
class TerbitkanTagihan extends Command
{
    protected $signature = 'kas:terbitkan-tagihan
        {--bulan= : Bulan periode (1-12). Bawaannya bulan berjalan}
        {--tahun= : Tahun periode. Bawaannya tahun berjalan}';

    protected $description = 'Terbitkan tagihan kas bulanan untuk semua Warga aktif yang memenuhi syarat';

    public function handle(): int
    {
        $sekarang = Carbon::now();

        // Sengaja memeriksa null, bukan memakai ?: — `--bulan=0` adalah nilai
        // yang diberikan orang dan harus ditolak, bukan diam-diam diganti bulan
        // berjalan.
        $bulan = (int) ($this->option('bulan') ?? $sekarang->month);
        $tahun = (int) ($this->option('tahun') ?? $sekarang->year);

        if ($bulan < 1 || $bulan > 12) {
            $this->error("Bulan {$bulan} tidak sah. Isi 1 sampai 12.");

            return self::FAILURE;
        }

        if ($tahun < 2000 || $tahun > 2100) {
            $this->error("Tahun {$tahun} tidak sah.");

            return self::FAILURE;
        }

        $this->info("Memeriksa periode {$bulan}/{$tahun} (waktu jalan: {$sekarang->format('Y-m-d H:i')})…");

        // 1. Cari atau buat periode bulan berjalan (C-8).
        //    Kalau dijalankan di tengah bulan, tanggal_buka dan tanggal_tutup
        //    tetap dihitung dari tanggal 1 — bukan dari hari perintah dijalankan.
        $periode = $this->cariAtauBuatPeriode($bulan, $tahun);

        $this->line(sprintf(
            'Periode: %s · nominal_dasar %d · buka %s · tutup %s · status %s',
            $periode->label(),
            $periode->nominal_dasar,
            $periode->tanggal_buka->format('Y-m-d'),
            $periode->tanggal_tutup->format('Y-m-d'),
            $periode->status,
        ));

        // C-11: periode `ditutup` tidak boleh menerima tagihan baru.
        if ($periode->status === 'ditutup') {
            $this->warn('Periode sudah ditutup. Tidak ada tagihan yang diterbitkan.');
            $this->umumkanHasil(new HasilPenerbitanTagihan($periode->label()));

            return self::SUCCESS;
        }

        // 2. Kumpulkan Warga aktif yang memenuhi C-4 dan C-5.
        $wargaIds = $this->kumpulkanWargaLayak($periode);

        // 3. Cari yang belum punya tagihan di periode ini (C-7).
        $sudahPunya = Invoice::where('period_id', $periode->id)->pluck('user_id');
        $belumPunya = $wargaIds->diff($sudahPunya);
        $dilewati = $wargaIds->count() - $belumPunya->count();

        $this->line("Warga layak: {$wargaIds->count()} · sudah punya tagihan: {$dilewati} · akan diterbitkan: {$belumPunya->count()}");

        // 4. Buat tagihan (C-6: idempotensi dijaga unique index).
        $berhasil = 0;
        $bentrok = 0;

        foreach ($belumPunya as $userId) {
            try {
                // Tagihan dan itemnya lahir bersama atau tidak sama sekali —
                // tagihan bernominal 0 tanpa item adalah tagihan yang salah.
                DB::transaction(function () use ($userId, $periode): void {
                    $invoice = Invoice::create([
                        'user_id' => $userId,
                        'period_id' => $periode->id,
                        'tipe' => 'kas',
                        'status' => 'pending',
                    ]);

                    // C-10: satu item iuran bernominal periods.nominal_dasar.
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'tipe' => 'iuran',
                        'deskripsi' => "Iuran kas {$periode->label()}",
                        'nominal' => $periode->nominal_dasar,
                        'urutan_denda' => 0,
                    ]);
                });

                $berhasil++;
            } catch (QueryException $e) {
                // C-6: dua eksekusi bersamaan bisa lolos pemeriksaan langkah 3
                // berbarengan. Yang kalah ditahan unique (user_id, period_id) di
                // database dan ditelan di sini, bukan dilempar ke permukaan.
                if (! $this->adalahPelanggaranUnik($e)) {
                    throw $e;
                }

                $bentrok++;
            }
        }

        // 5. Tandai periode aktif (C-11).
        if ($periode->status === 'draft') {
            $periode->update(['status' => 'aktif']);
            $this->line('Status periode: draft -> aktif');
        }

        $this->info("Selesai. Tagihan baru: {$berhasil} · dilewati karena sudah ada: {$dilewati}".
            ($bentrok > 0 ? " · ditolak database karena bentrok: {$bentrok}" : ''));

        $this->umumkanHasil(new HasilPenerbitanTagihan($periode->label(), $berhasil, $dilewati, $bentrok));

        return self::SUCCESS;
    }

    /**
     * Menaruh tally eksekusi ini di container.
     *
     * Panel memanggil perintah ini lewat Artisan::call() lalu mengambil angkanya
     * dari sini — supaya notifikasi untuk Sekben tidak perlu mengurai teks
     * keluaran, dan tidak ada satu pun baris logika penerbitan yang ditulis dua
     * kali.
     */
    private function umumkanHasil(HasilPenerbitanTagihan $hasil): void
    {
        $this->laravel->instance(HasilPenerbitanTagihan::class, $hasil);
    }

    /**
     * Cari periode yang sudah ada, atau buat yang baru (C-3, C-8).
     *
     * nominal_dasar disalin dari settings saat periode dibuat. Periode yang
     * sudah ada TIDAK pernah disegarkan ulang dari settings — iuran yang naik
     * tahun depan tidak boleh mengubah tagihan bulan lalu.
     */
    private function cariAtauBuatPeriode(int $bulan, int $tahun): Period
    {
        $periode = Period::where('bulan', $bulan)->where('tahun', $tahun)->first();

        if ($periode !== null) {
            return $periode;
        }

        // C-8: tanggal jendela selalu dihitung dari tanggal 1 bulan itu, bukan
        // dari hari perintah dijalankan.
        $awalBulan = Carbon::create($tahun, $bulan, 1);

        return Period::create([
            'bulan' => $bulan,
            'tahun' => $tahun,
            'nominal_dasar' => (int) Setting::ambil('nominal_iuran', 5000),
            'tanggal_buka' => $awalBulan->copy()->setDay((int) Setting::ambil('tanggal_buka', 1)),
            'tanggal_tutup' => $awalBulan->copy()->setDay((int) Setting::ambil('tanggal_tutup', 5)),
            'status' => 'draft',
        ]);
    }

    /**
     * C-4 dan C-5: hanya `warga` + `aktif`, dan yang tanggal_naik_warga-nya
     * sudah lewat sebelum bulan berjalan.
     *
     * C-5 memakai tanggal_naik_warga, bukan tanggal_gabung. Warga yang naik
     * tanggal 1 bulan berjalan TIDAK kena tagihan bulan itu — mulai bulan
     * berikutnya. Yang tanggal_naik_warga-nya null belum pernah naik, jadi
     * belum punya titik mulai penagihan.
     *
     * BR-30: kalau pengurus memutuskan `anggota` ikut membayar, titik mulai
     * mereka adalah bulan sesudah bergabung. Naik jadi Warga tidak memberi
     * bulan bebas, karena sebelumnya pun ia sudah wajib iuran.
     *
     * @return Collection<int, int>
     */
    private function kumpulkanWargaLayak(Period $periode): Collection
    {
        $awalBulan = Carbon::create($periode->tahun, $periode->bulan, 1)->startOfDay();
        $wajib = $periode->tingkat_wajib ?? ['warga'];

        if (in_array('anggota', $wajib, true)) {
            return Member::query()
                ->whereIn('tingkat_keanggotaan', $wajib)
                ->where('status', 'aktif')
                ->where('tanggal_gabung', '<', $awalBulan)
                ->pluck('user_id');
        }

        return Member::query()
            ->where('tingkat_keanggotaan', 'warga')
            ->where('status', 'aktif')
            ->whereNotNull('tanggal_naik_warga')
            ->where('tanggal_naik_warga', '<', $awalBulan)
            ->pluck('user_id');
    }

    /**
     * Apakah QueryException ini pelanggaran unique index, bukan galat lain.
     */
    private function adalahPelanggaranUnik(QueryException $e): bool
    {
        // MySQL 1062 = Duplicate entry for key. SQLSTATE 23000 mencakupnya juga.
        return ($e->errorInfo[1] ?? null) === 1062
            || str_contains($e->getMessage(), 'Duplicate entry')
            || str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }
}
