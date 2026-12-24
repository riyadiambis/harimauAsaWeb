@props(['judul', 'aktif', 'fokus' => false])

{{-- Komputer: menu di kiri. HP: menu melayang di bawah, paling banyak lima, dan
     hanya yang aktif yang bertulisan. Sisanya dicapai dari Profil saya.
     `fokus` menghilangkan menu bawahnya, dipakai halaman bayar. --}}
@php
    $user = auth()->user();
    $warga = $user->can('tonton', App\Models\Materi::class);
    $kas = $user->wajibIuran();
    $pedoman = ! $warga && App\Support\Pedoman::ada();

    // [kunci, tulisan, tulisan pendek untuk HP, alamat, tampil di HP]
    $menu = array_filter([
        ['rumah', 'Beranda saya', 'Beranda', route('dasbor'), true],
        $kas ? ['kas', 'Kas', 'Kas', route('kas'), true] : null,
        ['kumpulan', 'Kumpulan', 'Kumpulan', route('kumpulan'), ! ($kas && ($warga || $pedoman))],
        $warga ? ['materi', 'Materi jurus', 'Materi', route('materi'), true] : null,
        $pedoman ? ['materi', 'Pedoman latihan', 'Latihan', route('pedoman'), true] : null,
        ['kabar', 'Kabar', 'Kabar', route('kabar-anggota'), true],
        ['saya', 'Profil saya', 'Saya', route('profil-saya'), true],
        $user->punyaHakAkses() ? ['panel', 'Panel pengelola', 'Panel', url('/admin'), false] : null,
    ]);
@endphp

<x-layout.dasar :judul="$judul" class="bg-dalam md:bg-malam">
    <div class="md:grid md:min-h-screen md:grid-cols-[248px_minmax(0,1fr)]">
        <div class="hidden px-4 py-7 text-awan md:block">
            <div class="sticky top-7 flex flex-col gap-6">
                <x-logo class="gap-2.5 px-2 text-[21px]" />

                <nav aria-label="Portal" class="flex flex-col gap-1">
                    @foreach ($menu as [$ikon, $label, , $alamat])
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

        <main class="flex min-h-screen flex-col {{ $fokus ? 'pb-6' : 'pb-28' }} riak-komputer md:rounded-tl-lembar md:bg-canvas md:px-[clamp(24px,4vw,56px)] md:pt-11 md:pb-14">
            <div class="mx-auto flex w-full max-w-[1240px] grow flex-col">{{ $slot }}</div>
        </main>
    </div>

    @unless ($fokus)
    <nav aria-label="Menu bawah" class="fixed inset-x-4 bottom-[max(16px,env(safe-area-inset-bottom))] z-10 mx-auto flex h-17 max-w-[460px] items-center justify-between rounded-full bg-malam p-2 text-awan md:hidden">
        @foreach (array_filter($menu, fn (array $m): bool => $m[4]) as [$ikon, , $label, $alamat])
            <a
                href="{{ $alamat }}"
                aria-label="{{ $label }}"
                @if ($ikon === $aktif) aria-current="page" @endif
                class="tekan flex h-13 min-w-13 items-center justify-center gap-2 rounded-full text-label font-bold {{ $ikon === $aktif ? 'penanda bg-action px-4 text-malam' : '' }}"
            ><x-ikon :nama="$ikon" />@if ($ikon === $aktif)<span>{{ $label }}</span>@endif</a>
        @endforeach
    </nav>
    @endunless
</x-layout.dasar>
