@props(['judul', 'pengantar' => null, 'deskripsi' => null])

<x-layout.dasar :judul="$judul" class="bg-canvas">
    <header class="bg-nila pb-24 text-surface">
        <div class="mx-auto flex max-w-[1320px] flex-wrap items-center gap-x-3 gap-y-1 px-5 pt-7 md:gap-x-6 md:px-10">
            <x-logo class="mr-auto" />

            <nav aria-label="Menu utama" class="order-last flex w-full justify-between gap-2 font-semibold md:order-none md:w-auto md:gap-6">
                @foreach (['beranda' => 'Beranda', 'profil' => 'Profil', 'struktur' => 'Struktur', 'kabar' => 'Kabar', 'galeri' => 'Galeri'] as $rute => $label)
                    <a href="{{ route($rute) }}" @if (request()->routeIs($rute)) aria-current="page" @endif class="flex min-h-12 min-w-12 items-center justify-center hover:text-lampu aria-[current=page]:text-lampu">{{ $label }}</a>
                @endforeach
            </nav>

            @guest
                <x-tombol :href="route('masuk')" jenis="terang" class="min-h-12 px-5">Masuk</x-tombol>
            @else
                <x-tombol :href="route('dasbor')" class="min-h-12 px-5">Beranda saya</x-tombol>
            @endguest
        </div>

        <div class="mx-auto max-w-[1320px] px-5 pt-8 md:px-10 md:pt-14">
            <h1 class="max-w-[20em] font-judul text-[clamp(36px,5vw,64px)] leading-[1.14] font-bold text-balance">{{ $judul }}</h1>
            @if ($pengantar)
                <p class="mt-3 max-w-[36em] text-awan md:text-[18px]">{{ $pengantar }}</p>
            @endif
        </div>
    </header>

    <main class="relative -mt-12 min-h-[50vh] rounded-t-lembar bg-canvas px-5 py-10 md:px-10 md:py-16">
        <div class="mx-auto max-w-[1240px]">{{ $slot }}</div>
    </main>

    <footer class="bg-dalam px-5 py-10 text-awan md:px-10">
        <div class="mx-auto max-w-[1240px]">
            <p class="text-judul-kartu text-surface">Pertalian Silat Harimau Asa</p>
            <p>Melak Ulu, Melak, Kutai Barat, Kalimantan Timur</p>
        </div>
    </footer>
</x-layout.dasar>
