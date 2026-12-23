<x-layout.publik judul="Galeri" pengantar="Pilih foto untuk memperbesar.">
    @if ($foto->isEmpty())
        <p class="rounded-kartu bg-surface p-6">Belum ada foto kegiatan. Kembali lagi nanti.</p>
    @else
        <ul class="grid grid-cols-2 gap-2 md:grid-cols-3 md:gap-4">
            @foreach ($foto as $f)
                <li><a href="{{ $f->url() }}" class="block"><img src="{{ $f->urlKecil() }}" alt="{{ $f->keterangan }}" loading="lazy" class="aspect-[4/3] w-full rounded-kartu object-cover"><span class="mt-1.5 block text-label text-ink-muted">{{ $f->keterangan }}</span></a></li>
            @endforeach
        </ul>
        <x-halaman :daftar="$foto" />
    @endif
</x-layout.publik>
