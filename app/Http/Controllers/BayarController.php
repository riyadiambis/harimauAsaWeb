<?php

namespace App\Http\Controllers;

use App\Exceptions\KasException;
use App\Http\Requests\KirimBuktiRequest;
use App\Models\Invoice;
use App\Models\Setting;
use App\Support\Kas\Pembayaran;
use App\Support\Midtrans;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Fitur 05: dari kode bayar sampai bukti terkirim.
 *
 * Membuka halamannya tidak mengubah apa pun. Kode baru lahir hanya lewat POST,
 * supaya nominal tidak terkunci gara-gara halaman dimuat ulang atau tautannya
 * dibuka oleh pratinjau aplikasi pesan.
 */
class BayarController extends Controller
{
    public function show(Invoice $invoice, Midtrans $midtrans): View
    {
        Gate::authorize('bayar', $invoice);

        $invoice->load(['period', 'kumpulan', 'items']);
        $terakhir = $invoice->payments()->latest('id')->first();

        $adaQris = $midtrans->tersediaUntuk(auth()->user());
        $qris = $adaQris ? $invoice->qris()->berlaku()->latest('id')->first() : null;

        $keadaan = match (true) {
            $invoice->status === 'dibatalkan' => abort(404),
            $invoice->status === 'lunas' => 'lunas',
            $invoice->status === 'menunggu_verifikasi' => 'terkirim',
            $qris !== null => 'qris',
            $invoice->kodeAktif() => 'transfer',
            in_array($terakhir?->status, ['ditolak', 'dibatalkan'], true) => 'ditolak',
            default => 'mulai',
        };

        return view('kas.bayar', [
            'tagihan' => $invoice,
            'bayar' => $terakhir,
            'keadaan' => $keadaan,
            'adaQris' => $adaQris,
            'qris' => $qris,
            'kembali' => $invoice->kumpulan_id !== null
                ? route('kumpulan')
                : route('kas', ['tagihan' => $invoice->id, 'tahun' => $invoice->period?->tahun]),
            'kantongSiap' => Setting::kantongSiap(),
            'tautanPengurus' => Setting::tautanPengurus(
                'Halo, saya '.auth()->user()->nama.' mau bertanya soal pembayaran '.$invoice->labelUntuk().'.'
            ),
        ]);
    }

    /** Tanda terima untuk disimpan atau dicetak. Hanya untuk yang sudah lunas. */
    public function kuitansi(Invoice $invoice): View
    {
        Gate::authorize('kuitansi', $invoice);

        $bayar = $invoice->payments()->where('status', 'disetujui')->with('pemeriksa')->oldest('id')->first();
        abort_if($invoice->status !== 'lunas' || $bayar === null, 404);

        return view('kas.kuitansi', ['tagihan' => $invoice->load(['user.member', 'period', 'kumpulan', 'items']), 'bayar' => $bayar]);
    }

    public function kode(Invoice $invoice, Pembayaran $pembayaran): RedirectResponse
    {
        Gate::authorize('bayar', $invoice);

        if (! Setting::kantongSiap()) {
            return $this->kembali($invoice)->with('galat', 'Tujuan transfernya belum diisi pengurus. Tunggu kabar dari pengurus dulu.');
        }

        try {
            $pembayaran->ambilKode($invoice);
        } catch (KasException $e) {
            return $this->kembali($invoice)->with('galat', $e->getMessage());
        }

        return $this->kembali($invoice);
    }

    public function bukti(KirimBuktiRequest $request, Invoice $invoice, Pembayaran $pembayaran): RedirectResponse
    {
        $berkas = $request->file('bukti');
        $hash = hash_file('sha256', $berkas->getRealPath());
        $path = $berkas->store('bukti-bayar', 'local');

        try {
            $pembayaran->ajukanTransfer($invoice, $path, $hash, $request->user());
        } catch (KasException $e) {
            // Gambarnya tidak jadi milik siapa-siapa, jangan ditinggal di disk.
            Storage::disk('local')->delete($path);

            return $this->kembali($invoice)->with('galat', $e->getMessage());
        }

        return $this->kembali($invoice);
    }

    private function kembali(Invoice $invoice): RedirectResponse
    {
        return redirect()->route('kas.bayar', $invoice);
    }
}
