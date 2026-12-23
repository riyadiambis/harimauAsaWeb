@php($pengurus = App\Models\Setting::tautanPengurus('Halo, saya mau bertanya tentang Perguruan Harimau Asa.'))

<footer class="bg-dalam px-5 pt-10 pb-32 text-awan md:px-10 md:pb-12">
    <div class="mx-auto flex max-w-[1240px] flex-col gap-6 md:flex-row md:items-start md:justify-between">
        <div>
            <p class="text-judul-kartu text-surface">Pertalian Silat Harimau Asa</p>
            <p>Melak Ulu, Melak, Kutai Barat, Kalimantan Timur</p>
            @if ($pengurus)
                <a href="{{ $pengurus }}" target="_blank" rel="noopener" class="mt-1 inline-flex min-h-12 items-center font-bold underline underline-offset-4 hover:text-lampu">Tanya pengurus lewat WhatsApp</a>
            @endif
        </div>
        <nav aria-label="Semua halaman" class="grid grid-cols-2 gap-x-8 font-semibold md:grid-cols-3">
            @foreach (['profil' => 'Profil', 'struktur' => 'Struktur', 'kabar' => 'Kabar', 'galeri' => 'Galeri', ...(auth()->check() ? ['dasbor' => 'Beranda saya'] : ['daftar' => 'Daftar', 'masuk' => 'Masuk']), 'privasi' => 'Privasi'] as $rute => $label)
                <a href="{{ route($rute) }}" class="flex min-h-12 items-center hover:text-lampu">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</footer>
