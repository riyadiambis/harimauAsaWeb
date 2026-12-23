<x-layout.publik judul="Kabar perguruan" pengantar="Tulisan tentang perguruan dan pengumuman untuk anggota.">
    @if ($pengumuman->isNotEmpty())
        <section id="pengumuman" aria-labelledby="judul-pengumuman" class="mb-12">
            <h2 id="judul-pengumuman" class="mb-4 font-judul text-judul-bagian">Pengumuman</h2>
            <ul class="grid gap-3 md:grid-cols-2">
                @foreach ($pengumuman as $post)
                    <li>
                        <a href="{{ $post->alamat() }}" class="block h-full rounded-kartu p-5 {{ $post->penting ? 'bg-persik text-malam' : 'bg-surface' }}">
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
            <div class="grid gap-x-6 gap-y-9 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($artikel as $post)
                    <x-kartu-kabar :post="$post" />
                @endforeach
            </div>
            <x-halaman :daftar="$artikel" />
        </section>
    @elseif ($pengumuman->isEmpty())
        <p class="rounded-kartu bg-surface p-6">Belum ada kabar. Kembali lagi nanti.</p>
    @endif
</x-layout.publik>
