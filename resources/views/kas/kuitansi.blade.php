@php
    $rupiah = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.');
    $ditanggung = $bayar->metode === 'subsidi';
@endphp

<x-layout.dasar :judul="'Kuitansi '.$tagihan->labelUntuk()" class="bg-canvas print:bg-surface">
    <main class="mx-auto max-w-[640px] px-4 py-8 print:max-w-none print:p-0">
        <div class="mb-5 flex flex-wrap gap-3 print:hidden" x-data>
            <x-tombol :href="auth()->id() === $tagihan->user_id ? route('kas.bayar', $tagihan) : url('/admin/tagihan')" jenis="terang">Kembali</x-tombol>
            <x-tombol type="button" @click="window.print()">Cetak atau simpan PDF</x-tombol>
        </div>

        <article class="overflow-hidden rounded-kartu bg-surface print:rounded-none">
            <header class="flex items-center gap-4 bg-nila p-6 text-surface print:border-b-2 print:border-ink print:bg-surface print:px-0 print:text-ink">
                <img src="{{ asset('gambar/logo-kecil.webp') }}" alt="" width="73" height="64" class="h-16 w-auto">
                <div>
                    <p class="font-judul text-[24px] leading-tight font-bold">Pertalian Silat Harimau Asa</p>
                    <p class="text-awan print:text-ink-muted">Melak Ulu, Kutai Barat</p>
                </div>
            </header>

            <div class="p-6 print:px-0">
                <h1 class="font-judul text-[28px] leading-tight font-bold">Kuitansi</h1>
                <p class="text-ink-muted">Nomor {{ sprintf('KW-%s-%05d', $bayar->created_at->format('Y'), $bayar->id) }}</p>

                <dl class="mt-5">
                    @foreach (array_filter([
                        'Dari' => $tagihan->user->nama,
                        'Nomor induk' => $tagihan->user->member?->nia,
                        'Untuk' => $tagihan->kumpulan_id ? $tagihan->labelUntuk() : 'Iuran kas '.$tagihan->labelUntuk(),
                        'Cara bayar' => App\Models\Payment::LABEL_METODE[$bayar->metode],
                        'Tanggal lunas' => $tagihan->paid_at?->translatedFormat('j F Y, H.i'),
                        'Dipastikan oleh' => $bayar->metode === 'qris' ? 'Midtrans, otomatis' : $bayar->pemeriksa?->nama,
                    ]) as $nama => $isi)
                        <div class="flex justify-between gap-4 border-b border-line py-3"><dt class="text-ink-muted">{{ $nama }}</dt><dd class="min-w-0 text-right font-bold wrap-break-word">{{ $isi }}</dd></div>
                    @endforeach
                    @foreach ($tagihan->items->where('dihapuskan', false) as $item)
                        <div class="flex justify-between gap-4 border-b border-line py-3"><dt>{{ $item->deskripsi }}</dt><dd class="font-semibold">{{ $rupiah($item->nominal) }}</dd></div>
                    @endforeach
                </dl>

                <p class="mt-5 flex items-end justify-between gap-4 rounded-kontrol bg-state-paid-latar px-5 py-4 text-state-paid print:border-2 print:border-state-paid">
                    <span data-cap class="font-bold">{{ $ditanggung ? 'Ditanggung perguruan' : 'Lunas' }}</span>
                    <span class="font-judul text-[32px] leading-none font-bold">{{ $rupiah($tagihan->nominal_tagihan) }}</span>
                </p>
                <p class="mt-4 text-label text-ink-muted">Dibuat oleh sistem dan sah tanpa tanda tangan. Datanya bisa dicocokkan ke Sekben Umum dengan nomor di atas.</p>
            </div>
        </article>
    </main>
</x-layout.dasar>
