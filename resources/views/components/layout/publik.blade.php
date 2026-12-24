@props(['judul', 'pengantar' => null, 'deskripsi' => null, 'gambar' => null])

<x-layout.dasar :judul="$judul" :deskripsi="$deskripsi ?? $pengantar" :gambar="$gambar" class="bg-canvas">
    <header class="relative isolate overflow-hidden bg-nila pb-24 text-surface">
        {{-- Pemandangan yang sama dengan beranda, jadi berkasnya sudah ada di cache. --}}
        <img src="{{ asset('gambar/lembah-kosong.svg') }}" alt="" class="absolute inset-0 -z-10 size-full object-cover object-[78%_62%] opacity-45 md:object-[50%_66%]">
        <x-kunang />
        <x-enggang class="left-[64%] max-md:hidden" />
        <x-kepala-publik />

        <div class="mx-auto max-w-[1320px] px-5 pt-8 md:px-10 md:pt-14">
            <h1 class="max-w-[20em] font-judul text-[clamp(36px,5vw,64px)] leading-[1.14] font-bold text-balance">{{ $judul }}</h1>
            @if ($pengantar)
                <p class="mt-3 max-w-[36em] font-semibold text-awan md:text-[18px]">{{ $pengantar }}</p>
            @endif
        </div>
    </header>

    <main class="riak relative -mt-12 min-h-[50vh] rounded-t-lembar bg-canvas px-5 py-10 md:px-10 md:py-16">
        <div class="mx-auto max-w-[1240px]">{{ $slot }}</div>
    </main>

    <x-kaki />
    <x-menu-publik />
</x-layout.dasar>
