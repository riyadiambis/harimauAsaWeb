<x-layout.publik judul="Kabar perguruan" pengantar="Tulisan tentang perguruan dan pengumuman untuk anggota.">
    @if ($pengumuman->isNotEmpty())
        <section id="pengumuman" aria-labelledby="judul-pengumuman" class="mb-12">
            <h2 id="judul-pengumuman" class="mb-4 font-judul text-judul-bagian">Pengumuman</h2>
            <ul class="grid gap-3 md:grid-cols-2">
                @foreach ($pengumuman as $post)
                    <li>
                        <a href="{{ $post->alamat() }}" class="block h-full rounded-kartu p-5 {{ $post->penting ? 'bg-persik text-malam' : 'bg-surface-alt' }}">
                            @if ($post->penting)
                                <span class="text-label font-bold">Penting</span>
                            @endif
                            <span class="block text-judul-kartu">{{ $post->judul }}</span>
                            @if ($post->ringkasan)
                                <span class="block">{{ $post->ringkasan }}</span>
                            @endif
                            <span class="mt-1 block text-label">{{ $post->published_at->translatedFormat('j F Y') }}@if ($post->visibilitas === 'anggota'), khusus anggota @endif</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($artikel->isNotEmpty())
        <section aria-labelledby="judul-artikel">
            <h2 id="judul-artikel" class="mb-5 font-judul text-judul-bagian">Artikel</h2>
            {{-- Yang terbaru jadi pembuka. --}}
            @if ($artikel->onFirstPage())
                <a href="{{ $artikel->first()->alamat() }}" class="tekan mb-9 grid overflow-hidden rounded-[56px_24px_56px_24px] bg-nila text-surface md:grid-cols-2">
                    @if ($artikel->first()->urlCover())
                        <img src="{{ $artikel->first()->urlCover() }}" alt="" class="h-60 w-full object-cover md:h-full md:max-h-[420px]">
                    @endif
                    <span class="flex flex-col justify-center gap-3 p-7 md:p-12">
                        <span class="font-judul text-[clamp(28px,3.4vw,42px)] leading-[1.14] font-bold text-balance">{{ $artikel->first()->judul }}</span>
                        <span class="text-awan">{{ $artikel->first()->ringkasan }}</span>
                        <span class="text-label text-lampu">{{ $artikel->first()->published_at->translatedFormat('j F Y') }}</span>
                    </span>
                </a>
            @endif
            <div class="grid gap-x-6 gap-y-9 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($artikel->onFirstPage() ? $artikel->skip(1) : $artikel as $post)
                    <x-kartu-kabar :post="$post" />
                @endforeach
            </div>
            <x-halaman :daftar="$artikel" />
        </section>
    @elseif ($pengumuman->isEmpty())
        <p class="rounded-kartu bg-surface p-6">Belum ada kabar. Kembali lagi nanti.</p>
    @endif
</x-layout.publik>
