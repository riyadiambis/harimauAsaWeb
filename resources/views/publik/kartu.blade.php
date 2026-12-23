<x-layout.dasar judul="Periksa kartu anggota" class="bg-canvas">
    <main class="mx-auto flex min-h-screen w-full max-w-[460px] flex-col justify-center gap-5 px-5 py-10">
        @if ($member)
            <h1 class="rounded-kontrol bg-state-paid-latar px-5 py-4 text-center font-judul text-[24px] font-bold text-state-paid">Kartu berlaku, anggota aktif</h1>
            <x-kartu-anggota :member="$member" :sabuk="$sabuk" />
            <p class="text-center text-ink-muted">Diperiksa {{ now()->translatedFormat('j F Y, H.i') }}</p>
        @else
            <h1 class="rounded-kontrol bg-state-late-latar px-5 py-4 text-center font-judul text-[24px] font-bold text-state-late">Kartu tidak berlaku</h1>
            <p class="text-center">Kodenya sudah diganti, atau pemiliknya bukan anggota aktif lagi. Minta orangnya membuka kartunya langsung dari web.</p>
        @endif
        <x-tombol :href="route('beranda')" jenis="gelap">Buka web Harimau Asa</x-tombol>
    </main>
</x-layout.dasar>
