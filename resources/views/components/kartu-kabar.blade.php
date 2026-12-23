@props(['post'])

<article class="flex min-w-0 flex-col">
    @if ($post->urlCover())
        <img src="{{ $post->urlCover() }}" alt="" loading="lazy" class="mb-4 h-[220px] w-full rounded-kartu object-cover">
    @endif
    <h3 class="font-judul text-[24px] leading-[1.2] font-bold"><a href="{{ $post->alamat() }}" class="flex min-h-12 items-center py-1 hover:text-brand hover:underline">{{ $post->judul }}</a></h3>
    @if ($post->ringkasan)
        <p class="text-ink-muted">{{ $post->ringkasan }}</p>
    @endif
    <p class="mt-1 text-label text-ink-muted">{{ $post->published_at->translatedFormat('j F Y') }}@if ($post->visibilitas === 'anggota'), khusus anggota @endif</p>
</article>
