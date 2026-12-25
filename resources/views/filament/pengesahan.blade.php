<x-filament-panels::page>
    <div class="flex flex-col gap-8">
        <p class="max-w-[46rem] text-isi">Paraf Guru Besar tidak dicetak di kartu. Ia muncul saat QR di Kartu Tanda Warga dipindai. Kartunya baru bisa diunduh sesudah disahkan.</p>

        <section aria-labelledby="judul-menunggu">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 id="judul-menunggu" class="font-judul text-[28px] leading-tight font-bold">Menunggu disahkan</h2>
                @if ($boleh && $menunggu->count() > 1){{ $this->sahkanSemuaAction }}@endif
            </div>
            @if ($menunggu->isEmpty())
                <p class="rounded-kartu bg-surface p-6 text-isi">Tidak ada yang menunggu.</p>
            @else
                @unless ($boleh)<p class="mb-4 rounded-kontrol bg-state-wait-latar px-5 py-4 font-semibold text-state-wait">Hanya Guru Besar yang bisa mengesahkan, lewat akunnya sendiri.</p>@endunless
                <ul class="grid gap-3 lg:grid-cols-2">
                    @foreach ($menunggu as $m)
                        <li wire:key="menunggu-{{ $m->id }}" class="flex items-center justify-between gap-4 rounded-kartu bg-surface p-5">
                            <span class="min-w-0"><span class="block text-[19px] leading-snug font-bold">{{ $m->user->nama }}</span><span class="block text-label text-ink-muted">NIW {{ $m->no_warga }}, {{ $m->kedudukan() }}</span><span class="block text-label text-ink-muted">{{ $m->tanggal_naik_warga->translatedFormat('j F Y') }}</span></span>
                            @if ($boleh)<span class="flex-none">{{ ($this->sahkanAction)(['id' => $m->id]) }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($kurang->isNotEmpty())
            <section aria-labelledby="judul-kurang">
                <h2 id="judul-kurang" class="mb-4 font-judul text-[28px] leading-tight font-bold">Datanya belum lengkap</h2>
                <ul class="rounded-kartu bg-surface px-6 py-2">
                    @foreach ($kurang as $m)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 border-line py-4 not-last:border-b">
                            <span class="font-bold">{{ $m->user->nama }}</span>
                            <span class="text-label text-state-late">Belum ada {{ collect(['nomor warga' => $m->no_warga, 'tanggal pengesahan' => $m->tanggal_naik_warga, 'nomor induk' => $m->nia])->filter(fn ($isi): bool => $isi === null)->keys()->join(', ', ' dan ') ?: 'sabuk Warga' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($sah->isNotEmpty())
            <section aria-labelledby="judul-sah">
                <h2 id="judul-sah" class="mb-4 font-judul text-[28px] leading-tight font-bold">Sudah disahkan</h2>
                <ul class="rounded-kartu bg-surface px-6 py-2">
                    @foreach ($sah as $m)
                        <li class="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 border-line py-4 not-last:border-b">
                            <span class="min-w-0"><span class="font-bold">{{ $m->user->nama }}</span><span class="block text-label text-ink-muted">NIW {{ $m->no_warga }}, kode paraf {{ App\Support\Pengesahan::kode($m) }}</span></span>
                            <span class="text-label">{{ $m->disahkan_oleh }}, {{ $m->disahkan_pada->translatedFormat('j F Y') }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-filament-panels::page>
