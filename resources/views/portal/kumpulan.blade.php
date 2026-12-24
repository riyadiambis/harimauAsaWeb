@php($rupiah = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.'))

<x-layout.portal judul="Kumpulan" aktif="kumpulan">
    <x-kepala-portal judul="Kumpulan" pengantar="Dana kegiatan di luar kas bulanan. Tidak ada denda di sini." />

    <x-lembar class="flex flex-col gap-5">
        @foreach ($belum as $t)
            <section class="rounded-kartu bg-persik p-6 text-malam md:flex md:items-center md:justify-between md:gap-8">
                <div>
                    <h2 class="font-judul text-[26px] leading-tight font-bold">{{ $t->kumpulan->nama }}</h2>
                    @if ($t->kumpulan->deskripsi)
                        <p class="mt-2 max-w-[40em]">{{ $t->kumpulan->deskripsi }}</p>
                    @endif
                    @if ($t->kumpulan->tanggal_tutup)
                        <p class="mt-2 font-semibold">Paling lambat {{ $t->kumpulan->tanggal_tutup->translatedFormat('j F Y') }}</p>
                    @endif
                </div>
                <x-tombol :href="route('kas.bayar', $t)" class="mt-5 w-full flex-none md:mt-0 md:w-auto">Bayar {{ $rupiah($t->nominal_tagihan) }}</x-tombol>
            </section>
        @endforeach

        @if ($belum->isEmpty())
            <section class="rounded-kartu bg-surface p-6">
                <h2 class="font-judul text-[24px] font-bold">Tidak ada yang perlu dibayar</h2>
                <p class="mt-2 text-ink-muted">Kalau pengurus mengumpulkan dana untuk ujian atau kegiatan lain, tagihannya muncul di sini.</p>
            </section>
        @endif

        @if ($lainnya->isNotEmpty())
            <section aria-labelledby="judul-riwayat" class="rounded-kartu bg-surface p-6">
                <h2 id="judul-riwayat" class="font-judul text-[24px] font-bold">Riwayat</h2>
                <ul class="mt-2">
                    @foreach ($lainnya as $t)
                        <li class="border-line not-last:border-b">
                            <a href="{{ route('kas.bayar', $t) }}" class="flex min-h-[72px] items-center gap-3 py-3">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold">{{ $t->kumpulan->nama }}</span>
                                    <span class="block text-label text-ink-muted">{{ App\Support\Kas\RumahKas::keterangan($t) }}</span>
                                </span>
                                <x-lencana-kas :status="$t->status" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
        @if (auth()->user()->bolehLihatLaporan())
            <a href="{{ route('laporan') }}" class="tekan flex min-h-14 items-center justify-between gap-2 rounded-kontrol bg-surface px-5 font-bold">Laporan kas perguruan<x-ikon nama="lanjut" class="size-5 flex-none" /></a>
        @endif
    </x-lembar>
</x-layout.portal>
