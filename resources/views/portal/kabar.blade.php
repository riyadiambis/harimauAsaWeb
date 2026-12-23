<x-layout.portal judul="Kabar" aktif="kabar">
    <x-kepala-portal judul="Kabar" pengantar="Pengumuman dan tulisan terbaru, termasuk yang khusus anggota." />

    <x-lembar class="flex flex-col gap-5">
        <nav aria-label="Pilih kabar" class="flex flex-wrap gap-2">
            @foreach ($pilihan as $kunci => $nama)
                <a href="{{ route('kabar-anggota', $kunci === 'semua' ? [] : ['isi' => $kunci]) }}" @if ($kunci === $isi) aria-current="true" @endif class="tekan flex min-h-12 items-center rounded-full px-5 font-bold {{ $kunci === $isi ? 'bg-nila text-surface' : 'bg-surface-alt' }}">{{ $nama }}</a>
            @endforeach
        </nav>

        @if ($daftar->isEmpty())
            <section class="rounded-kartu bg-surface p-6">
                <h2 class="font-judul text-[24px] font-bold">Belum ada kabar di sini</h2>
                <p class="mt-2 text-ink-muted">{{ $isi === 'semua' ? 'Kabarnya muncul di sini setelah diterbitkan pengurus.' : 'Coba lihat pilihan Semua.' }}</p>
            </section>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($daftar as $post)
                    <li><x-baris-kabar :post="$post" /></li>
                @endforeach
            </ul>
            <x-halaman :daftar="$daftar" />
        @endif
    </x-lembar>
</x-layout.portal>
