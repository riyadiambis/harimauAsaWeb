{{-- ART Pasal 3, 5, dan 11. Isi sumpah dan kode perguruan sengaja tidak dimuat (BR-21). --}}
<x-layout.portal judul="Cara menjadi Warga" aktif="rumah">
    <x-kepala-portal judul="Cara menjadi Warga" pengantar="Dari sabuk oren ke merah, lalu disahkan." :kembali="route('dasbor')" />

    <x-lembar class="grid items-start gap-6 md:grid-cols-2">
        <ol class="flex flex-col gap-3">
            @foreach ([
                ['Lulus ujian ke sabuk merah', 'Ujian kenaikan tingkat diadakan rata-rata setiap dua bulan.'],
                ['Siapkan perlengkapan', 'Seragam bersih dengan dua strip kuning di lengan kanan dan kain kuning di dalam lengan baju, sabuk merah 2,5 sampai 3 meter, ikat kepala merah, daun hanjuang, dan buku catatan.'],
                ['Ikut pengesahan', 'Dipimpin pelatih atau pengurus yang berwenang.'],
            ] as $i => [$nama, $isi])
                <li class="flex gap-4 rounded-kartu p-6 {{ ['bg-surface', 'bg-surface-alt', 'bg-persik text-malam'][$i] }}">
                    <span aria-hidden="true" class="grid size-12 flex-none place-items-center rounded-full bg-nila font-judul text-[24px] font-bold text-surface">{{ $i + 1 }}</span>
                    <div><h2 class="text-judul-kartu">{{ $nama }}</h2><p class="mt-1">{{ $isi }}</p></div>
                </li>
            @endforeach
        </ol>

        <section class="rounded-lembar bg-nila p-7 text-surface">
            <img src="{{ asset('gambar/pengesahan.webp') }}" alt="" loading="lazy" class="mb-5 w-full rounded-kartu">
            <h2 class="font-judul text-[28px] font-bold">Setelah disahkan</h2>
            <ul class="mt-3 flex list-disc flex-col gap-2 pl-5 text-awan">
                <li>Kamu mendapat nomor warga, sesuai kartu.</li>
                <li>Materi jurus terbuka di aplikasi ini.</li>
                <li>Kas bulanan mulai ditagih bulan berikutnya.</li>
            </ul>
        </section>
    </x-lembar>
</x-layout.portal>
