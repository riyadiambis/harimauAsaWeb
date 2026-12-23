<?php

namespace App\Support\Kas;

use App\Exceptions\KasException;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Qris;
use App\Models\Setting;
use App\Models\User;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu perubahan status pembayaran, dari kode bayar sampai
 * keputusan Sekben. Panel dan halaman anggota sama-sama lewat sini.
 *
 * Tiap langkah mengunci baris tagihannya lebih dulu, jadi dua pengurus yang
 * menekan tombol bersamaan tidak bisa memutuskan hal yang sama dua kali.
 */
class Pembayaran
{
    /**
     * BR-5 sampai BR-7: membekukan nominal dengan dua angka kode.
     *
     * Keunikannya dijaga unique index `invoices.nominal_bayar`. Percobaan yang
     * bentrok diulang dengan angka lain, bukan diperiksa lebih dulu, karena
     * pemeriksaan bisa didahului orang lain.
     */
    public function ambilKode(Invoice $invoice): Invoice
    {
        Invoice::query()
            ->where('status', 'pending')
            ->whereNotNull('nominal_bayar')
            ->where('kode_expired_at', '<=', now())
            ->get()
            ->each(fn (Invoice $lama) => $lama->lepasKode());

        $angka = range(1, 99);
        shuffle($angka);

        foreach ($angka as $kode) {
            try {
                return $this->kunci($invoice, function (Invoice $tagihan) use ($kode): Invoice {
                    $this->pastikanBisaDibayar($tagihan);

                    if (! $tagihan->kodeAktif()) {
                        $tagihan->forceFill([
                            'kode_unik' => str_pad((string) $kode, 2, '0', STR_PAD_LEFT),
                            'nominal_bayar' => $tagihan->nominal_tagihan + $kode,
                            'kode_expired_at' => now()->addHours((int) Setting::nilai('kode_berlaku_jam')),
                        ])->save();
                    }

                    return $tagihan;
                });
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw KasException::kodeHabis();
    }

    /**
     * Bukti transfer masuk antrean. Boleh tanpa kode yang masih berlaku: uang
     * yang telanjur ditransfer tetap harus bisa dilaporkan (BR-26).
     */
    public function ajukanTransfer(Invoice $invoice, string $buktiPath, string $buktiHash, ?User $pengaju): Payment
    {
        return $this->kunci($invoice, function (Invoice $tagihan) use ($buktiPath, $buktiHash, $pengaju): Payment {
            $this->pastikanBisaDibayar($tagihan);

            $bayar = $tagihan->payments()->create([
                'metode' => 'transfer',
                // Bukti ulang sesudah ditolak: uangnya sudah telanjur ditransfer
                // dengan kode yang lama, jadi acuannya nominal yang lama juga.
                'nominal_diharapkan' => $tagihan->nominal_bayar
                    ?? $tagihan->payments()->whereIn('status', ['ditolak', 'dibatalkan'])->latest('id')->value('nominal_diharapkan')
                    ?? $tagihan->nominal_tagihan,
                'bukti_path' => $buktiPath,
                'bukti_hash' => $buktiHash,
                'status' => 'menunggu',
                'diajukan_oleh' => $pengaju?->getKey(),
            ]);

            $tagihan->update(['status' => 'menunggu_verifikasi']);

            return $bayar;
        });
    }

    /**
     * Uang tunai yang diterima langsung, atau tagihan yang ditanggung perguruan.
     * Langsung lunas karena Sekben sendiri yang menyaksikannya.
     *
     * BR-29: subsidi selalu Rp0, supaya tidak ada uang yang tercatat masuk
     * padahal tidak pernah ada.
     */
    public function catatLangsung(Invoice $invoice, string $metode, string $catatan, User $pencatat): Payment
    {
        if (trim($catatan) === '') {
            throw KasException::alasanKosong();
        }

        return $this->kunci($invoice, function (Invoice $tagihan) use ($metode, $catatan, $pencatat): Payment {
            $this->pastikanBisaDibayar($tagihan);

            $bayar = $tagihan->payments()->make([
                'metode' => $metode,
                'nominal_diharapkan' => $tagihan->nominal_tagihan,
                'nominal_diterima' => $metode === 'subsidi' ? 0 : $tagihan->nominal_tagihan,
                'status' => 'disetujui',
                'diajukan_oleh' => $pencatat->getKey(),
                'diperiksa_oleh' => $pencatat->getKey(),
                'diperiksa_at' => now(),
                'catatan' => trim($catatan),
            ]);
            $bayar->denganAlasan(trim($catatan))->save();

            $this->lunaskan($tagihan);

            return $bayar;
        });
    }

    /**
     * BR-33: uang QRIS yang sudah dipastikan masuk oleh Midtrans. Dipanggil dari
     * PembayaranQris di dalam transaksi yang sudah mengunci tagihannya.
     *
     * Uangnya selalu dicatat. Kalau tagihannya ternyata sudah lunas atau gugur,
     * catatannya masuk antrean Sekben supaya kelebihannya dikembalikan.
     */
    public function terimaQris(Invoice $tagihan, Qris $qris): Payment
    {
        $dibutuhkan = in_array($tagihan->status, ['pending', 'menunggu_verifikasi'], true) && ! $tagihan->trashed();

        $bayar = $tagihan->payments()->create([
            'metode' => 'qris',
            'nominal_diharapkan' => $qris->nominal,
            'nominal_diterima' => $dibutuhkan ? $qris->nominal : null,
            'status' => $dibutuhkan ? 'disetujui' : 'menunggu',
            'diajukan_oleh' => $tagihan->user_id,
            'diperiksa_at' => $dibutuhkan ? now() : null,
            'catatan' => $dibutuhkan
                ? null
                : 'Uang QRIS ini masuk padahal tagihannya sudah '.mb_strtolower($tagihan->labelStatus()).'. Setujui kalau uangnya dibiarkan masuk kas. Tolak kalau sudah dikembalikan lewat Midtrans.',
        ]);

        if ($dibutuhkan) {
            $this->lunaskan($tagihan);
        }

        return $bayar;
    }

    /**
     * `nominalDiterima` diketik dari mutasi kantong, termasuk angka kodenya
     * (BR-28). Uang yang kurang ditolak di sini, bukan dibulatkan diam-diam.
     */
    public function setujui(Payment $payment, int $nominalDiterima, User $pemeriksa): void
    {
        $this->kunci($payment->invoice, function (Invoice $tagihan) use ($payment, $nominalDiterima, $pemeriksa): void {
            $bayar = $this->muatYangMenunggu($payment);

            if ($bayar->metode === 'qris') {
                // Jumlahnya sudah pasti dari Midtrans, bukan dari ketikan.
                $nominalDiterima = $bayar->nominal_diharapkan;
            } elseif ($nominalDiterima < $tagihan->nominal_tagihan) {
                throw KasException::uangKurang($nominalDiterima, $tagihan->nominal_tagihan);
            }

            $bayar->update([
                'status' => 'disetujui',
                'nominal_diterima' => $nominalDiterima,
                'diperiksa_oleh' => $pemeriksa->getKey(),
                'diperiksa_at' => now(),
            ]);

            $this->lunaskan($tagihan);
        });

        $payment->refresh();
    }

    public function tolak(Payment $payment, string $alasan, User $pemeriksa): void
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw KasException::alasanKosong();
        }

        $this->kunci($payment->invoice, function (Invoice $tagihan) use ($payment, $alasan, $pemeriksa): void {
            $this->muatYangMenunggu($payment)
                ->fill([
                    'status' => 'ditolak',
                    'catatan' => $alasan,
                    'diperiksa_oleh' => $pemeriksa->getKey(),
                    'diperiksa_at' => now(),
                ])
                ->denganAlasan($alasan)
                ->save();

            $this->bukaLagi($tagihan);
            $tagihan->lepasKode();
        });

        $payment->refresh();
    }

    /**
     * Persetujuan yang keliru, misalnya uangnya ternyata tidak masuk. Tagihannya
     * kembali belum dibayar dan uangnya keluar dari hitungan saldo. Barisnya
     * tetap ada (BR-8), dengan alasan yang dibaca anggota juga.
     */
    public function batalkan(Payment $payment, string $alasan, User $pembatal): void
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw KasException::alasanKosong();
        }

        $this->kunci($payment->invoice, function (Invoice $tagihan) use ($payment, $alasan, $pembatal): void {
            $bayar = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($bayar->status !== 'disetujui') {
                throw KasException::belumDisetujui();
            }

            $bayar->fill([
                'status' => 'dibatalkan',
                'catatan' => $alasan,
                'diperiksa_oleh' => $pembatal->getKey(),
                'diperiksa_at' => now(),
            ])->denganAlasan($alasan)->save();

            $this->bukaLagi($tagihan);
        });

        $payment->refresh();
    }

    /**
     * Tagihannya kembali menunggu dibayar, kecuali ada pembayaran lain yang
     * sudah sah atau masih diperiksa, atau tagihannya memang sudah gugur.
     */
    private function bukaLagi(Invoice $tagihan): void
    {
        if ($tagihan->status === 'dibatalkan' || $tagihan->payments()->where('status', 'disetujui')->exists()) {
            return;
        }

        $tagihan->update([
            'status' => $tagihan->payments()->where('status', 'menunggu')->exists() ? 'menunggu_verifikasi' : 'pending',
            'paid_at' => null,
        ]);
    }

    private function lunaskan(Invoice $tagihan): void
    {
        // Uang tambahan di tagihan yang sudah lunas atau gugur tidak mengubahnya.
        if (in_array($tagihan->status, ['lunas', 'dibatalkan'], true)) {
            return;
        }

        $tagihan->update(['status' => 'lunas', 'paid_at' => now()]);
        $tagihan->lepasKode();
    }

    public function pastikanBisaDibayar(Invoice $tagihan): void
    {
        if ($tagihan->status === 'menunggu_verifikasi') {
            throw KasException::masihDiperiksa();
        }

        if ($tagihan->status !== 'pending') {
            throw KasException::tagihanSudahDiputus($tagihan->labelStatus());
        }
    }

    private function muatYangMenunggu(Payment $payment): Payment
    {
        $bayar = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

        if ($bayar->status !== 'menunggu') {
            throw KasException::pembayaranSudahDiputus($bayar->status);
        }

        return $bayar;
    }

    /**
     * @template T
     *
     * @param  Closure(Invoice): T  $kerja
     * @return T
     */
    private function kunci(Invoice $invoice, Closure $kerja): mixed
    {
        return DB::transaction(fn (): mixed => $kerja(
            Invoice::query()->lockForUpdate()->findOrFail($invoice->getKey())
        ));
    }
}
