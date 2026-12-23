@php
    // GBHP, AD Pasal 1, 2, 5, 12, dan 13.
    $misi = ['Membina kemampuan bela diri yang baik dan bertanggung jawab.', 'Menanamkan moral, disiplin, dan kerendahan hati.', 'Menjaga ilmu silat warisan leluhur.', 'Mempererat persaudaraan tanpa membedakan latar belakang.', 'Mendorong anggota aktif dalam kegiatan sosial.'];
    $asas = ['Ketakwaan kepada Tuhan Yang Maha Esa', 'Nilai moral dan keluhuran budi', 'Pelestarian silat tradisional, khususnya kuntau', 'Persaudaraan antaranggota', 'Menjaga nama baik perguruan'];
    $hak = ['Mendapat bimbingan pelatih dan pengurus.', 'Mengikuti kegiatan perguruan.', 'Mendapat perlindungan dan pembinaan.'];
    $kewajiban = ['Mematuhi AD, ART, dan aturan perguruan.', 'Mengikuti pembinaan paling sedikit satu tahun.', 'Menjaga nama baik perguruan.', 'Menghormati Guru Besar, pelatih, pengurus, dan sesama anggota.', 'Memakai ilmu silat dengan bijaksana.'];
    $lambang = [
        ['harimau', 'Harimau', 'Kekuatan dan kewibawaan yang tetap terkendali.'],
        ['anggrek', 'Anggrek hitam', 'Kelembutan, keteguhan hati, dan keseimbangan.'],
        ['cakaran', 'Cakaran harimau', 'Keberanian saat menghadapi ancaman.'],
        ['siluet', 'Siluet bertarung', 'Akar kuntau dalam ilmu perguruan.'],
        ['tombak', 'Tombak', 'Kedaulatan dan keteguhan memegang prinsip.'],
        ['mandau', 'Mandau', 'Kehormatan, jati diri, dan tanggung jawab menjaga budaya.'],
    ];
@endphp

<x-layout.publik judul="Dari kuntau, untuk harapan" pengantar="Siapa kami, apa yang kami jaga, dan arti lambang di dada kami.">
    <div class="flex flex-col gap-16 md:gap-24">
        <section aria-labelledby="asal" class="grid items-center gap-8 md:grid-cols-2 md:gap-16">
            <img src="{{ asset('gambar/latihan.webp') }}" alt="Ilustrasi latihan bersama" class="w-full rounded-[80px_28px_80px_28px]">
            <div class="flex flex-col gap-4">
                <h2 id="asal" class="font-judul text-judul-bagian">Asal-usul</h2>
                <p>Mpom Bahri adalah tokoh yang melatih dan mewariskan ilmu kuntau. Ahmad Syifa Aqmal kemudian mengembangkannya menjadi pencak silat yang lebih terstruktur dan sesuai zaman.</p>
                <p>Perguruan berdiri di Melak Ulu pada 20 Agustus 2020. Pedoman tertulisnya disahkan di Samarinda pada 10 April 2026.</p>
            </div>
        </section>

        <section aria-labelledby="visi" class="rounded-lembar bg-nila px-6 py-10 text-surface md:grid md:grid-cols-2 md:gap-16 md:p-14">
            <div>
                <h2 id="visi" class="font-judul text-judul-bagian">Visi</h2>
                <p class="mt-3 text-[20px] leading-relaxed">Menjadi perguruan silat yang kuat dan berkarakter, yang melahirkan pendekar berbudi luhur, tangguh, dan membawa harapan bagi masyarakat.</p>
            </div>
            <div class="mt-9 md:mt-0">
                <h2 class="font-judul text-judul-bagian">Misi</h2>
                <ul class="mt-3">
                    @foreach ($misi as $m)
                        <li class="border-panel-aktif py-3 not-last:border-b">{{ $m }}</li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section aria-labelledby="lambang">
            <div class="mb-8 grid items-center gap-6 md:grid-cols-[auto_1fr] md:gap-10">
                <img src="{{ asset('gambar/logo.webp') }}" width="183" height="160" loading="lazy" alt="Lambang Pertalian Silat Harimau Asa" class="h-40 w-auto justify-self-start">
                <div>
                    <h2 id="lambang" class="font-judul text-judul-bagian">Arti lambang</h2>
                    <p class="mt-2 max-w-[40em]">Bentuk segi enam melambangkan enam karakter: kuat, tangkas, waspada, berani, tenang, dan melindungi.</p>
                </div>
            </div>
            <ul data-lambang class="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:grid-cols-6">
                @foreach ($lambang as [$berkas, $nama, $arti])
                    <li>
                        <img src="{{ asset("gambar/lambang-{$berkas}.webp") }}" alt="" width="416" height="464" loading="lazy" class="mb-3 h-auto w-full max-w-[208px] [clip-path:polygon(50%_0,100%_25%,100%_75%,50%_100%,0_75%,0_25%)]">
                        <h3 class="text-judul-kartu">{{ $nama }}</h3>
                        <p class="text-ink-muted">{{ $arti }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="grid gap-3 md:grid-cols-3 md:gap-5">
            @foreach (['Asas perguruan' => $asas, 'Hak anggota' => $hak, 'Kewajiban anggota' => $kewajiban] as $judul => $isi)
                <section class="{{ ['rounded-[56px_20px_20px_20px] bg-persik text-malam', 'rounded-kartu bg-surface-alt', 'rounded-[20px_20px_56px_20px] bg-brand text-surface'][$loop->index] }} p-7">
                    <h2 class="font-judul text-[28px] leading-tight font-bold">{{ $judul }}</h2>
                    <ul class="mt-2">
                        @foreach ($isi as $i)
                            <li class="border-line-kontrol/50 py-3 not-last:border-b">{{ $i }}</li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        @if ($biaya)
            <section id="biaya" aria-labelledby="judul-biaya" class="scroll-mt-24 rounded-lembar bg-nila px-6 py-10 text-surface md:grid md:grid-cols-[2fr_3fr] md:gap-16 md:p-14">
                <div>
                    <h2 id="judul-biaya" class="font-judul text-judul-bagian">Iuran dan biaya</h2>
                    <p class="mt-3 text-awan">Dipakai untuk kegiatan perguruan. Dibayar lewat akun anggota di web ini, dan setiap pembayaran mendapat kuitansi.</p>
                </div>
                <dl class="mt-7 md:mt-0">
                    @foreach ($biaya as $nama => $isi)
                        <div class="border-panel-aktif py-4 not-last:border-b md:flex md:justify-between md:gap-8"><dt class="text-awan">{{ $nama }}</dt><dd class="font-bold md:max-w-[22em] md:text-right">{{ $isi }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        @if ($guruBesar->isNotEmpty())
            <section aria-labelledby="gubes">
                <h2 id="gubes" class="mb-5 font-judul text-judul-bagian">Guru Besar dari masa ke masa</h2>
                <ul class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($guruBesar as $g)
                        <li class="rounded-kartu bg-surface-alt p-6">
                            @if ($g->foto)
                                <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($g->foto) }}" alt="" loading="lazy" class="mb-4 aspect-square w-full rounded-kontrol object-cover">
                            @endif
                            <h3 class="text-judul-kartu">{{ $g->nama }}</h3>
                            <p class="text-ink-muted">{{ $g->tahun_mulai }} sampai {{ $g->tahun_selesai ?? 'sekarang' }}</p>
                            @if ($g->keterangan)
                                <p class="mt-2 whitespace-pre-line">{{ $g->keterangan }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <x-tombol :href="route('struktur')" jenis="gelap" class="self-start">Lihat struktur pengurus</x-tombol>
    </div>
</x-layout.publik>
