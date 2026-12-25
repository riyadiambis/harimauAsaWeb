{{-- Dipakai semua halaman umum, supaya menu dan tombolnya tidak bergeser saat
     berpindah halaman. Tombol pengelola hanya ada di sini, tombol Keluar hanya
     ada di Beranda saya. --}}
@php($pengelola = auth()->user()?->punyaHakAkses() ?? false)

<div {{ $attributes->merge(['class' => 'kepala mx-auto flex w-full max-w-[1320px] items-center gap-2 px-5 pt-7 md:gap-6 md:px-10']) }}>
    <x-logo class="mr-auto flex-none {{ $pengelola ? 'max-md:text-[0px]' : '' }}" />

    <nav aria-label="Menu utama" class="hidden h-12 items-center gap-1 rounded-full bg-malam/75 px-3 font-semibold md:flex">
        @foreach (['beranda' => 'Beranda', 'profil' => 'Profil', 'struktur' => 'Struktur', 'kabar' => 'Kabar', 'galeri' => 'Galeri'] as $rute => $label)
            <a href="{{ route($rute) }}" @if (request()->routeIs($rute)) aria-current="page" @endif class="flex min-h-12 items-center px-3 hover:text-lampu aria-[current=page]:text-lampu lg:px-4">{{ $label }}</a>
        @endforeach
    </nav>

    @guest
        <x-tombol :href="route('masuk')" jenis="terang" class="min-h-12 flex-none px-6!">Masuk</x-tombol>
    @else
        <x-tombol :href="route('dasbor')" class="min-h-12 flex-none px-4! whitespace-nowrap md:px-5!">Beranda saya</x-tombol>
        {{-- B-15 lewat User::punyaHakAkses(), pemeriksaan yang sama dengan gerbang panelnya. --}}
        @if ($pengelola)
            <x-tombol :href="url('/admin')" jenis="terang" class="min-h-12 flex-none px-4! md:px-5!" aria-label="Pengelola, buka panel">Pengelola</x-tombol>
        @endif
    @endguest
</div>
