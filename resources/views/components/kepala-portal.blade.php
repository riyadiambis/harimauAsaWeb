@props(['judul', 'pengantar' => null, 'kembali' => null])

<div class="flex items-start gap-3 px-5 pt-9 pb-5 text-surface md:mb-2 md:px-0 md:pt-0 md:text-ink">
    @if ($kembali)
        <a href="{{ $kembali }}" aria-label="Kembali" class="grid size-12 flex-none place-items-center rounded-kontrol bg-panel text-surface hover:bg-panel-aktif"><x-ikon nama="kembali" /></a>
    @endif
    <div class="min-w-0">
        <h1 class="font-judul text-judul-halaman text-balance">{{ $judul }}</h1>
        @if ($pengantar)
            <p class="mt-1 max-w-[40em] text-awan md:text-ink-muted">{{ $pengantar }}</p>
        @endif
    </div>
</div>
