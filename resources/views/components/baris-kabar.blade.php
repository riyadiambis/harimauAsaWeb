@props(['post'])

{{-- Satu baris di papan kabar anggota: tanggal di kiri, seperti lembar kalender. --}}
<a href="{{ route('kabar-anggota.baca', $post->slug) }}" {{ $attributes->merge(['class' => 'tekan flex items-center gap-4 rounded-kartu p-4 pr-5 '.($post->penting ? 'bg-persik text-malam' : 'bg-surface')]) }}>
    <span aria-hidden="true" class="grid size-17 flex-none content-center justify-items-center rounded-[20px_8px_20px_8px] {{ $post->tipe === 'pengumuman' ? 'bg-nila text-surface' : 'bg-senja text-malam' }}">
        <span class="font-judul text-[26px] leading-none font-bold">{{ $post->published_at->format('j') }}</span>
        <span class="text-label leading-tight font-semibold">{{ $post->published_at->translatedFormat('M') }}</span>
    </span>
    <span class="min-w-0 flex-1">
        <span class="block text-[19px] leading-snug font-bold">{{ $post->judul }}</span>
        @if ($post->ringkasan)
            <span class="line-clamp-2">{{ $post->ringkasan }}</span>
        @endif
        <span class="mt-0.5 block text-label {{ $post->penting ? '' : 'text-ink-muted' }}">
            {{ implode(', ', array_filter([
                $post->penting ? 'Penting' : null,
                $post->tipe === 'pengumuman' ? 'Pengumuman' : 'Artikel',
                $post->visibilitas === 'anggota' ? 'khusus anggota' : null,
                $post->published_at->translatedFormat('j F Y'),
            ])) }}
        </span>
    </span>
    @if ($post->urlCover())
        <img src="{{ $post->urlCover() }}" alt="" loading="lazy" width="96" height="72" class="hidden h-18 w-24 flex-none rounded-kontrol object-cover sm:block">
    @endif
    <x-ikon nama="lanjut" />
</a>
