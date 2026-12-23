<x-layout.publik :judul="$post->judul" :deskripsi="$post->ringkasan" :gambar="$post->urlCover() ? url($post->urlCover()) : null" :pengantar="$post->published_at->translatedFormat('j F Y')">
    <div class="mx-auto max-w-[760px]">
        @if ($post->urlCover())
            <img src="{{ $post->urlCover() }}" alt="" class="mb-8 max-h-[460px] w-full rounded-kartu object-cover">
        @endif

        {{-- Isinya dari penyunting teks, dibersihkan lagi sebelum tampil: halaman
             ini publik, dan satu akun Editor yang bocor tidak boleh cukup untuk
             menyelipkan skrip ke semua pengunjung. --}}
        <div class="tulisan">{!! str($post->konten)->sanitizeHtml() !!}</div>

        <div class="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3">
            {{-- Pengumuman untuk anggota tidak ditawari: tautannya tidak terbuka bagi orang luar. --}}
            @if ($post->visibilitas === 'publik')
                <a href="https://wa.me/?text={{ rawurlencode($post->judul.' '.url()->current()) }}" target="_blank" rel="noopener" x-data="bagikan(@js($post->judul), @js(url()->current()))" @click="bagi($event)" class="tekan inline-flex min-h-14 items-center rounded-full bg-malam px-7 font-bold text-surface hover:bg-panel">Bagikan kabar ini</a>
            @endif
            <x-tautan :href="route('kabar')" class="inline-flex min-h-12 items-center">Kembali ke kabar</x-tautan>
        </div>
    </div>

    @if ($lain->isNotEmpty())
        <section aria-labelledby="judul-lain" class="mt-10 border-t border-line pt-10">
            <h2 id="judul-lain" class="mb-5 font-judul text-[28px] font-bold">Baca juga</h2>
            <div class="grid gap-7 md:grid-cols-3">
                @foreach ($lain as $l)
                    <x-kartu-kabar :post="$l" />
                @endforeach
            </div>
        </section>
    @endif
</x-layout.publik>
