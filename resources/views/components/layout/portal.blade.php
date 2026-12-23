@props(['judul', 'aktif'])

{{-- Komputer: menu di kiri. HP: menu melayang di bawah. Yang tampil hanya
     halaman yang memang sudah ada, supaya tidak ada tautan buntu. --}}
@php
    $menu = [['kas', 'Kas', route('kas')], ['rumah', 'Beranda', route('beranda')]];

    if (auth()->user()->punyaHakAkses()) {
        $menu[] = ['panel', 'Panel', url('/admin')];
    }
@endphp

<x-layout.dasar :judul="$judul" class="bg-dalam md:bg-malam">
    <div class="md:grid md:min-h-screen md:grid-cols-[248px_minmax(0,1fr)]">
        <div class="hidden px-4 py-7 text-awan md:block">
            <div class="sticky top-7 flex flex-col gap-6">
                <x-logo class="px-3" />

                <nav aria-label="Portal" class="flex flex-col gap-1">
                    @foreach ($menu as [$ikon, $label, $alamat])
                        <a
                            href="{{ $alamat }}"
                            @if ($ikon === $aktif) aria-current="page" @endif
                            class="flex min-h-12 items-center gap-3 rounded-kontrol px-4 font-semibold {{ $ikon === $aktif ? 'bg-action text-malam' : 'hover:bg-panel' }}"
                        ><x-ikon :nama="$ikon" />{{ $label }}</a>
                    @endforeach

                    <form method="POST" action="{{ route('keluar') }}">
                        @csrf
                        <button class="flex min-h-12 w-full cursor-pointer items-center gap-3 rounded-kontrol px-4 font-semibold hover:bg-panel"><x-ikon nama="keluar" />Keluar</button>
                    </form>
                </nav>
            </div>
        </div>

        <main class="min-h-screen pb-28 md:rounded-tl-lembar md:bg-canvas md:px-[clamp(24px,4vw,56px)] md:pt-11 md:pb-14">
            <div class="mx-auto max-w-[1240px]">{{ $slot }}</div>
        </main>
    </div>

    <nav aria-label="Menu bawah" class="fixed inset-x-4 bottom-4 z-10 flex h-17 items-center justify-between rounded-full bg-malam p-2 text-awan md:hidden">
        @foreach ($menu as [$ikon, $label, $alamat])
            <a
                href="{{ $alamat }}"
                @if ($ikon === $aktif) aria-current="page" @endif
                class="flex h-13 items-center gap-2 rounded-full px-4 text-label font-bold {{ $ikon === $aktif ? 'bg-action text-malam' : '' }}"
            ><x-ikon :nama="$ikon" />{{ $label }}</a>
        @endforeach

        <form method="POST" action="{{ route('keluar') }}">
            @csrf
            <button aria-label="Keluar" class="grid h-13 w-13 cursor-pointer place-items-center rounded-full"><x-ikon nama="keluar" /></button>
        </form>
    </nav>
</x-layout.dasar>
