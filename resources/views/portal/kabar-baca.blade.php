<x-layout.portal :judul="$post->judul" aktif="kabar">
    <x-kepala-portal
        :judul="$post->judul"
        :pengantar="$post->published_at->translatedFormat('j F Y').($post->visibilitas === 'anggota' ? ', khusus anggota' : '')"
        :kembali="route('kabar-anggota')"
    />

    <x-lembar class="grid items-start gap-6 lg:grid-cols-[minmax(0,7fr)_minmax(0,4fr)]">
        <article class="rounded-kartu bg-surface p-6 md:p-9">
            @if ($post->urlCover())
                <img src="{{ $post->urlCover() }}" alt="" class="mb-7 max-h-[380px] w-full rounded-[20px] object-cover">
            @endif

            {{-- Dibersihkan lagi sebelum tampil, sama seperti di halaman umum. --}}
            <div class="tulisan">{!! str($post->konten)->sanitizeHtml() !!}</div>

            {{-- Yang khusus anggota tidak ditawari: tautannya tidak terbuka bagi orang luar. --}}
            @if ($post->visibilitas === 'publik')
                <a href="https://wa.me/?text={{ rawurlencode($post->judul.' '.$post->alamat()) }}" target="_blank" rel="noopener" x-data="bagikan(@js($post->judul), @js($post->alamat()))" @click="bagi($event)" class="tekan mt-8 inline-flex min-h-14 items-center rounded-full bg-malam px-7 font-bold text-surface hover:bg-panel">Bagikan kabar ini</a>
            @endif
        </article>

        @if ($lain->isNotEmpty())
            <section aria-labelledby="judul-lain">
                <h2 id="judul-lain" class="mb-3 font-judul text-[24px] font-bold">Kabar lainnya</h2>
                <ul class="flex flex-col gap-1 rounded-kartu bg-surface-alt p-3">
                    @foreach ($lain as $l)
                        <li><a href="{{ route('kabar-anggota.baca', $l->slug) }}" class="block rounded-kontrol px-4 py-3 hover:bg-surface"><span class="block font-bold">{{ $l->judul }}</span><span class="block text-label text-ink-muted">{{ $l->published_at->translatedFormat('j F Y') }}</span></a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </x-lembar>
</x-layout.portal>
