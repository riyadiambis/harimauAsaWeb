@props(['daftar'])

@if ($daftar->hasPages())
    <nav aria-label="Halaman" class="mt-10 flex flex-wrap items-center justify-between gap-3">
        @if ($daftar->previousPageUrl())
            <x-tombol :href="$daftar->previousPageUrl()" jenis="gelap">Lebih baru</x-tombol>
        @else
            <span></span>
        @endif
        <span>Halaman {{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>
        @if ($daftar->nextPageUrl())
            <x-tombol :href="$daftar->nextPageUrl()" jenis="gelap">Lebih lama</x-tombol>
        @else
            <span></span>
        @endif
    </nav>
@endif
