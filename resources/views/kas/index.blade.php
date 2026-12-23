@php
    use App\Support\Kas\RumahKas;

    $rupiah = fn (int $n): string => 'Rp'.number_format($n, 0, ',', '.');
    $untuk = fn ($t): string => $t->period?->label() ?? 'Kumpulan';
@endphp

<x-layout.portal judul="Kas saya" aktif="kas">
    <div class="px-5 pt-9 text-surface md:mb-7 md:flex md:items-end md:justify-between md:gap-4 md:px-0 md:pt-0 md:text-ink">
        <div>
            <h1 class="font-judul text-judul-halaman">Kas saya</h1>
            <p class="mt-1 text-awan md:text-ink-muted">Jendela menyala saat kas bulan itu lunas.</p>
        </div>

        @if ($belum)
            <div class="hidden flex-none md:block"><x-tombol :href="route('kas.bayar', $belum)">Bayar {{ $untuk($belum) }}</x-tombol></div>
        @endif
    </div>

    <section aria-label="Rumah kas" class="mt-4 pb-14 text-surface md:mt-0 md:rounded-[36px] md:bg-nila md:px-[8%] md:py-7">
        @if ($tahunAda->count() > 1)
            <nav aria-label="Pilih tahun" class="mb-4 flex flex-wrap justify-center gap-2 px-5">
                @foreach ($tahunAda as $t)
                    <a href="{{ route('kas', ['tahun' => $t]) }}" @if ($t === $tahun) aria-current="true" @endif class="flex min-h-12 items-center rounded-full px-5 font-bold {{ $t === $tahun ? 'bg-lampu text-malam' : 'bg-panel text-surface hover:bg-panel-aktif' }}">{{ $t }}</a>
                @endforeach
            </nav>
        @endif

        <x-rumah-lamin :jendela="$jendela" :tahun="$tahun" :dipilih="$dipilih" />
    </section>

    <div class="-mt-9 -mb-28 flex flex-col gap-5 riak rounded-t-lembar px-4 pt-5 pb-32 md:mt-5 md:mb-0 md:grid md:grid-cols-[3fr_2fr] md:items-start md:rounded-none md:p-0">
        @if ($tagihan->isEmpty())
            <section class="rounded-kartu bg-surface p-6 md:col-span-2">
                <h2 class="font-judul text-[24px] font-bold">Belum ada tagihan</h2>
                <p class="mt-2 text-ink-muted">
                    {{ $wajibIuran
                        ? 'Tagihanmu terbit sendiri setiap tanggal 1, mulai bulan depan.'
                        : 'Iuran kas untuk yang sudah jadi Warga. Kamu belum perlu membayar apa pun.' }}
                </p>
            </section>
        @else
            {{-- HP: tombol utamanya di paling atas lembar, tidak perlu menggulir. --}}
            @if ($dipilih->status === 'pending')
                <div class="grid md:hidden"><x-tombol :href="route('kas.bayar', $dipilih)" class="min-h-[62px]">Bayar {{ $untuk($dipilih) }}, {{ $rupiah($dipilih->nominal_tagihan) }}</x-tombol></div>
            @endif

            <section aria-labelledby="judul-rincian" class="rounded-kartu bg-surface p-6 md:order-2">
                <h2 id="judul-rincian" class="font-judul text-[24px] font-bold">Rincian {{ $untuk($dipilih) }}</h2>

                <dl class="mt-3">
                    @foreach ($dipilih->items as $item)
                        <div class="flex justify-between gap-4 border-b border-line py-3">
                            <dt>{{ $item->deskripsi }}@if ($item->dihapuskan), dihapuskan @endif</dt>
                            <dd class="flex-none font-semibold {{ $item->dihapuskan ? 'line-through' : '' }}">{{ $rupiah($item->nominal) }}</dd>
                        </div>
                    @endforeach
                    <div class="flex justify-between gap-4 py-3 font-bold">
                        <dt>Total</dt>
                        <dd>{{ $rupiah($dipilih->nominal_tagihan) }}</dd>
                    </div>
                </dl>

                @if ($dipilih->status === 'pending')
                    <div class="mt-2 hidden md:grid"><x-tombol :href="route('kas.bayar', $dipilih)">Bayar {{ $untuk($dipilih) }}</x-tombol></div>
                @elseif ($dipilih->status === 'menunggu_verifikasi')
                    <x-tombol :href="route('kas.bayar', $dipilih)" jenis="gelap" class="mt-2 w-full">Lihat buktinya</x-tombol>
                @else
                    <p class="rounded-kontrol bg-state-paid-latar px-4 py-3 font-semibold text-state-paid">Sudah lunas. Terima kasih.</p>
                    <x-tombol :href="route('kas.kuitansi', $dipilih)" jenis="gelap" class="mt-3 w-full">Lihat kuitansi</x-tombol>
                @endif
            </section>

            <section aria-labelledby="judul-riwayat" class="rounded-kartu bg-surface p-6">
                <h2 id="judul-riwayat" class="font-judul text-[24px] font-bold">Riwayat</h2>

                <ul class="mt-2">
                    @foreach ($tagihan as $t)
                        <li class="border-line not-last:border-b">
                            <a href="{{ route('kas', ['tahun' => $t->period?->tahun ?? $tahun, 'tagihan' => $t->id]) }}" class="flex min-h-[72px] items-center gap-3 py-3">
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold">{{ $untuk($t) }}</span>
                                    <span class="block text-label text-ink-muted">{{ RumahKas::keterangan($t) }}</span>
                                </span>
                                <x-lencana-kas :status="$t->status" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layout.portal>
