<?php

namespace App\Support\Kas;

use App\Exceptions\KasException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\MutasiKas;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * BR-28: saldo yang seharusnya ada di kantong.
 *
 * Yang dijumlahkan uang yang benar-benar masuk (`nominal_diterima`, termasuk
 * angka kode), bukan nominal tagihannya. Hanya dengan itu angkanya bisa sama
 * persis dengan kantong (BR-18).
 */
class BukuKas
{
    public function saldoSeharusnya(): int
    {
        return $this->transferMasuk() + $this->mutasi('masuk') - $this->mutasi('keluar');
    }

    public function transferMasuk(): int
    {
        return (int) Payment::where('status', 'disetujui')->where('metode', 'transfer')->sum('nominal_diterima');
    }

    /**
     * Uang tunai yang sudah diterima tapi belum disetor ke kantong. Belum
     * dihitung di saldo kantong, tapi tetap harus ada di tangan Sekben.
     */
    public function tunaiDiTangan(): int
    {
        return (int) Payment::where('status', 'disetujui')->where('metode', 'tunai')->sum('nominal_diterima')
            - (int) MutasiKas::where('kategori', 'setoran_tunai')->sum('nominal');
    }

    /**
     * Uang QRIS yang sudah dibayar anggota tapi belum masuk kantong. Pencairan
     * dicatat sebesar uang sebelum dipotong, potongannya di baris sendiri.
     */
    public function qrisBelumCair(): int
    {
        return (int) Payment::where('status', 'disetujui')->where('metode', 'qris')->sum('nominal_diterima')
            - (int) MutasiKas::where('kategori', 'pencairan_qris')->sum('nominal');
    }

    public function pernahQris(): bool
    {
        return Payment::where('metode', 'qris')->exists();
    }

    /** Uang yang cair ke kantong dan potongannya, dicatat berpasangan. */
    public function catatPencairan(int $masuk, int $potongan, string $tanggal, User $pencatat): void
    {
        $kotor = $masuk + $potongan;

        if ($masuk < 1 || $potongan < 0) {
            throw KasException::catatanBukuKas('Uang yang masuk harus lebih dari nol.');
        }

        DB::transaction(function () use ($kotor, $potongan, $tanggal, $pencatat): void {
            // Dikunci supaya dua pencatatan bersamaan tidak melebihi sisanya.
            Payment::where('metode', 'qris')->lockForUpdate()->pluck('id');

            if ($kotor > $this->qrisBelumCair()) {
                throw KasException::catatanBukuKas('Jumlahnya melebihi uang QRIS yang belum cair. Cek lagi angkanya di Midtrans.');
            }

            $isi = ['tanggal' => $tanggal, 'dicatat_oleh' => $pencatat->getKey()];
            MutasiKas::create([...$isi, 'kategori' => 'pencairan_qris', 'nominal' => $kotor, 'keterangan' => 'Pencairan dari Midtrans, sebelum potongan']);

            if ($potongan > 0) {
                MutasiKas::create([...$isi, 'kategori' => 'potongan_qris', 'nominal' => $potongan, 'keterangan' => 'Potongan QRIS oleh Midtrans']);
            }
        });
    }

    /** Tagihan yang belum lunas, termasuk yang buktinya sedang diperiksa. */
    public function belumTertagih(): int
    {
        return (int) Invoice::whereIn('status', ['pending', 'menunggu_verifikasi'])->sum('nominal_tagihan');
    }

    /**
     * Mencocokkan dengan saldo kantong yang sebenarnya dan mencatat hasilnya.
     *
     * @return int selisih: positif berarti uang di kantong lebih banyak
     */
    public function cocokkan(int $saldoKantong): int
    {
        $seharusnya = $this->saldoSeharusnya();
        $selisih = $saldoKantong - $seharusnya;

        AuditLog::catat('cocokkan_saldo', MutasiKas::class, 0, null, [
            'saldo_kantong' => $saldoKantong,
            'saldo_seharusnya' => $seharusnya,
            'selisih' => $selisih,
        ]);

        return $selisih;
    }

    public function pencocokanTerakhir(): ?AuditLog
    {
        return AuditLog::where('aksi', 'cocokkan_saldo')->latest('id')->first();
    }

    private function mutasi(string $jenis): int
    {
        return (int) MutasiKas::where('jenis', $jenis)->sum('nominal');
    }
}
