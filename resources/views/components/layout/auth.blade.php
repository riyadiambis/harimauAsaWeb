@props(['judul'])

{{-- HP: pemandangan di atas, formulir naik sebagai lembar.
     Komputer: pemandangan memenuhi layar, formulir jadi kartu di kanan. --}}
<x-layout.dasar :judul="$judul" class="bg-dalam">
    <main class="relative flex min-h-screen flex-col md:items-end md:justify-center md:px-[5vw] md:py-24">
        <img
            src="{{ asset('gambar/lembah.svg') }}"
            data-pertarungan="komputer"
            data-kosong="{{ asset('gambar/lembah-kosong.svg') }}"
            alt=""
            class="absolute inset-x-0 top-0 h-[280px] w-full object-cover object-[88%_100%] md:h-full md:object-[40%_100%]"
        >

        <x-logo class="absolute left-5 top-8 md:left-[5vw]" />

        <div class="relative mt-[200px] flex w-full flex-1 flex-col gap-6 rounded-t-lembar bg-surface px-6 pb-10 pt-7 md:mt-0 md:w-[440px] md:flex-none md:rounded-lembar md:p-8">
            {{ $slot }}
        </div>
    </main>
</x-layout.dasar>
