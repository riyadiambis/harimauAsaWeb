<x-layout.portal :judul="$materi->judul" aktif="materi">
    <x-kepala-portal :judul="$materi->judul" :pengantar="$materi->kategori->nama" :kembali="route('materi')" />

    <x-lembar class="flex flex-col gap-6">
        {{-- referrerpolicy: YouTube menolak memutar kalau tidak tahu halaman asalnya. --}}
        <iframe
            src="https://www.youtube-nocookie.com/embed/{{ $materi->youtube_id }}?rel=0"
            title="Video {{ $materi->judul }}"
            loading="lazy"
            allow="encrypted-media; picture-in-picture; fullscreen"
            allowfullscreen
            referrerpolicy="strict-origin-when-cross-origin"
            class="aspect-video w-full rounded-kartu bg-dalam"
        ></iframe>

        <div class="grid items-start gap-6 md:grid-cols-[3fr_2fr]">
            <section class="rounded-kartu bg-surface p-6">
                <h2 class="font-judul text-[24px] font-bold">Yang dipelajari</h2>
                <p class="mt-2 whitespace-pre-line">{{ $materi->deskripsi ?: 'Belum ada penjelasan tertulis. Tanyakan ke pelatihmu kalau ada gerakan yang belum jelas.' }}</p>
                <p class="mt-4 font-semibold">Khusus Warga. Jangan bagikan video ini di luar perguruan.</p>
            </section>

            @if ($berikutnya->isNotEmpty())
                <section aria-labelledby="judul-berikutnya" class="rounded-kartu bg-surface-alt p-6">
                    <h2 id="judul-berikutnya" class="font-judul text-[24px] font-bold">Berikutnya</h2>
                    <ul class="mt-1">
                        @foreach ($berikutnya as $m)
                            <li><a href="{{ route('materi.baca', $m->slug) }}" class="flex min-h-14 items-center justify-between gap-3 font-bold">{{ $m->judul }}<x-ikon nama="lanjut" /></a></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </x-lembar>
</x-layout.portal>
