<x-layout.publik :judul="$post->judul" :deskripsi="$post->ringkasan" :gambar="$post->urlCover() ? url($post->urlCover()) : null" :pengantar="$post->published_at->translatedFormat('j F Y')">
    <div class="mx-auto max-w-[760px]">
        @if ($post->urlCover())
            <img src="{{ $post->urlCover() }}" alt="" class="mb-8 max-h-[460px] w-full rounded-kartu object-cover">
        @endif

        {{-- Isinya dari penyunting teks, dibersihkan lagi sebelum tampil: halaman
             ini publik, dan satu akun Editor yang bocor tidak boleh cukup untuk
             menyelipkan skrip ke semua pengunjung. --}}
        <div class="tulisan">{!! str($post->konten)->sanitizeHtml() !!}</div>

        <x-tautan :href="route('kabar')" class="mt-10 inline-flex min-h-12 items-center">Kembali ke kabar</x-tautan>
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
