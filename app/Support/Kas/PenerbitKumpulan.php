<?php

namespace App\Support\Kas;

use App\Exceptions\KasException;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Kumpulan;
use App\Models\Member;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Menagihkan, menutup, dan membatalkan kumpulan.
 */
class PenerbitKumpulan
{
    /**
     * Aman dijalankan berulang (BR-4). Dijalankan lagi berarti menagih orang
     * yang baru aktif, bukan menggandakan tagihan yang sudah ada.
     *
     * @return int banyaknya tagihan baru
     */
    public function tagihkan(Kumpulan $kumpulan): int
    {
        return DB::transaction(function () use ($kumpulan): int {
            $kunci = Kumpulan::query()->lockForUpdate()->findOrFail($kumpulan->getKey());

            if ($kunci->status === 'ditutup') {
                throw KasException::kumpulan('Kumpulan ini sudah ditutup.');
            }

            $orang = $this->penerima($kunci);

            if ($orang->isEmpty()) {
                throw KasException::kumpulan('Tidak ada orang aktif yang cocok dengan pilihan ini.');
            }

            $baru = $orang->diff($kunci->invoices()->withTrashed()->pluck('user_id'));

            foreach ($baru as $userId) {
                $tagihan = Invoice::create([
                    'user_id' => $userId,
                    'kumpulan_id' => $kunci->id,
                    'tipe' => 'kumpulan',
                    'status' => 'pending',
                ]);

                InvoiceItem::create([
                    'invoice_id' => $tagihan->id,
                    'tipe' => 'iuran',
                    'deskripsi' => $kunci->nama,
                    'nominal' => $kunci->nominal,
                    'urutan_denda' => 0,
                ]);
            }

            $kunci->update(['status' => 'aktif']);
            $kumpulan->refresh();

            return $baru->count();
        });
    }

    /** Tidak ada tagihan baru lagi. Yang belum bayar tetap bisa membayar. */
    public function tutup(Kumpulan $kumpulan): void
    {
        $kumpulan->update(['status' => 'ditutup']);
    }

    /**
     * Acaranya tidak jadi: tagihan yang belum dibayar gugur. Yang sudah lunas
     * dibiarkan, karena uangnya memang ada dan pengembaliannya dicatat di buku kas.
     *
     * @return int banyaknya orang yang sudah telanjur lunas
     */
    public function batalkan(Kumpulan $kumpulan, string $alasan): int
    {
        if (trim($alasan) === '') {
            throw KasException::alasanKosong();
        }

        return DB::transaction(function () use ($kumpulan, $alasan): int {
            $tagihan = $kumpulan->invoices()->lockForUpdate()->get();

            if ($tagihan->contains('status', 'menunggu_verifikasi')) {
                throw KasException::kumpulan('Masih ada bukti transfer yang menunggu diperiksa. Putuskan dulu di menu Verifikasi.');
            }

            foreach ($tagihan->where('status', 'pending') as $satu) {
                $satu->lepasKode();
                $satu->denganAlasan(trim($alasan))->update(['status' => 'dibatalkan']);
            }

            $kumpulan->denganAlasan(trim($alasan))->update(['status' => 'ditutup']);

            return $tagihan->where('status', 'lunas')->count();
        });
    }

    /**
     * Hanya akun berstatus aktif, apa pun pilihannya.
     *
     * @return Collection<int, int>
     */
    public function penerima(Kumpulan $kumpulan): Collection
    {
        return Member::query()
            ->where('status', 'aktif')
            ->whereHas('user')
            ->when(in_array($kumpulan->target, ['warga', 'anggota'], true), fn ($q) => $q->where('tingkat_keanggotaan', $kumpulan->target))
            ->when($kumpulan->target === 'pilih', fn ($q) => $q->whereIn('user_id', $kumpulan->peserta ?? []))
            ->pluck('user_id');
    }
}
