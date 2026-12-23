{{--
    Beranda publik, tahap pertama dari desain v5 (PRD v5 bab 6.1 dan 9).

    Kabar dan galeri hanya muncul kalau sudah ada isinya. Isi lainnya diambil dari AD/ART yang disahkan 10 April 2026, bukan teks pengisi.

    Halaman ini PUBLIK. Tidak ada middleware auth di rutenya dan tidak boleh
    ditambahkan (PRD bagian 1 dan 3 nomor 4).
--}}
@php
    // ART Pasal 2.
    $sabuk = [
        ['nama' => 'Hitam atau polos', 'warna' => 'bg-sabuk-hitam', 'arti' => 'Murid baru. Seperti harimau yang baru tumbuh kuku.', 'alt' => 'Anak harimau, kuku mulai tumbuh'],
        ['nama' => 'Kuning', 'warna' => 'bg-sabuk-kuning', 'arti' => 'Mulai berkembang. Harimau mulai tumbuh ekor.', 'alt' => 'Anak harimau dengan ekor panjang'],
        ['nama' => 'Oren', 'warna' => 'bg-sabuk-oren', 'arti' => 'Kemampuan mulai terbentuk. Harimau mulai punya loreng.', 'alt' => 'Harimau remaja dengan loreng pertama'],
        ['nama' => 'Merah, warga tingkat 1', 'warna' => 'bg-sabuk-merah1', 'arti' => 'Harimau muda yang mulai punya kekuatan dan tanggung jawab.', 'alt' => 'Harimau muda dengan loreng lengkap'],
        ['nama' => 'Merah, warga tingkat 2', 'warna' => 'bg-sabuk-merah2', 'arti' => 'Harimau dewasa yang matang dalam kemampuan.', 'alt' => 'Harimau dewasa'],
        ['nama' => 'Putih, warga tingkat 3', 'warna' => 'bg-sabuk-putih', 'arti' => 'Harimau putih. Ilmunya matang, bijaksana, dan mampu mengendalikan diri.', 'alt' => 'Harimau putih'],
    ];

    foreach ($sabuk as $i => $s) {
        $sabuk[$i]['gambar'] = asset('gambar/harimau'.($i + 1).'.webp');
    }

    $awal = 3;

    // ART Pasal 3, 5, dan 14; AD Pasal 14.
    $kegiatan = [
        ['Ujian kenaikan tingkat', 'Rata-rata setiap dua bulan.'],
        ['Pengesahan warga', 'Untuk yang lulus ujian dari sabuk oren ke merah.'],
        ['Musyawarah perguruan', 'Berkala, atau saat ada hal mendesak.'],
        ['Kegiatan sosial', 'Bakti sosial dan pengabdian kepada masyarakat.'],
    ];
@endphp

<x-layout.dasar class="bg-canvas">
    <header id="atas" class="relative flex min-h-[660px] flex-col overflow-hidden bg-dalam text-surface md:h-[min(860px,100svh)] md:min-h-[620px]">
        <img
            src="{{ asset('gambar/lembah.svg') }}"
            data-pertarungan="penuh"
            data-kosong="{{ asset('gambar/lembah-kosong.svg') }}"
            alt="Dua pesilat berlatih di tepi sungai saat malam, dekat rumah lamin yang lampunya menyala"
            class="absolute inset-0 size-full object-cover object-[48%_100%]"
        >

        <div class="relative mx-auto flex w-full max-w-[1320px] flex-wrap items-center gap-x-7 gap-y-3 px-5 pt-7 md:px-10">
            <x-logo class="mr-auto" />

            <nav aria-label="Bagian halaman" class="hidden h-12 items-center gap-7 rounded-full bg-malam/75 px-7 md:flex">
                <a href="#asal-usul" class="py-3 hover:text-lampu">Asal-usul</a>
                <a href="#tingkat" class="py-3 hover:text-lampu">Tingkat sabuk</a>
                <a href="#latihan" class="py-3 hover:text-lampu">Latihan</a>
                <a href="{{ route('kabar') }}" class="py-3 hover:text-lampu">Kabar</a>
                @if ($galeri->isNotEmpty())
                    <a href="{{ route('galeri') }}" class="py-3 hover:text-lampu">Galeri</a>
                @endif
            </nav>

            @guest
                <x-tombol :href="route('masuk')" jenis="terang" class="min-h-12 px-6">Masuk</x-tombol>
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <x-tombol :href="route('kas')" class="min-h-12 px-5">Kas saya</x-tombol>
                    {{-- B-15 lewat User::punyaHakAkses() - pemeriksaan yang sama
                         dengan gerbang panelnya sendiri, bukan pemeriksaan kedua. --}}
                    @if (auth()->user()->punyaHakAkses())
                        <x-tombol :href="url('/admin')" jenis="terang" class="min-h-12 px-5">Panel pengelola</x-tombol>
                    @endif

                    <form method="POST" action="{{ route('keluar') }}">
                        @csrf
                        <x-tombol jenis="malam" class="min-h-12 px-5">Keluar</x-tombol>
                    </form>
                </div>
            @endguest
        </div>

        <div class="relative mx-auto w-full max-w-[1320px] px-5 pt-9 md:px-10 md:pt-16">
            @if (session('status'))
                <p role="status" class="mb-6 inline-block rounded-kontrol bg-lampu px-4 py-3 font-semibold text-malam">{{ session('status') }}</p>
            @endif

            <h1 class="max-w-[9em] font-judul text-sampul text-balance">Pertalian Silat Harimau Asa</h1>
            <p class="mt-3 mb-6 max-w-[30em] text-[19px] leading-normal font-semibold [text-shadow:0_1px_8px_#0b1438] md:mt-5 md:mb-7">
                Perguruan silat kuntau dari Melak Ulu, Kutai Barat. Berlatih bersama sejak 2020.
            </p>

            @guest
                <x-tombol :href="route('daftar')" class="min-h-[60px]">Daftar jadi anggota</x-tombol>
            @endguest
        </div>
    </header>

    {{-- Lembar isi menumpang di atas pemandangan. --}}
    <main class="relative -mt-10">
        <section id="tingkat" class="rounded-t-lembar bg-nila px-5 py-10 text-surface md:px-10 md:py-20" aria-labelledby="judul-tingkat">
            <div
                class="mx-auto grid max-w-[1240px] items-center gap-6 md:grid-cols-[3fr_2fr] md:gap-16"
                x-data="pemilihSabuk(@js($sabuk), {{ $awal }})"
            >
                <div>
                    <h2 id="judul-tingkat" class="font-judul text-judul-bagian text-balance">Harimau tumbuh bersama sabukmu</h2>

                    <img
                        x-ref="harimau"
                        src="{{ $sabuk[$awal - 1]['gambar'] }}"
                        alt="{{ $sabuk[$awal - 1]['alt'] }}"
                        :src="aktif.gambar"
                        :alt="aktif.alt"
                        width="640"
                        height="485"
                        class="mx-auto mt-4 h-auto w-full max-w-[300px] md:max-w-[560px]"
                    >
                </div>

                <div>
                    <div aria-live="polite" class="min-h-[116px] md:min-h-[130px]">
                        <p class="font-judul text-[28px] leading-tight font-bold" x-text="aktif.nama">{{ $sabuk[$awal - 1]['nama'] }}</p>
                        <p class="mt-2 text-awan" x-text="aktif.arti">{{ $sabuk[$awal - 1]['arti'] }}</p>
                    </div>

                    {{-- HP: enam tombol sebaris, yang terpilih melebar. Komputer: daftar bernama. --}}
                    <div role="group" aria-label="Tingkat sabuk" class="flex gap-1.5 md:flex-col md:gap-2">
                        @foreach ($sabuk as $i => $s)
                            <button
                                type="button"
                                aria-label="{{ $s['nama'] }}"
                                aria-pressed="{{ $awal === $i + 1 ? 'true' : 'false' }}"
                                :aria-pressed="n === {{ $i + 1 }} ? 'true' : 'false'"
                                @click="pilih({{ $i + 1 }})"
                                class="flex h-14 min-w-0 flex-1 cursor-pointer items-center justify-center gap-4 rounded-kontrol bg-panel text-left font-semibold transition-[flex-grow,border-radius] duration-350 ease-pegas aria-pressed:flex-[1.7] aria-pressed:rounded-[28px] aria-pressed:bg-action aria-pressed:text-malam motion-reduce:transition-none md:flex-none md:justify-start md:px-5 md:aria-pressed:flex-none md:aria-pressed:rounded-kontrol"
                            >
                                <span class="size-7 shrink-0 rounded-[10px] border-2 border-surface md:h-4 md:w-12 md:rounded-[4px] {{ $s['warna'] }}"></span>
                                <span class="hidden md:inline">{{ $s['nama'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <section id="asal-usul" class="px-5 py-12 md:px-10 md:py-24">
            <div class="mx-auto grid max-w-[1240px] gap-6 md:grid-cols-2 md:gap-20">
                <blockquote class="font-judul text-[clamp(38px,4.8vw,64px)] leading-[1.12] font-bold text-balance">
                    Semakin berilmu, semakin merunduk.
                </blockquote>
                <div class="flex max-w-[36em] flex-col gap-4 md:text-[18px]">
                    <h2 class="text-judul-kartu">Asal-usul</h2>
                    <p>Mpom Bahri melatih dan mewariskan ilmu kuntau. Ahmad Syifa Aqmal kemudian menyusunnya menjadi pencak silat yang lebih terstruktur.</p>
                    <p>Perguruan ini berdiri pada 20 Agustus 2020 di Melak Ulu.</p>
                </div>
            </div>
        </section>

        <section id="latihan" class="px-5 pb-12 md:px-10 md:pb-24">
            <div class="mx-auto grid max-w-[1240px] items-center gap-6 md:grid-cols-[2fr_3fr] md:gap-16">
                <div class="flex flex-col gap-3">
                    <h2 class="font-judul text-judul-bagian text-balance">Latihan dua kali seminggu, sore atau malam</h2>
                    <p class="text-ink-muted">Ini batas paling sedikit untuk setiap tempat latihan. Harinya mengikuti ranting masing-masing.</p>
                </div>

                {{-- ART Pasal 1. --}}
                <div class="grid grid-cols-2 gap-2 md:gap-4">
                    <div class="flex flex-col gap-5 rounded-[40px_16px_40px_16px] bg-senja p-5 text-malam md:p-8">
                        <img src="{{ asset('gambar/latihan-sore.webp') }}" alt="" width="96" height="96" class="size-20 rounded-full md:size-24">
                        <p><span class="font-semibold">Sore</span><span class="block font-judul text-[40px] leading-[1.16] font-bold md:text-[52px]">16.00</span> <span class="font-semibold">sampai 18.00</span></p>
                    </div>
                    <div class="flex flex-col gap-5 rounded-[16px_40px_16px_40px] bg-brand p-5 text-surface md:p-8">
                        <img src="{{ asset('gambar/latihan-malam.webp') }}" alt="" width="96" height="96" class="size-20 rounded-full md:size-24">
                        <p><span class="font-semibold">Malam</span><span class="block font-judul text-[40px] leading-[1.16] font-bold md:text-[52px]">20.00</span> <span class="font-semibold">sampai 22.00</span></p>
                    </div>
                </div>
            </div>
        </section>

        <section id="kegiatan" class="px-5 pb-14 md:px-10 md:pb-24">
            <div class="mx-auto grid max-w-[1240px] items-center gap-6 md:grid-cols-2 md:gap-16">
                <img
                    src="{{ asset('gambar/ujian.webp') }}"
                    alt="Ilustrasi dua pesilat berhadapan saat ujian kenaikan tingkat"
                    width="1100"
                    height="731"
                    loading="lazy"
                    class="h-auto w-full rounded-kartu md:rounded-lembar"
                >
                <div class="flex flex-col gap-4">
                    <h2 class="font-judul text-judul-bagian">Kegiatan rutin</h2>
                    <dl>
                        @foreach ($kegiatan as [$nama, $kapan])
                            <div class="border-t border-line py-4">
                                <dt class="text-judul-kartu">{{ $nama }}</dt>
                                <dd class="text-ink-muted">{{ $kapan }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </section>

        @if ($kabar->isNotEmpty())
            <section id="kabar" class="px-5 pb-14 md:px-10 md:pb-24">
                <div class="mx-auto max-w-[1240px]">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-judul text-judul-bagian">Kabar</h2>
                        <x-tautan :href="route('kabar')" class="flex min-h-12 items-center">Semua kabar</x-tautan>
                    </div>
                    <div class="grid gap-7 md:grid-cols-3">
                        @foreach ($kabar as $post)
                            <x-kartu-kabar :post="$post" />
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        @if ($galeri->isNotEmpty())
            <section id="galeri" class="px-5 pb-14 md:px-10 md:pb-24">
                <div class="mx-auto max-w-[1240px]">
                    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-judul text-judul-bagian">Galeri</h2>
                        <x-tautan :href="route('galeri')" class="flex min-h-12 items-center">Semua foto</x-tautan>
                    </div>
                    <div class="grid grid-cols-2 gap-2 md:grid-cols-4 md:gap-4">
                        @foreach ($galeri as $foto)
                            <img src="{{ $foto->urlKecil() }}" alt="{{ $foto->keterangan }}" loading="lazy" class="aspect-square w-full rounded-kartu object-cover">
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section id="gabung" class="bg-action px-5 py-12 text-malam md:px-10 md:py-20">
            <div class="mx-auto grid max-w-[1240px] items-center gap-8 md:grid-cols-2 md:gap-16">
                <div class="flex flex-col items-start gap-4">
                    <h2 class="font-judul text-[clamp(38px,4.6vw,60px)] leading-[1.12] font-bold text-balance">Mulai dari sabuk hitam</h2>
                    @guest
                        <p class="max-w-[30em]">Isi nama, username, dan kata sandi. Pengurus akan meninjau pendaftaranmu.</p>
                        <x-tombol :href="route('daftar')" jenis="gelap">Daftar jadi anggota</x-tombol>
                    @else
                        <p class="max-w-[30em]">Ajak teman atau keluarga ikut berlatih bersama.</p>
                    @endguest
                </div>
                {{-- AD Pasal 11. --}}
                <div>
                    <h3 class="text-judul-kartu">Syarat jadi anggota</h3>
                    <ul class="mt-3 flex list-disc flex-col gap-2 pl-5">
                        <li>Berumur paling muda 14 tahun atau kelas 3 SMP</li>
                        <li>Bersedia ikut latihan dan pembinaan</li>
                        <li>Bersedia mengikuti aturan tertulis perguruan</li>
                    </ul>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-dalam px-5 pt-10 pb-32 text-awan md:px-10 md:pb-12">
        <div class="mx-auto max-w-[1240px]">
            <p class="text-judul-kartu text-surface">Pertalian Silat Harimau Asa</p>
            <p>Melak Ulu, Melak, Kutai Barat, Kalimantan Timur</p>
        </div>
    </footer>

    {{-- Menu bawah HP. Hanya bagian yang sudah ada; tautan halaman lain menyusul fitur 09 dan 10. --}}
    <nav
        aria-label="Menu bawah"
        x-data="menuBawah(['atas', 'tingkat', 'latihan', 'gabung'])"
        class="fixed inset-x-4 bottom-[max(16px,env(safe-area-inset-bottom))] z-10 mx-auto flex h-17 max-w-[460px] items-center justify-between rounded-full bg-malam p-2 text-awan md:hidden"
    >
        @foreach ([
            ['atas', 'Beranda', 'M4 11 L12 4 L20 11 V20 H14 V14 H10 V20 H4Z'],
            ['tingkat', 'Sabuk', 'M2 9H9M15 9H22V14H15M9 14H2V9M9 7H15V16H9Z M10 16L7 21M14 16L17 21'],
            ['latihan', 'Latihan', 'M12 4A8 8 0 1 1 12 20A8 8 0 1 1 12 4 M12 8V12L15 14'],
            ['gabung', 'Gabung', 'M12 4A4 4 0 1 1 12 12A4 4 0 1 1 12 4 M4 20Q12 12 20 20'],
        ] as [$id, $label, $garis])
            <a
                href="#{{ $id }}"
                aria-label="{{ $label }}"
                :aria-current="aktif === '{{ $id }}' ? 'true' : null"
                class="tekan group flex h-13 min-w-13 items-center justify-center gap-2 rounded-full px-3.5 font-bold aria-[current=true]:bg-action aria-[current=true]:px-5 aria-[current=true]:text-malam"
            >
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $garis }}"/></svg>
                <span class="hidden text-label group-aria-[current=true]:inline">{{ $label }}</span>
            </a>
        @endforeach
    </nav>
</x-layout.dasar>
