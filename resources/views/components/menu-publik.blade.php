{{-- HP: menu yang sama di semua halaman publik, isinya sama dengan menu atas di
     komputer. Lima tujuan, dan hanya yang aktif yang bertulisan. --}}
<nav aria-label="Menu bawah" class="fixed inset-x-4 bottom-[max(16px,env(safe-area-inset-bottom))] z-10 mx-auto flex h-17 max-w-[460px] items-center justify-between rounded-full bg-malam p-2 text-awan md:hidden">
    @foreach ([
        ['beranda', 'rumah', 'Beranda', ['beranda']],
        ['profil', 'gulungan', 'Profil', ['profil']],
        ['struktur', 'bagan', 'Struktur', ['struktur']],
        ['kabar', 'kabar', 'Kabar', ['kabar', 'artikel', 'pengumuman']],
        ['galeri', 'foto', 'Galeri', ['galeri']],
    ] as [$rute, $ikon, $label, $milik])
        @php($aktif = request()->routeIs(...$milik))
        <a
            href="{{ route($rute) }}"
            aria-label="{{ $label }}"
            @if ($aktif) aria-current="page" @endif
            class="tekan flex h-13 min-w-13 items-center justify-center gap-2 rounded-full text-label font-bold {{ $aktif ? 'penanda bg-action px-4 text-malam' : '' }}"
        ><x-ikon :nama="$ikon" />@if ($aktif)<span>{{ $label }}</span>@endif</a>
    @endforeach
</nav>
