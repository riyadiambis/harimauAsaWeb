<x-layout.auth judul="Pendaftaran terkirim">
    <div class="flex flex-col gap-3">
        <h1 class="font-judul text-judul-halaman text-ink">Pendaftaran terkirim</h1>
        <p>Pengurus akan meninjau pendaftaranmu. Coba masuk lagi nanti untuk melihat apakah akunmu sudah disetujui.</p>
        <p class="text-ink-muted">Kalau lebih dari beberapa hari belum disetujui, tanyakan langsung ke pengurus ranting.</p>
    </div>

    @if ($tautanPengurus)
        <x-tombol :href="$tautanPengurus" target="_blank" rel="noopener" jenis="gelap">Kabari pengurus lewat WhatsApp</x-tombol>
    @endif

    <x-tombol :href="route('beranda')">Kembali ke beranda</x-tombol>

    <p class="text-center">
        <x-tautan href="{{ route('masuk') }}">Ke halaman masuk</x-tautan>
    </p>
</x-layout.auth>
