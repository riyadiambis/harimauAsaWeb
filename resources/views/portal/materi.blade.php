<x-layout.portal judul="Materi jurus" aktif="materi">
    <x-kepala-portal judul="Materi jurus" pengantar="Khusus Warga, untuk mengulang latihan. Jangan dibagikan ke luar perguruan." />

    <x-lembar class="flex flex-col gap-8">
        @if (App\Support\Pedoman::ada())
            <a href="{{ route('pedoman') }}" class="tekan flex min-h-20 items-center gap-4 rounded-[40px_16px_40px_16px] bg-persik px-6 py-5 text-malam">
                <span class="min-w-0 flex-1"><span class="block font-judul text-[24px] leading-tight font-bold">Pedoman latihan</span><span class="mt-1 block">Yang harus dikuasai di tiap kenaikan sabuk.</span></span>
                <x-ikon nama="lanjut" />
            </a>
        @endif
        @forelse ($kategori as $k)
            <section aria-labelledby="kategori-{{ $k->id }}">
                <h2 id="kategori-{{ $k->id }}" class="mb-3 font-judul text-[28px] font-bold">{{ $k->nama }}</h2>
                <ul class="grid gap-3 md:grid-cols-2">
                    @foreach ($k->materi as $m)
                        <li>
                            <a href="{{ route('materi.baca', $m->slug) }}" class="tekan flex h-full min-h-20 items-center gap-4 rounded-kartu bg-surface p-4 pr-5">
                                <span class="grid size-14 flex-none place-items-center rounded-[20px_8px_20px_8px] bg-nila text-lampu"><x-ikon nama="materi" class="size-7" /></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold">{{ $m->judul }}</span>
                                    @if ($m->deskripsi)
                                        <span class="line-clamp-2 text-label text-ink-muted">{{ $m->deskripsi }}</span>
                                    @endif
                                </span>
                                <x-ikon nama="lanjut" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <section class="rounded-kartu bg-surface p-6">
                <h2 class="font-judul text-[24px] font-bold">Belum ada materi</h2>
                <p class="mt-2 text-ink-muted">Videonya muncul di sini setelah diterbitkan Guru Besar atau pengurus.</p>
            </section>
        @endforelse
    </x-lembar>
</x-layout.portal>
