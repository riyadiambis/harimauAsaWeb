<x-layout.publik judul="Galeri" pengantar="Pilih foto untuk memperbesar.">
    @if ($foto->isEmpty())
        <p class="rounded-kartu bg-surface p-6">Belum ada foto kegiatan. Kembali lagi nanti.</p>
    @else
        <div x-data="galeri(@js($foto->map(fn ($f) => ['url' => $f->url(), 'keterangan' => $f->keterangan])->values()))">
            <ul class="grid grid-cols-2 gap-2 md:grid-cols-3 md:gap-4">
                @foreach ($foto as $f)
                    <li><a href="{{ $f->url() }}" @click.prevent="buka({{ $loop->index }}, $el.querySelector('img'))" class="tekan block"><img src="{{ $f->urlKecil() }}" alt="{{ $f->keterangan }}" loading="lazy" class="aspect-[4/3] w-full rounded-kartu object-cover"><span class="mt-1.5 block text-label text-ink-muted">{{ $f->keterangan }}</span></a></li>
                @endforeach
            </ul>

            <dialog
                x-ref="layar"
                aria-label="Foto kegiatan"
                @click.self="$el.close()"
                @keydown.arrow-left.prevent="geser(-1)"
                @keydown.arrow-right.prevent="geser(1)"
                class="m-0 h-dvh max-h-none w-full max-w-none bg-dalam text-surface open:flex open:flex-col"
            >
                <div class="flex justify-end p-3"><button type="button" autofocus aria-label="Tutup" @click="$refs.layar.close()" class="grid size-13 cursor-pointer place-items-center rounded-full bg-panel hover:bg-panel-aktif"><x-ikon nama="silang" /></button></div>
                <img x-ref="besar" :src="aktif.url" :alt="aktif.keterangan" class="min-h-0 w-full flex-1 object-contain px-3 [view-transition-name:foto]">
                <div class="mx-auto flex w-full max-w-[720px] items-center justify-between gap-3 p-4">
                    <button type="button" aria-label="Foto sebelumnya" x-show="foto.length > 1" @click="geser(-1)" class="grid size-13 flex-none cursor-pointer place-items-center rounded-full bg-panel hover:bg-panel-aktif"><x-ikon nama="kembali" /></button>
                    <p aria-live="polite" class="flex-1 text-center" x-text="aktif.keterangan"></p>
                    <button type="button" aria-label="Foto berikutnya" x-show="foto.length > 1" @click="geser(1)" class="grid size-13 flex-none cursor-pointer place-items-center rounded-full bg-panel hover:bg-panel-aktif"><x-ikon nama="lanjut" /></button>
                </div>
            </dialog>
        </div>
        <x-halaman :daftar="$foto" />
    @endif
</x-layout.publik>
